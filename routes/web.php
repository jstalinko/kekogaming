<?php

use App\Models\Services;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FrontendUser;
use App\Http\Controllers\FrontendAdmin;
use App\Http\Controllers\API\TriPayController;
use App\Http\Controllers\API\VipaymentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrdersController;
use App\Http\Controllers\Crud\ProductsController;
use App\Http\Controllers\Crud\ServicesController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\PaymentGatewayController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\ReferralController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', [FrontendUser::class, 'index']);

Route::get('/dashboard', [FrontendUser::class, 'homeView'])->middleware('auth');
Route::post('/dashboard/pin', [AuthController::class, 'savePin'])->middleware(['auth', 'throttle:10,1'])->name('user.pin.save');
Route::get('/riwayat', [FrontendUser::class, 'riwayatView'])->middleware('auth');
Route::get('/saldo/deposit', [FrontendUser::class, 'depositView'])->middleware('auth');
Route::post('/saldo/deposit', [DashboardController::class, 'deposit'])->middleware(['auth', 'throttle:10,1']);
Route::get('/saldo/mutasi' , [FrontendUser::class , 'mutasiView'])->middleware('auth');
Route::get('/referral', [ReferralController::class, 'userIndex'])->middleware('auth')->name('user.referral');
Route::post('/referral/withdraw', [ReferralController::class, 'userWithdraw'])->middleware('auth')->name('user.referral.withdraw');

Route::get('/ref/{code}', [ReferralController::class, 'capture'])->name('referral.capture');
Route::get('/cek-pesanan', [FrontendUser::class, 'cekPesananView']);
Route::get('/daftar-harga', [FrontendUser::class, 'daftarHargaView']);
Route::get('/leaderboard', [FrontendUser::class, 'leaderboardView'])->name('leaderboard');
Route::get('/order/{slug}', [FrontendUser::class, 'orderView']);
Route::get('/api/payment/channels', [TriPayController::class, 'channels']);
Route::post('/api/payment/make', [TriPayController::class, 'makeTransaction'])->middleware('throttle:20,1');
Route::get('/api/cek-promo', [DashboardController::class, 'cekPromo'])->middleware('throttle:20,1');
Route::get('/api/games/check', [VipaymentController::class, 'gameCheck'])->middleware('throttle:30,1');

Route::group(['prefix' => 'api', 'middleware' => 'admin'], function () {
    Route::get('/profile', [VipaymentController::class, 'profile']);
    Route::group(['prefix' => 'services'], function () {
        Route::get('/game-streaming', [VipaymentController::class, 'gameAll']);
        Route::get('/prepaid', [VipaymentController::class, 'prepaidAll']);
        Route::get('/postpaid', [VipaymentController::class, 'postpaidAll']);
        Route::get('/sosmed', [VipaymentController::class, 'sosmedAll']);
        Route::post('/refresh-game', [VipaymentController::class, 'refreshGameAll']);
    });
});
Route::get('/category/{slug}' , [FrontendUser::class, 'categoryView'])->name('category');
Route::get('/payment/{invoice}', [FrontendUser::class, 'paymentView'])->name('payment');
Route::get('/p/{slug}',[FrontendUser::class , 'detailPost']);

Route::group(['prefix' => 'auth'], function () {
    Route::get('/login', [FrontendAdmin::class, 'loginView'])->name('auth.login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login');
    Route::get('/register', [FrontendUser::class, 'registerView'])->name('auth.register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register');
    Route::get('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/changepass', [AuthController::class, 'changePass'])->middleware(['auth', 'throttle:5,1']);

});



