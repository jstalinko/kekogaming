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
        $request->validate([
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
        ]);

        // upload images
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $ext = strtolower((string) $image->extension());
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                return redirect()->back()->withErrors(['image' => 'Format gambar tidak valid.']);
            }
            $image_name = Str::slug($request->name) . '_' . date('dmY') . '.' . $ext;
            $destinationPath = public_path('/images');
            $image->move($destinationPath, $image_name);
        } else {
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
        $service->active = $request->has('active') ? $request->boolean('active') : true;
        $this->assignReferralCommission($service, $request);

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
        $request->validate([
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
        ]);

        $service = Services::findOrFail($id);
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $ext = strtolower((string) $image->extension());
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                return redirect()->back()->withErrors(['image' => 'Format gambar tidak valid.']);
            }
            $image_name = Str::slug($request->name) . '_' . date('dmY') . '.' . $ext;
            $destinationPath = public_path('/images');
            $image->move($destinationPath, $image_name);
            $service->image = url('images/' . $image_name);
        }
        $service->name = $request->name;
        $service->category = $request->category;
        $service->description = ($request->description == null ) ? 'No Description' : $request->description;
        $service->required_form = $request->required_form;
        $service->form_fields = json_encode($request->form_fields);
        if ($request->has('active')) {
            $service->active = $request->boolean('active');
        }
        $this->assignReferralCommission($service, $request);
        $service->save();

        return redirect('/adminpanel/services')->with('success','Service updated successfully.');
    }

    private function assignReferralCommission(Services $service, Request $request): void
    {
        $type = $request->input('referral_commission_type');
        if (in_array($type, [Services::REFERRAL_TYPE_PERCENTAGE, Services::REFERRAL_TYPE_FIXED], true)) {
            $service->referral_commission_type = $type;
        } elseif (empty($service->referral_commission_type)) {
            $service->referral_commission_type = Services::REFERRAL_TYPE_PERCENTAGE;
        }

        $rawValue = $request->input('referral_commission_value');
        if ($rawValue !== null && $rawValue !== '') {
            $service->referral_commission_value = max(0, (float) $rawValue);
        } elseif ($service->referral_commission_value === null || $request->has('referral_commission_type')) {
            $service->referral_commission_value = ($service->referral_commission_type === Services::REFERRAL_TYPE_FIXED)
                ? Services::DEFAULT_REFERRAL_FIXED
                : Services::DEFAULT_REFERRAL_PERCENTAGE;
        }
    }

    /**
     * Toggle the active status of a service.
     */
    public function toggleActive(Request $request, $id)
    {
        $service = Services::findOrFail($id);
        $service->active = $request->has('active') ? $request->boolean('active') : !$service->active;
        $service->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'id' => $service->id,
                'active' => (bool) $service->active,
                'message' => $service->active ? 'Service diaktifkan.' : 'Service dinonaktifkan.',
            ]);
        }

        return redirect('/adminpanel/services')->with('success', $service->active ? 'Service diaktifkan.' : 'Service dinonaktifkan.');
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
