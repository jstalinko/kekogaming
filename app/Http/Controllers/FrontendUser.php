<?php

namespace App\Http\Controllers;

use App\Models\Orders;
use App\Models\Posts;
use App\Models\Products;
use App\Models\Services;
use App\Services\ReferralService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FrontendUser extends Controller
{
    public function loginView()
    {
        return view('login');
    }
    public function registerView()
    {
        return view('register');
    }
    public function homeView(Request $request)
    {
        $user = auth()->user();
        $data['cost'] = Orders::where('user_id' , $user->id)->where('status' ,'completed')->sum('total');
        $query = Services::active()->orderBy('id', 'desc');
        if ($request->search) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        $data['services'] = $query->paginate(12);
        $data['referralSummary'] = ReferralService::getUserSummary($user);
        $data['referralLink'] = url('/ref/' . $user->referral_code);
        return view('user.home', $data);
    }
    public function riwayatView()
    {
        $data['orders'] = Orders::where('user_id' , auth()->user()->id)->orderBy('id', 'desc')->get();
        return view('user.riwayat',$data);
    }
    public function depositView()
    {
        $data['deposits'] = \App\Models\Mutasi::where('user_id', auth()->user()->id)
            ->where('type', \App\Models\Mutasi::TYPE_IN)
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        return view('user.deposit', $data);
    }
    public function mutasiView()
    {
        $data['mutasi'] = \App\Models\Mutasi::where('user_id' , auth()->user()->id)->orderBy('id', 'desc')->get();
        return view('user.mutasi',$data);
    }
    


    public function index()
    {
        $data['productPopulers'] = Orders::with('product.service')->orderBy('id', 'desc')->limit(6)->get();
        $data['products'] = Services::active()->get();
        return view('index',$data);
    }

    public function cekPesananView()
    {
        $data['orders10'] = Orders::orderBy('created_at', 'desc')->take(50)->get();
        return view('cek-pesanan',$data);
    }

    public function daftarHargaView(Request $request)
    {
        $productsQuery = Products::with('service')
            ->whereHas('service', function ($query) {
                $query->active();
            });

        if ($request->filled('cat')) {
            $productsQuery->where('service_id', $request->cat);
        }

        $data['products'] = $productsQuery->orderBy('id', 'desc')->get();
        $data['services'] = Services::active()->orderBy('id', 'desc')->get();
        return view('daftar-harga', $data);
    }

    public function leaderboardView(Request $request)
    {
        $allowedPeriods = ['all', 'month', 'week', 'today'];
        $period = strtolower(trim((string) $request->query('period', 'all')));
        if (!in_array($period, $allowedPeriods, true)) {
            $period = 'all';
        }

        $startDate = null;
        if ($period === 'today') {
            $startDate = Carbon::today();
        } elseif ($period === 'week') {
            $startDate = Carbon::now()->startOfWeek();
        } elseif ($period === 'month') {
            $startDate = Carbon::now()->startOfMonth();
        }

        $baseQuery = DB::table('orders')
            ->join('users', 'orders.user_id', '=', 'users.id')
            ->where('orders.user_id', '>', 0)
            ->where('orders.status', 'completed')
            ->where('orders.order_status', '!=', 'cancelled')
            ->where('users.level', '!=', 'banned');

        if ($startDate !== null) {
            $baseQuery->where('orders.created_at', '>=', $startDate);
        }

        $spenders = (clone $baseQuery)
            ->select(
                'users.id',
                'users.name',
                'users.level',
                DB::raw('SUM(orders.total) as total_spend'),
                DB::raw('COUNT(orders.id) as total_orders'),
                DB::raw('MAX(orders.created_at) as last_order_at')
            )
            ->groupBy('users.id', 'users.name', 'users.level')
            ->orderByDesc('total_spend')
            ->orderByDesc('total_orders')
            ->orderBy('users.id', 'asc')
            ->limit(20)
            ->get();

        $userSummary = null;
        if (auth()->check() && auth()->user()->level !== 'banned') {
            $allRanked = (clone $baseQuery)
                ->select(
                    'users.id',
                    DB::raw('SUM(orders.total) as total_spend'),
                    DB::raw('COUNT(orders.id) as total_orders')
                )
                ->groupBy('users.id')
                ->orderByDesc('total_spend')
                ->orderByDesc('total_orders')
                ->orderBy('users.id', 'asc')
                ->get();

            $authId = (int) auth()->id();
            $foundRank = null;
            $foundSpend = 0;
            $foundOrders = 0;

            foreach ($allRanked as $idx => $row) {
                if ((int) $row->id === $authId) {
                    $foundRank = $idx + 1;
                    $foundSpend = (int) $row->total_spend;
                    $foundOrders = (int) $row->total_orders;
                    break;
                }
            }

            $userSummary = [
                'rank' => $foundRank,
                'total_spend' => $foundSpend,
                'total_orders' => $foundOrders,
            ];
        }

        return view('leaderboard', [
            'spenders' => $spenders,
            'topThree' => $spenders->take(3),
            'period' => $period,
            'userSummary' => $userSummary,
        ]);
    }

    public function orderView(Request $request)
    {
        $data['params'] = $request;
        $data['service'] = Services::where('slug', $request->slug)->firstOrFail();
        $data['products'] = Products::with('service')
            ->withCount('orders')
            ->where('service_id', $data['service']->id)
            ->orderBy('price', 'asc')
            ->get();

        $cookieCode = $request->cookie(ReferralService::COOKIE_NAME);
        $referrer = ReferralService::findReferrerByCode($cookieCode);
        if ($referrer && (!auth()->check() || (int) $referrer->id !== (int) auth()->id())) {
            $data['referralCode'] = $referrer->referral_code;
            $data['referrerName'] = $referrer->name;
        } else {
            $data['referralCode'] = '';
            $data['referrerName'] = null;
        }

        return view('order', $data);
    }

    public function paymentView(Request $request)
    {
        $data['params'] = $request;
        $data['service'] = Services::where('slug',$request->slug)->first();
        $data['order'] = Orders::where('invoice',$request->invoice)->first();
        if(!$data['order'] || $data['order']->product?->item == null || $data['order']->product?->item == '')
        {
            return redirect('/')->with('error','Produk tidak ditemukan');
        }
        if ((int) $data['order']->user_id > 0) {
            if (!auth()->check() || ((int) auth()->id() !== (int) $data['order']->user_id && auth()->user()->level !== 'admin')) {
                return redirect('/')->with('error', 'Anda tidak memiliki akses ke pesanan ini.');
            }
        }
        $data['paymentGateway'] = \App\Models\PaymentGateway::where('code', $data['order']->payment_method)->first();
        return view('payment',$data);
    }

    public function categoryView(Request $request)
    {
        $postpaidId = Services::where('category', 'postpaid')->first()?->id;
        $pulsaId = Services::where('category', 'pulsa')->first()?->id;
        $tokenId = Services::where('category', 'token')->first()?->id;
        $internetId = Services::where('category', 'internet')->first()?->id;

        $dataType = [
            'tagihan' => $postpaidId ? Products::where('service_id', $postpaidId)->get() : collect(),
            'pulsa' => $pulsaId ? Products::where('service_id', $pulsaId)->get() : collect(),
            'listrik' => $tokenId ? Products::where('service_id', $tokenId)->get() : collect(),
            'paket-internet' => $internetId ? Products::where('service_id', $internetId)->get() : collect(),
        ];

        $slug = (string) $request->slug;
        if (!array_key_exists($slug, $dataType)) {
            abort(404);
        }

        $data['params'] = $request;
        $data['data'] = $dataType[$slug];
        $data['all'] = $dataType;
        return view('category', $data);
    }

    public function detailPost(Request $request)
    {
        $data['post'] = Posts::where('slug', $request->slug)->firstOrFail();
        return view('pages', $data);
    }

}