Route::group(['prefix' => 'adminpanel' , 'middleware' => 'admin'], function () {
    Route::get('/', function () {
        return redirect()->route('adminpanel.home');
    });
    /** frontend */
    Route::get('/home', [FrontendAdmin::class, 'homeView'])->name('adminpanel.home');
    Route::get('/websetting', [FrontendAdmin::class, 'websettingView'])->name('adminpanel.websetting');

    Route::get('/services/add', [FrontendAdmin::class, 'addServiceView'])->name('adminpanel.services.add');
    Route::get('/services/{id}/edit/', [FrontendAdmin::class, 'editServiceView'])->name('adminpanel.services.edit');

    Route::get('/services', [FrontendAdmin::class, 'servicesView'])->name('adminpanel.services');

    Route::get('/orders', [FrontendAdmin::class, 'ordersView'])->name('adminpanel.orders');
    //Route::get('/orders/edit/{id}' , [FrontendAdmin::class, 'editOrderView'])->name('adminpanel.orders.edit');

    Route::get('/products', [FrontendAdmin::class, 'productsView'])->name('adminpanel.products');
    Route::get('/products/add', [FrontendAdmin::class, 'addProductView'])->name('adminpanel.products.add');
    Route::get('/products/bulk', [FrontendAdmin::class, 'addBulkProductView'])->name('adminpanel.products.addbulk');
    Route::get('/products/api', [FrontendAdmin::class, 'addApiProductView'])->name('adminpanel.products.addapi');
    Route::post('/products/api/export', [ProductsController::class, 'exportApiProducts'])->name('adminpanel.products.api.export');

    Route::post('/products/bulk', [ProductsController::class, 'storeBulk']);

    Route::get('/products/{id}/edit', [FrontendAdmin::class, 'editProductView'])->name('adminpanel.products.edit');

    Route::get('/providers', [FrontendAdmin::class, 'providersView'])->name('adminpanel.provider');
    Route::get('/providers/add', [FrontendAdmin::class, 'addProviderView'])->name('adminpanel.provider.add');
    Route::get('/providers/{id}/edit', [FrontendAdmin::class, 'editProviderView'])->name('adminpanel.provider.edit');


    Route::get('/users', [FrontendAdmin::class, 'usersView'])->name('adminpanel.users');
    Route::get('/posts' , [FrontendAdmin::class , 'postsView'])->name('adminpanel.posts');
    Route::get('/posts/add' , [FrontendAdmin::class , 'addPostView'])->name('adminpanel.posts.add');
    Route::get('/posts/{id}/edit' , [FrontendAdmin::class , 'editPostView'])->name('adminpanel.posts.edit');
    Route::get('/voucher', [FrontendAdmin::class, 'voucherView'])->name('adminpanel.voucher');
    Route::get('/voucher/add', [FrontendAdmin::class, 'addVoucherView'])->name('adminpanel.voucher.add');
    Route::get('/voucher/{id}/edit', [FrontendAdmin::class, 'editVoucherView'])->name('adminpanel.voucher.edit');



    /** backend */
    Route::post('/voucher/add', [PromoController::class, 'store']);
    Route::post('/voucher/{id}/edit', [PromoController::class, 'update']);
    Route::post('/voucher/{id}/delete', [PromoController::class, 'destroy'])->name('adminpanel.voucher.delete');

    Route::post('/products/{id}/delete', [ProductsController::class, 'destroy'])->name('adminpanel.products.delete');
    Route::post('/products/{id}/edit' ,[ProductsController::class , 'update'] );
    Route::post('/products/add', [ProductsController::class, 'store']);
    Route::post('/products/deletecat' , [ProductsController::class , 'destroyCat']);
    Route::post('/products/bulk-delete', [ProductsController::class, 'destroyBulk'])->name('adminpanel.products.bulk_delete');


    Route::post('/orders/status', [OrdersController::class, 'changeStatus'])->name('adminpanel.orders.status');
    Route::post('/services/{id}/delete', [ServicesController::class, 'destroy'])->name('adminpanel.services.delete');
    Route::post('/services/{id}/toggle', [ServicesController::class, 'toggleActive'])->name('adminpanel.services.toggle');
    Route::post('/services/{id}/edit', [ServicesController::class, 'update']);
    Route::post('/services/add', [ServicesController::class, 'store']);

    Route::post('/posts/add' , [DashboardController::class , 'addPost']);
    Route::post('/posts/{id}/edit' , [DashboardController::class , 'editPost']);
    Route::post('/posts/{id}/delete' , [DashboardController::class , 'deletePost'])->name('adminpanel.posts.delete');

    Route::post('/users/level' , [DashboardController::class , 'userLevelChange'])->name('adminpanel.users.level');
    Route::post('/users/bulk-action', [DashboardController::class, 'userBulkAction'])->name('adminpanel.users.bulk');
    Route::get('/referrals', [ReferralController::class, 'adminIndex'])->name('adminpanel.referrals');
    Route::post('/referrals/withdrawals/{id}/approve', [ReferralController::class, 'adminApproveWithdrawal'])->name('adminpanel.referrals.approve');
    Route::post('/referrals/withdrawals/{id}/reject', [ReferralController::class, 'adminRejectWithdrawal'])->name('adminpanel.referrals.reject');
    Route::get('/deposits', [DepositController::class, 'adminIndex'])->name('adminpanel.deposits');
    Route::post('/deposits/{id}/approve', [DepositController::class, 'adminApprove'])->name('adminpanel.deposits.approve');
    Route::post('/deposits/{id}/reject', [DepositController::class, 'adminReject'])->name('adminpanel.deposits.reject');

    Route::get('/payments', [PaymentGatewayController::class, 'index'])->name('adminpanel.payments');
    Route::get('/payments/add', [PaymentGatewayController::class, 'create'])->name('adminpanel.payments.add');
    Route::post('/payments/add', [PaymentGatewayController::class, 'store'])->name('adminpanel.payments.store');
    Route::get('/payments/{id}/edit', [PaymentGatewayController::class, 'edit'])->name('adminpanel.payments.edit');
    Route::post('/payments/{id}/edit', [PaymentGatewayController::class, 'update'])->name('adminpanel.payments.update');
    Route::post('/payments/{id}/toggle', [PaymentGatewayController::class, 'toggleActive'])->name('adminpanel.payments.toggle');
    Route::post('/payments/{id}/delete', [PaymentGatewayController::class, 'destroy'])->name('adminpanel.payments.delete');
    Route::post('/payments/sync-tripay', [PaymentGatewayController::class, 'syncTripay'])->name('adminpanel.payments.sync');
    Route::post('/websetting',[DashboardController::class , 'webSetting']);
    Route::post('/websetting/banner/save', [DashboardController::class, 'saveBanners']);
    Route::post('/websetting/banner/delete', [DashboardController::class, 'deleteBanner']);

});
