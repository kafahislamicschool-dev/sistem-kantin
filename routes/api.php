<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TopupApiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Di sinilah rute untuk aplikasi Mobile / Android / Sistem Luar berada.
| Semua rute di sini otomatis memiliki prefix "/api".
| Jadi URL-nya nanti: namadomain.com/api/topup/request
|
*/

// Endpoint buat ngetes apakah API nyala
Route::get('/ping', function () {
    return response()->json(['message' => 'API Kantin Pintar Ready Boss! 🚀']);
});


/*
|--------------------------------------------------------------------------
| API MIDTRANS (TOP-UP SALDO)
|--------------------------------------------------------------------------
*/

// 1. Endpoint yang ditembak sama HP Android buat minta Token Pembayaran
Route::post('/topup/request', [TopupApiController::class, 'requestTopup']);

// 2. Endpoint Webhook / Notification URL yang ditembak diam-diam oleh Server Midtrans
Route::post('/topup/callback', [TopupApiController::class, 'callback']);