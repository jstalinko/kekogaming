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


Route::get('/search', [DashboardController::class, 'search']);
Route::post('/cek-pesanan', [DashboardController::class, 'cekPesanan'])->middleware('throttle:30,1');
Route::get('/referral/check', [ReferralController::class, 'checkCode']);

Route::group(['prefix' => '/games'], function () {
    Route::get('/validate', [VipaymentController::class, 'gameValidate'])->middleware('throttle:30,1');
});

Route::group(['prefix' => '/payment'], function () {
    Route::get('/detail/{reference}', [TriPayController::class, 'transactionDetail']);
    Route::get('/check/{reference}', [TriPayController::class, 'transactionCheck']);
    Route::any('/callback', [TriPayController::class, 'callback']);
});