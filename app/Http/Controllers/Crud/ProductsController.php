<?php

namespace App\Http\Controllers\Crud;

use App\Http\Controllers\Controller;
use App\Models\Products;
use Illuminate\Http\Request;
use PDO;

class ProductsController extends Controller
{
   

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $product = new \App\Models\Products;
        $product->name = $request->name;
        $product->item = $request->item;
        $product->service_id = $request->service_id;
        $product->provider_id = $request->provider_id;
        $product->provider_item = $request->provider_item;
        $product->price = $request->price;
        $product->save();

        return redirect('/adminpanel/products/add')->with('success','Product created successfully.');
    }

    public function storeBulk(Request $request)
    {
        $service_id = $request->service_id;
        $provider_id = $request->provider_id;
        $bulk = $request->bulk;
        $bulk = explode("\n", str_replace("\r", "", $bulk));
        $bulk = array_filter($bulk, 'trim'); // remove any extra \r characters left behind
        $count = 0;
        if(count($bulk) > 60)
        {
            return redirect('/adminpanel/products/bulk')->with('error','Max 60 products at once.');
        }
        foreach($bulk as $item){
            $dt = explode(",", $item);
            $provider_item = $dt[0];
            $name = $dt[1];
            $item = $dt[2];
            $price = $dt[3];
            $product = new \App\Models\Products;
            $product->service_id = $service_id;
            $product->provider_id = $provider_id;
            $product->name = $name;
            $product->item = $item;
            $product->provider_item = $provider_item;
            $product->price = $price;
            $product->save();
            $count++;
        }
        return redirect('/adminpanel/products/add')->with('success',$count.' Product created successfully.');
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
        $product = Products::find($id);
        $product->name = $request->name;
        $product->item = $request->item;
        $product->service_id = $request->service_id;
        $product->provider_id = $request->provider_id;
        $product->provider_item = $request->provider_item;
        $product->price = $request->price;
        $product->save();

        return redirect('/adminpanel/products')->with('success','Product updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        Products::find($id)->delete();
        return redirect('/adminpanel/products')->with('success','Product deleted successfully.');
    }

    public function destroyCat(Request $request)
    {
        $cat_id = $request->service_id;
        Products::where('service_id' , $cat_id)->delete();

        return redirect('/adminpanel/products')->with('success' , 'All products deleted successfully.');
    }
}
