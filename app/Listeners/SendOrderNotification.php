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
        $status = strtolower((string) $event->paymentStatus);
        $invoice = (string) $event->invoice;
        $order = Orders::with('product.service')->where('invoice', $invoice)->first();

        if (
            $status !== 'paid'
            || !$order
            || $order->status !== 'completed'
            || $order->order_status !== 'processing'
            || !empty($order->trxid)
            || !$order->product
            || !$order->product->service
        ) {
            file_put_contents(storage_path('vip-log.txt'), "FAILED => " . json_encode($order) . "\n", FILE_APPEND);
            return;
        }

        $pendingToken = 'PENDING-' . $order->invoice;
        $claimed = Orders::where('id', $order->id)
            ->where('status', 'completed')
            ->where('order_status', 'processing')
            ->whereNull('trxid')
            ->update(['trxid' => $pendingToken]);

        if ($claimed !== 1) {
            return;
        }

        $order->refresh();

        $serviceCode = $order->product->provider_item;
        $datax = json_decode((string) $order->data, true);
        $data1 = is_array($datax) ? ($datax[0] ?? null) : null;
        $data2 = is_array($datax) ? ($datax[1] ?? null) : null;
        $category = $order->product->service->category;

        try {
            if ($category === 'game' || $category === 'lainnya') {
                $vipResponse = (new VipaymentController)->gameMake($serviceCode, $data1, $data2);
            } elseif ($category === 'pulsa' || $category === 'paket-internet' || $category === 'token') {
                $vipResponse = (new VipaymentController)->prepaidMake($serviceCode, $data1);
            } else {
                $order->order_status = 'processing';
                $order->note = '-';
                $order->trxid = null;
                $order->save();
                return;
            }

            $vip = json_decode($vipResponse->getContent(), true);
        } catch (\Throwable $e) {
            $order->order_status = 'processing';
            $order->note = '-';
            $order->trxid = null;
            $order->save();
            file_put_contents(storage_path('vip-log.txt'), "EXCEPTION => " . $e->getMessage() . "\n", FILE_APPEND);
            return;
        }

        if (!is_array($vip) || ($vip['result'] ?? false) === false || empty($vip['data']) || !is_array($vip['data'])) {
            $order->order_status = 'processing';
            $order->note = '-';
            $order->trxid = null;
            $order->save();
            file_put_contents(storage_path('vip-log.txt'), json_encode($vip) . "\n", FILE_APPEND);
            return;
        }

        $providerStatus = $vip['data']['status'] ?? null;
        $providerTrxId = $vip['data']['trxid'] ?? null;
        $providerNote = $vip['data']['note'] ?? '-';

        if ($providerStatus === 'success') {
            $order->order_status = 'completed';
            $order->note = $providerNote;
            $order->trxid = $providerTrxId;
            $order->save();
        } elseif ($providerStatus === 'waiting') {
            $order->order_status = 'processing';
            $order->note = $providerNote;
            $order->trxid = $providerTrxId;
            $order->save();
        } else {
            $order->order_status = 'cancelled';
            $order->note = $providerNote;
            $order->trxid = $providerTrxId;
            $order->save();
        }

        file_put_contents(storage_path('vip-log.txt'), json_encode($vip) . "\n", FILE_APPEND);
    }
}
