<?php

namespace App\Http\Controllers;

use App\Models\Orders;
use App\Models\Promo;
use Illuminate\Http\Request;

class OrdersController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }


    public function changeStatus(Request $request)
    {
        $order = Orders::find($request->id);
        if (!$order) {
            return redirect('/adminpanel/orders')->with('error', 'Order tidak ditemukan');
        }

        $allowedStatuses = ['pending', 'processing', 'completed', 'cancelled'];
        $status = (string) $request->s;
        if (!in_array($status, $allowedStatuses, true)) {
            return redirect('/adminpanel/orders')->with('error', 'Status tidak valid');
        }

        if ($request->type == 'order') {
            $order->order_status = $status;
            $order->save();
            return redirect('/adminpanel/orders')->with('success', 'Status Order Berhasil Diubah');
        } elseif ($request->type == 'payment') {
            $previousStatus = $order->status;
            $order->status = $status;
            if ($status === 'completed' && $previousStatus !== 'completed' && $order->order_status === 'pending') {
                $order->order_status = 'processing';
            } elseif ($status === 'cancelled' && $order->order_status === 'pending') {
                $order->order_status = 'cancelled';
            }
            $order->save();
            if ($previousStatus === 'pending' && $status === 'cancelled' && !empty($order->promo_id)) {
                Promo::releaseQuotaById((int) $order->promo_id);
            }
            return redirect('/adminpanel/orders')->with('success', 'Status Payment Berhasil Diubah');
        }

        return redirect('/adminpanel/orders');
    }
}
