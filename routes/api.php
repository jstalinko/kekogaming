<?php

use App\Http\Controllers\API\TriPayController;
use App\Http\Controllers\API\VipaymentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReferralController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::get('/profile' ,[VipaymentController::class , 'profile']);
Route::get('/search' , [DashboardController::class , 'search']);
Route::post('/cek-pesanan' , [DashboardController::class , 'cekPesanan']);
Route::get('/cek-promo',[DashboardController::class , 'cekPromo']);
Route::get('/referral/check', [ReferralController::class, 'checkCode']);
Route::get('/orders' , [DashboardController::class , 'orders']);
Route::get('/deposit-confirm' , [DashboardController::class , 'confirmDeposit']);

Route::group(['prefix' => '/games'] , function(){
    Route::get('/' , [VipaymentController::class , 'gameAll']);
    Route::get('/check' , [VipaymentController::class , 'gameCheck']);
    Route::get('/validate' , [VipaymentController::class , 'gameValidate']);
});
Route::group(['prefix' => '/services'] , function(){
    Route::get('/game-streaming' , [VipaymentController::class , 'gameAll']);
    Route::get('/prepaid' , [VipaymentController::class , 'prepaidAll']);
    Route::get('/postpaid' , [VipaymentController::class , 'postpaidAll']);
    Route::get('/sosmed', [VipaymentController::class , 'sosmedAll']);
    Route::get('/refresh-game',[VipaymentController::class , 'refreshGameAll']);
});



Route::group(['prefix' => '/payment'] , function(){
    Route::get('/channels' , [TriPayController::class , 'channels'])->middleware([
        \App\Http\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
    ]);
    Route::post('/make' , [TriPayController::class , 'makeTransaction'])->middleware([
        \App\Http\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \App\Http\Middleware\VerifyCsrfToken::class,
    ]);
    Route::get('/detail/{reference}' , [TriPayController::class , 'transactionDetail']);
    Route::get('/check/{reference}' , [TriPayController::class , 'transactionCheck']);
    Route::any('/callback',[TriPayController::class , 'callback']);
});