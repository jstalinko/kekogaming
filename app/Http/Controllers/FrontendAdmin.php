<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Orders;
use App\Models\Posts;
use App\Models\Products;
use App\Models\Promo;
use App\Models\Services;
use App\Models\Settings;
use Illuminate\Http\Request;

class FrontendAdmin extends Controller
{
    public function loginView()
    {
        return view('admin.login');
    }
    public function homeView(Request $request)
    {
        if($request->filter_month)
        {
            $orders = Orders::whereMonth('created_at', $request->filter_month)->orderBy('id','desc')->limit(10)->get();
        }else{
            $orders = Orders::orderBy('created_at', 'desc')->limit(10)->get();
        }
        $data['allOrders'] = Orders::where('status', 'completed')->count();
        $data['totalIncome'] = "IDR. ". number_format(Orders::where('status', 'completed')->sum('total'));
        $data['totalUsers'] = User::count();
        $data['orders'] = $orders;
        return view('admin.home',$data);
    }

    public function ordersView()
    {
        $data['orders'] = Orders::all();
        return view('admin.orders', $data);
    }

    public function addServiceView()
    {
        $data['isEdit'] = false;
        return view('admin._form_service', $data);
    }
    public function editServiceView(Request $request)
    {
        $data['edit'] = Services::find($request->id);
        $data['isEdit'] = true;
        return view('admin._form_service', $data);
    }
    public function servicesView()
    {
        $data['services'] = Services::all();
        return view('admin.services',$data);
    }
    public function addProductView()
    {
        $data['isEdit'] = false;
        return view('admin._form_product', $data);
    }
    public function addBulkProductView()
    {
        return view('admin._bulk_product');
    }
    public function editProductView(Request $request)
    {
        $data['edit'] = Products::find($request->id);
        $data['isEdit'] = true;
        return view('admin._form_product', $data);
    }
    public function productsView(Request $request)
    {
        $selectedServiceId = $request->input('service_id');
        $query = Products::with(['service', 'provider'])->orderBy('id', 'desc');
        if ($selectedServiceId !== null && $selectedServiceId !== '') {
            $query->where('service_id', $selectedServiceId);
        }

        $data['products'] = $query->get();
        $data['services'] = Services::withCount('products')->orderBy('name')->get();
        $data['selectedServiceId'] = $selectedServiceId;
        return view('admin.products', $data);
    }

    public function userView()
    {
        $data['users'] = User::all();
        return view('admin.users', $data);
    }

    public function providersView()
    {
        return view('admin.providers');
    }
    
    public function voucherView()
    {
        $data['vouchers'] = Promo::all();
        return view('admin.voucher',$data);
    }
    public function addVoucherView()
    {
        $data['isEdit'] = false;
        return view('admin._form_voucher', $data);
    }

    public function editVoucherView(Request $request)
    {
        $data['edit'] = Promo::find($request->id);
        $data['isEdit'] = true;
        return view('admin._form_voucher', $data);
    }
    public function addApiProductView()
    {
        return view('admin._vip_product');
    }

    public function usersView()
    {
        $data['users'] = User::orderBy('id','desc')->get();
        return view('admin.users',$data);
    }

    public function postsView()
    {
        $data['posts'] = Posts::orderBy('id','desc')->get();
        return view('admin.posts',$data);
    }

    public function addPostView()
    {
        $data['isEdit'] = false;
        return view('admin._form_post' , $data);
    }
    public function editPostView(Request $request)
    {
        $data['isEdit'] = true;
        $data['edit'] = Posts::find($request->id);
        return view('admin._form_post',$data);
    }

    public function websettingView(Request $request)
    {
        $data['websetting'] = Settings::first();
        return view('admin.websetting',$data);
    }
}
