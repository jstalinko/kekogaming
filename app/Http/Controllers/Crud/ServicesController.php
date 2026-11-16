<?php

namespace App\Http\Controllers\Crud;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Services;
use SNMP;

class ServicesController extends Controller
{
  

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
      // upload images
       if($request->hasFile('image')){
            $image = $request->file('image');
            $img = $request->image;
            $image_name = Str::slug($request->name).'_'.date('dmY').'.'.$img->extension();
            $destinationPath = public_path('/images');
            $image->move($destinationPath, $image_name);
       }else{
            $image_name = 'default.png';
       }


        $service = new \App\Models\Services;
        $service->name = $request->name;
        $service->category = $request->category;
        $service->description = ($request->description == null ) ? 'No Description' : $request->description;
        $service->image = url('images/'.$image_name);
        $service->slug = Str::slug($request->name);
        $service->required_form = $request->required_form;
        $service->form_fields = json_encode($request->form_fields);
    
        $service->save();

        return redirect('/adminpanel/services/add')->with('success','Service created successfully.');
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
        $service = Services::find($id);
        if($request->hasFile('image')){
            $image = $request->file('image');
            $img = $request->image;
            $image_name = Str::slug($request->name).'_'.date('dmY').'.'.$img->extension();
            $destinationPath = public_path('/images');
            $image->move($destinationPath, $image_name);
            $service->image = url('images/'.$image_name);
        }
        $service->name = $request->name;
        $service->category = $request->category;
        $service->description = ($request->description == null ) ? 'No Description' : $request->description;
        $service->required_form = $request->required_form;
        $service->form_fields = json_encode($request->form_fields);
        $service->save();

        return redirect('/adminpanel/services')->with('success','Service updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        Services::find($id)->delete();
	$del = \App\Models\Products::where('service_id' , $id)->get();
	foreach($del as $d)
	{
		\App\Models\Products::find($d->id)->delete();
	}
        return redirect('/adminpanel/services')->with('success','Service deleted successfully.');
    }
}
