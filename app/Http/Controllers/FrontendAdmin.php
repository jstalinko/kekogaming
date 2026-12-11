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
        $filterMonth = $request->filled('filter_month') ? (int) $request->input('filter_month') : null;
        if ($filterMonth !== null && ($filterMonth < 1 || $filterMonth > 12)) {
            $filterMonth = null;
        }

        $recentOrdersQuery = Orders::with(['user', 'product.service']);
        if ($filterMonth !== null) {
            $recentOrdersQuery->whereMonth('created_at', $filterMonth)->orderBy('id', 'desc');
        } else {
            $recentOrdersQuery->orderBy('created_at', 'desc');
        }
        $orders = $recentOrdersQuery->limit(10)->get();

        $completedOrdersQuery = Orders::with('product')->where('status', 'completed');
        if ($filterMonth !== null) {
            $completedOrdersQuery->whereMonth('created_at', $filterMonth);
        }
        $completedOrders = $completedOrdersQuery->get();

        $totalGrossIncome = 0;
        $totalOmzet = 0;
        $totalCost = 0;
        $totalProfit = 0;
        $costedRevenue = 0;
        $costedOrdersCount = 0;

        foreach ($completedOrders as $order) {
            $total = max(0, (int) $order->total);
            $fee = max(0, (int) $order->fee);
            $netRevenue = max(0, $total - $fee);
            $qty = max(1, (int) $order->quantity);

            $totalGrossIncome += $total;
            $totalOmzet += $netRevenue;

            if ($order->product !== null && $order->product->cost_price !== null) {
                $orderCost = max(0, (int) $order->product->cost_price) * $qty;
                $orderProfit = $netRevenue - $orderCost;

                $totalCost += $orderCost;
                $totalProfit += $orderProfit;
                $costedRevenue += $netRevenue;
                $costedOrdersCount++;
            }
        }

        $avgMargin = $costedRevenue > 0
            ? round(($totalProfit / $costedRevenue) * 100, 2)
            : 0.0;

        $avgProfitPerOrder = $costedOrdersCount > 0
            ? (int) round($totalProfit / $costedOrdersCount)
            : 0;

        $data['allOrders'] = $completedOrders->count();
        $data['totalIncome'] = "IDR. " . number_format($totalGrossIncome);
        $data['totalUsers'] = User::count();
        $data['orders'] = $orders;
        $data['filterMonth'] = $filterMonth;
        $data['omzet'] = $totalOmzet;
        $data['totalCost'] = $totalCost;
        $data['profit'] = $totalProfit;
        $data['avgMargin'] = $avgMargin;
        $data['avgProfitPerOrder'] = $avgProfitPerOrder;
        $data['costedOrdersCount'] = $costedOrdersCount;

        return view('admin.home', $data);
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
