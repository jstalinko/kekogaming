<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Orders;
use App\Models\Settings;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function search(Request $request)
    {
        $search = $request->q;
        $data = \App\Models\Services::where('name', 'like', '%' . $search . '%')->orWhere('category','like','%'.$search.'%')->get();
      
        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }

    public function cekPesanan(Request $request)
    {
        $data = \App\Models\Orders::where('invoice' , $request->invoice)->first();
        if($data)
        {
            $data['success'] = true;
            $data['invoice'] = $data->invoice;
            $data['html'] = '<tr>
                                <td>'.$data->created_at.'</td>
                                <td>'.$data->invoice.'</td>
                                <td>'.$data->phone.'</td>
                                <td>'.rupiah($data->total).'</td>
                                <td>'.badgeStatusBayar($data->status).' - '.badgeStatusOrder($data->order_status).'</td>
                            </tr>';
        }else{
            $data['success'] = false;
            $data['invoice'] = $request->invoice;
            $data['html'] = '<tr>
                                <td colspan="5" class="text-center">Data tidak ditemukan</td>
                            </tr>';
        }

        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }

    public function cekPromo(Request $request)
    {
        $data = \App\Models\Promo::where('code' , $request->code)->first();
        if($data)
        {
            $data['success'] = true;
            $data['code'] = $data->code;
            $data['value'] = $data->value;
            $data['type'] = $data->type;
        }else{
            $data['success'] = false;
            $data['code'] = $request->code;
            $data['value'] = 'Code tidak ditemukan'; 
        }

        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }
    public function orders()
    {
        $data = Orders::orderBy('id', 'desc')->get();
        if($data)
        {
            $data['success'] = true;
            $data['phone'] = $data->phone;
            $data['product'] = $data->product->item;
        }else{
            $data['success'] = false;
            $data['phone'] = '';
            $data['product'] = 'Data tidak ditemukan'; 
        }

        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }
    public function userLevelChange(Request $request)
    {
        $level = $request->s;
        $id = $request->id;

        $mod = User::find($id);
        $mod->level = $level;
        $mod->save();

        return redirect('/adminpanel/users')->with('success' , 'Level user berhasil diubah');
    }


    /** POST */
    public function addPost(Request $request)
    {
        $mod = new \App\Models\Posts;
        $mod->title = $request->title;
        $mod->content = $request->content;
        $mod->slug = Str::slug($request->title);
        $mod->type = $request->type;
        $mod->save();

        return redirect('/adminpanel/posts')->with('success' , 'Post berhasil ditambahkan');
    }

    public function editPost(Request $request)
    {
        $id = $request->id;
        $mod = \App\Models\Posts::find($id);
        $mod->title = $request->title;
        $mod->content = $request->content;
        $mod->slug = Str::slug($request->title);
        $mod->type = $request->type;
        $mod->save();

        return redirect('/adminpanel/posts')->with('success' , 'Post berhasil diubah');
    }

    public function deletePost(Request $request)
    {
        $id = $request->id;
        $mod = \App\Models\Posts::find($id);
        $mod->delete();

        return redirect('/adminpanel/posts')->with('success' , 'Post berhasil dihapus');
    }


    public function webSetting(Request $request)
    {
        if($request->hasFile('web_icon'))
        {
            $image = $request->file('web_icon');
            $img = $request->web_icon;
            $image_name = 'icon.'.$img->extension();
            $destinationPath = public_path('/assets');
            $image->move($destinationPath, $image_name);
            $web_icon = $image_name;
        }else{
            $web_icon = Settings::first()->web_icon;
        }
        if($request->hasFile('web_logo'))
        {
            $image = $request->file('web_logo');
            $img = $request->web_logo;
            $image_name = 'logo.'.$img->extension();
            $destinationPath = public_path('/assets');
            $image->move($destinationPath, $image_name);
            $web_logo = $image_name;
        }else{
            $web_logo = Settings::first()->web_logo;
        }
        $data = [
            'web_title' => $request->web_title,
            'web_name' => $request->web_name,
            'web_icon' => $web_icon,
            'web_logo' => $web_logo,
            'web_phone' => $request->web_phone,
            'web_email' => $request->web_email,
            'web_about' => $request->web_about,
            'sosmed_facebook' => $request->sosmed_facebook,
            'sosmed_twitter' => $request->sosmed_twitter,
            'sosmed_instagram' => $request->sosmed_instagram,
            'meta_title' => $request->meta_title,
            'meta_keyword' => $request->meta_keyword,
            'meta_description' => $request->meta_description,
        ];

        // Process Slider Banners
        $bannerDest = public_path('/assets/frontend/img');
        $updatedBanners = [];
        $existingBanners = $request->input('existing_banners', []);
        $bannerTitles = $request->input('banner_titles', []);
        $bannerUrls = $request->input('banner_urls', []);
        $deleteBanners = $request->input('delete_banners', []);
        $replaceFiles = $request->file('replace_banners', []);

        foreach ($existingBanners as $idx => $imgPath) {
            if (in_array((string) $idx, array_map('strval', $deleteBanners), true)) {
                continue;
            }
            $currentImg = $imgPath;
            if (isset($replaceFiles[$idx]) && $replaceFiles[$idx]->isValid()) {
                $file = $replaceFiles[$idx];
                $fileName = 'banner_' . time() . '_' . $idx . '.' . $file->extension();
                $file->move($bannerDest, $fileName);
                $currentImg = 'assets/frontend/img/' . $fileName;
            }
            $updatedBanners[] = [
                'image' => $currentImg,
                'title' => $bannerTitles[$idx] ?? ('Banner ' . (count($updatedBanners) + 1)),
                'url' => $bannerUrls[$idx] ?? '',
            ];
        }

        if ($request->hasFile('new_banners')) {
            foreach ($request->file('new_banners') as $nIdx => $newFile) {
                if ($newFile && $newFile->isValid()) {
                    $fileName = 'banner_new_' . time() . '_' . $nIdx . '.' . $newFile->extension();
                    $newFile->move($bannerDest, $fileName);
                    $updatedBanners[] = [
                        'image' => 'assets/frontend/img/' . $fileName,
                        'title' => $request->input('new_banner_title') ?: ('Banner ' . (count($updatedBanners) + 1)),
                        'url' => $request->input('new_banner_url') ?: '',
                    ];
                }
            }
        }

        if (count($updatedBanners) > 0) {
            file_put_contents(
                storage_path('app/banners.json'),
                json_encode(array_values($updatedBanners), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            );
            if (\Illuminate\Support\Facades\Schema::hasColumn('settings', 'banners')) {
                $data['banners'] = json_encode(array_values($updatedBanners));
            }
        }

        // Process Maintenance Mode Settings
        $maintenanceData = [
            'enabled' => $request->has('maintenance_enabled') && $request->input('maintenance_enabled') == '1',
            'whitelist_ips' => trim((string) $request->input('maintenance_whitelist_ips', '')),
            'message' => trim((string) $request->input('maintenance_message', 'Kami sedang melakukan pemeliharaan dan peningkatan sistem untuk kenyamanan transaksi Anda. Silakan kembali beberapa saat lagi.')),
        ];
        file_put_contents(
            storage_path('app/maintenance.json'),
            json_encode($maintenanceData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );

        $db = DB::table('settings');
        $db->update($data);

        return redirect('/adminpanel/websetting')->with('success' , 'Successfully updated data');
    }

    public function deposit(Request $request)
    {
        $mod = new \App\Models\Mutasi;
        $mod->user_id = auth()->user()->id;
        $mod->type = 'in';
        $mod->amount = $request->nominal;
        $mod->description = 'Deposit saldo '. rupiah($request->nominal);
        $mod->status = 'pending';
        $mod->save();
        $http = new \GuzzleHttp\Client;
        $params = http_build_query([
            'k'=>'k-83d6182424b8',
            't' => 'DEPOSIT SALDO '. auth()->user()->name,
            'c' => rupiah($request->nominal),
            'u' => url('/api/deposit-confirm?id='.$mod->id.'&signature='.md5($mod->id.'xdroid'))
        ]);
        $srot = $http->get('http://xdroid.net/api/message?'.$params , [
            'headers' => [
                'Accept' => 'application/json',
            ]
        ]);
        $srot = json_decode($srot->getBody()->getContents());

        return redirect('/saldo/deposit')->with('success' , 'Deposit berhasil, silahkan tunggu konfirmasi admin');
    }

    public function confirmDeposit(Request $request)
    {
        $sigInput = $request->signature;
        $id = $request->id;
        $sig = md5($id.'xdroid');
        
        if($sigInput == $sig)
        {
            $mod = \App\Models\Mutasi::find($id);
            $mod->status = 'success';
            $mod->save();

            $user = User::find($mod->user_id);
            $user->balance = $user->balance + $mod->amount;
            $user->save();

            return response()->json(['status' => 'success' , 'message' => 'Deposit berhasil'], 200, [], JSON_PRETTY_PRINT);
        }else{
            return response()->json(['status' => 'error' , 'message' => 'Signature tidak valid'], 200, [], JSON_PRETTY_PRINT);
        }
    }
}
