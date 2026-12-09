<?php

namespace App\Http\Controllers\API;

use App\Models\User;
use App\Models\Mutasi;
use App\Models\Orders;
use App\Models\Products;
use Illuminate\Http\Request;
use App\Events\OrderProcessed;
use App\Http\Controllers\Controller;
use Ibnuhalimm\LaravelTripay\Facades\Tripay;
use App\Http\Controllers\API\VipaymentController;
use App\Services\ReferralService;
use Illuminate\Support\Facades\Auth;

class TriPayController extends Controller
{
    public function  channels($chann = null)
    {
        if ($chann == null) {
            $data = Tripay::paymentChannels();
            // $data = json_decode($data, true);
            return response()->json($data, 200, [], JSON_PRETTY_PRINT);
        } else {
            $data = Tripay::paymentChannels(strtoupper($chann));
            // $data= json_decode($data);
            return response()->json($data, 200, [], JSON_PRETTY_PRINT);
        }
    }
    public function transactionDetail(Request $request)
    {
        $reference = $request->reference;
        $data = Tripay::transactionDetails($reference);
        return response()->json($data, 200, [], JSON_PRETTY_PRINT);

    }
    public function makeTransaction(Request $request)
    {
        // All required parameters
        $product = Products::find($request->pid);
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found'
            ], 200);
        }
        if($product->price != $request->price)
        {
            session()->flash('error', 'Gagal membuat pesanan, silakan coba lagi');
            return response()->json([
                'success' => false,
                'message' => 'Price not match'
            ], 200);
        }
        if($request->total != ($request->price + $request->fee))
        {
            session()->flash('error', 'Gagal membuat pesanan, silakan coba lagi');
            return response()->json([
                'success' => false,
                'message' => 'Total not match'
            ], 200);
        }

        $rawReferralCode = $request->exists('referral_code')
            ? trim((string) $request->input('referral_code'))
            : trim((string) $request->cookie(ReferralService::COOKIE_NAME, ''));

        $referrer = null;
        if ($rawReferralCode !== '') {
            $referrer = ReferralService::findReferrerByCode($rawReferralCode);
            if (!$referrer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode referral tidak ditemukan'
                ], 200);
            }
            if (auth()->check() && (int) $referrer->id === (int) auth()->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat menggunakan kode referral sendiri'
                ], 200);
            }
        }

        $invoice = makeInvoice($request->price , $request->product);
        $customerName = (auth()->check()) ? auth()->user()->name : 'GUEST';
        $email = (auth()->check()) ? auth()->user()->email : $request->phone . '@c.us';

        /** CHECK PAYMENT WALLET */
        if($request->payment_method == 'tdywallet')
        {
            if(!auth()->check())
            {
                return response()->json([
                    'success' => false,
                    'message' => 'Login required for this payment method'
                ], 200);
            }

            $saldo = auth()->user()->balance;
            if($saldo < $request->amount)
            {
                return response()->json([
                    'success' => false,
                    'message' => 'Saldo tidak cukup'
                ], 200);
            }
            $user = User::find(auth()->user()->id);
            $user->balance = $saldo - $request->amount;
            $user->save();

            $history = new Mutasi();
            $history->user_id = auth()->user()->id;
            $history->amount = $request->amount;
            $history->type = 'out';
            $history->description = 'Pembelian ' . $request->product;
            $history->status = 'success';
            $history->save();


            $saveorder = new Orders();
            $saveorder->invoice = $invoice;
            $saveorder->user_id = auth()->check() ? auth()->user()->id : 0;
            $saveorder->referrer_id = $referrer?->id;
            $saveorder->referral_code = $referrer?->referral_code;
            $saveorder->product_id = $request->pid;
            $saveorder->quantity = 1;
            $saveorder->data = json_encode($request->data);
            $saveorder->total = $request->total;
            $saveorder->status = 'completed';
            $saveorder->payment_method = $request->payment_method;
            $saveorder->order_status = 'processing';
            $saveorder->phone = $request->phone;
            $saveorder->reference ='TDYWALLET'.$invoice;
            $saveorder->fee = $request->fee;
            $saveorder->save();
            OrderProcessed::dispatch($invoice,'paid');
            $data = [
                'success' => true,
                'invoice' => $invoice,
                'data' => $request->data
            ];
            
            return response()->json($data, 200, [], JSON_PRETTY_PRINT);

        }

        /** END PAYMENT WALLET */

        $params = [
            'method'            => $request->payment_method,
            'merchant_ref'      => $invoice,
            'amount'            => $request->amount,
            'customer_name'     => $customerName,
            'customer_email'    => $email,
            'customer_phone'    => $request->phone,
            'expired_time'      => (int) strtotime('+2 hour'),
            'callback_url'      => url('/api/payment/callback'),
	    'return_url' 	=> url('/payment/'.$invoice.'?return=true'),
            'order_items'       => [
                [
                    'sku'          => '#PID'.$request->pid,
                    'name'        => $request->product,
                    'price'       => $request->price,
                    'quantity'    => 1
                ]
            ]
        ];

        $dt = json_encode(Tripay::createTransaction($params));
        $dt = json_decode($dt, true);
        if($dt['success'] == true)
        {
            $saveorder = new Orders();
            $saveorder->invoice = $invoice;
            $saveorder->user_id = auth()->check() ? auth()->user()->id : 0;
            $saveorder->referrer_id = $referrer?->id;
            $saveorder->referral_code = $referrer?->referral_code;
            $saveorder->product_id = $request->pid;
            $saveorder->quantity = 1;
            $saveorder->data = json_encode($request->data);
            $saveorder->total = $request->total;
            $saveorder->status = 'pending';
            $saveorder->payment_method = $request->payment_method;
            $saveorder->order_status = 'pending';
            $saveorder->phone = $request->phone;
            $saveorder->reference = $dt['data']['reference'];
            $saveorder->fee = $request->fee;
            $saveorder->save();
           
            $data = [
                'success' => true,
                'invoice' => $invoice,
                'data' => $dt['data']
            ];
            
            return response()->json($data, 200, [], JSON_PRETTY_PRINT);
        }else{
            $data = [
                'success' => false,
                'invoice' => $invoice,
                'message' => 'Server Error',
                'data' => $dt['data']
            ];
            session()->flash('error', 'Server Error');
            return response()->json($data, 200, [], JSON_PRETTY_PRINT);
        }
        
    }

    public function callback(Request $request)
    {
        $callbackSignature = $request->server('HTTP_X_CALLBACK_SIGNATURE');
        $json = $request->getContent();
        $signature = hash_hmac('sha256', $json, env('TRIPAY_PRIVATE_KEY'));
        
       if((string) $callbackSignature !== $signature)
       {
            return response()->json(['success' => false, 'message' => 'Invalid Signature'], 200, [], JSON_PRETTY_PRINT);
       }

       $data = json_decode($json, true);

       if(JSON_ERROR_NONE !== json_last_error())
       {
            return response()->json(['success' => false, 'message' => 'Invalid JSON'], 200, [], JSON_PRETTY_PRINT);
       }

       if((string) $request->server('HTTP_X_CALLBACK_EVENT') !== 'payment_status')
       {
            return response()->json(['success' => false, 'message' => 'Invalid Event'], 200, [], JSON_PRETTY_PRINT);
       }

       $status = strtoupper((string) $data['status']);

       if($data['is_closed_payment'] === 1)
       {
            $order = Orders::where('invoice', $data['merchant_ref'])->where('status' ,'!=' , 'completed')->first();
            if(!$order)
            {
                return response()->json(['success' => false, 'message' => 'Order not found or already paid'], 200, [], JSON_PRETTY_PRINT);
            }
            if($status === 'PAID')
            {
                OrderProcessed::dispatch($data['merchant_ref'], $status);
                $order->status = 'completed';
                $order->order_status = 'processing';
                $order->save();
                return response()->json(['success' => true, 'message' => 'Order paid', 'invoice' => $data['merchant_ref']], 200, [], JSON_PRETTY_PRINT);
            }elseif($status === 'EXPIRED')
            {
                $order->status = 'cancelled';
                $order->order_status = 'cancelled';
                $order->save();
                return response()->json(['success' => true, 'message' => 'Order expired'], 200, [], JSON_PRETTY_PRINT);
            }elseif($status == 'FAILED')
            {
                $order->status = 'pending';
                $order->order_status = 'pending';
                $order->save();
                return response()->json(['success' => true, 'message' => 'Order failed'], 200, [], JSON_PRETTY_PRINT);
            }else{
                return response()->json(['success' => false, 'message' => 'Invalid Status'], 200, [], JSON_PRETTY_PRINT);
            }
        
       }
    }

    public function transactionCheck(Request $request)
    {
        $reference = $request->reference;
        $data = Tripay::transactionDetails($reference); 
        $status = strtoupper((string) $data->data->status);
       
        
            $order = Orders::where('invoice', $data->data->merchant_ref)->where('status' ,'!=' , 'completed')->first();
           
           if(!$order)
            {
                // $order2 = Orders::where('invoice', $data->data->merchant_ref)->first();
                // $trxid = $order2->trxid;
                // $vip = (new VipaymentController)->gameCheck($trxid);
                // $vip = json_decode($vip->getContent(),true);
             
                // $statusvip = $vip['data'][0]['status'];
                // if($statusvip == 'success' && $order2->order_status != 'completed')
                // {
                //     $order2->status = 'completed';
                //     $order2->order_status = 'completed';
                //     $order2->note = $vip['data'][0]['note'];

                //     $order2->save();    
                // }
	//	$order2 = Orders::where('invoice',$data->data->merchant_ref)->first();
	//	if($order2->order_status !='completed'){
	//	$order2->order_status = 'completed';
	//	$order2->save();
	//	}
                return response()->json(['success' => false, 'message' => 'Order not found or already paid' ], 200, [], JSON_PRETTY_PRINT);
     
            }
            if($status === 'PAID')
            {
                OrderProcessed::dispatch($data->data->merchant_ref, $status);
                $order->status = 'completed';
                $order->order_status = 'processing';
                $order->save();
                return response()->json(['success' => true, 'message' => 'Order paid'], 200, [], JSON_PRETTY_PRINT);
            }elseif($status === 'EXPIRED')
            {
                $order->status = 'cancelled';
                $order->order_status = 'cancelled';
                $order->save();
                return response()->json(['success' => true, 'message' => 'Order expired'], 200, [], JSON_PRETTY_PRINT);
            }elseif($status == 'FAILED')
            {
                $order->status = 'pending';
                $order->order_status = 'pending';
                $order->save();
                return response()->json(['success' => true, 'message' => 'Order failed'], 200, [], JSON_PRETTY_PRINT);
            }else{
                return response()->json(['success' => false, 'message' => 'Invalid Status'], 200, [], JSON_PRETTY_PRINT);
            }
        
    }
}

