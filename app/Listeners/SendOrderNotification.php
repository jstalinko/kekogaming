<?php

namespace App\Listeners;

use App\Models\Orders;
use App\Events\OrderProcessed;
use App\Http\Controllers\API\VipaymentController;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendOrderNotification
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  \App\Events\OrderProcessed  $event
     * @return void
     */
    public function handle(OrderProcessed $event)
    {
        $status = $event->paymentStatus;
        $invoice = $event->invoice;
        $order = Orders::where('invoice', $invoice)->first();
        if (strtolower($status) == 'paid' && $order->order_status !== 'completed') {
            $serviceCode = $order->product->provider_item;
            $datax = json_decode($order->data, true);
            $data1 = @$datax[0];
            $data2 = @$datax[1];
            if ($order->trxid == null && $order->order_status == 'processing') {
                // order type
                if ($order->product->service->category == 'game' || $order->product->service->category == 'lainnya') {
                    @$vip = (new VipaymentController)->gameMake($serviceCode, $data1, $data2);
                } elseif ($order->product->service->category == 'pulsa' || $order->product->service->category == 'paket-internet' || $order->product->service->category == 'token') {
                    @$vip = (new VipaymentController)->prepaidMake($serviceCode, $data1);
                } else {
                    $order->order_status = 'processing';
                    $order->note = '-';
                    $order->save();
                    return;
                }
                @$vip = json_decode(@$vip->getContent(), true);


                if (@$vip['result'] === false) {
                    $order->order_status = 'processing';
                    $order->note = '-';
                    $order->save();
                    return;
                } else {

                    if (@$vip['data']['status'] == 'success') {
                        $order->order_status = 'completed';
                        $order->note = @$vip['data']['note'];
                        $order->trxid = @$vip['data']['trxid'];
                        $order->save();
                    } elseif (@$vip['data']['status'] == 'waiting') {
                        $order->order_status = 'processing';
                        $order->note = @$vip['data']['note'];
                        $order->trxid = @$vip['data']['trxid'];
                        $order->save();
                    } else {
                        $order->order_status = 'cancelled';
                        $order->note = @$vip['data']['note'];
                        $order->trxid = @$vip['data']['trxid'];
                        $order->save();
                    }
                }
                file_put_contents(storage_path('vip-log.txt'), json_encode(@$vip) . "\n", FILE_APPEND);
            }
         
        } else {
            file_put_contents(storage_path('vip-log.txt'), "FAILED => " . json_encode($order) . "\n", FILE_APPEND);
        }
    }
}
