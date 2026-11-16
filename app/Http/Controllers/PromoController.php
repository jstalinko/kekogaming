<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use Illuminate\Http\Request;

class PromoController extends Controller
{


    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $type = $request->type;
        $value = $request->value;
        $quota = $request->quota;
        $desc = $request->desc;
        $code = makeVoucher($type,$value,$quota);
        $promo = new Promo;
        $promo->code = $code;
        $promo->type = $type;
        $promo->value = $value;
        $promo->quota = $quota;
        $promo->description = $desc;
        $promo->used = 0;
        $promo->save();
        return redirect('/adminpanel/voucher')->with('success','Voucher berhasil dibuat');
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
        $type = $request->type;
        $value = $request->value;
        $quota = $request->quota;
        $desc = $request->desc;
        $promo = Promo::find($id);
        $promo->type = $type;
        $promo->value = $value;
        $promo->quota = $quota;
        $promo->description = $desc;
        $promo->used = 0;
        $promo->save();
        return redirect('/adminpanel/voucher')->with('success','Voucher berhasil diubah');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $promo = Promo::find($id);
        $promo->delete();

        return redirect('/adminpanel/voucher')->with('success','Voucher berhasil dihapus');
    }
}
