<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Kantin Pintar
|--------------------------------------------------------------------------
|
| Semua nilai dari .env yang dibutuhkan SAAT RUNTIME harus lewat file ini.
| JANGAN memanggil env() langsung di controller/middleware: setelah
| `php artisan config:cache`, env() untuk key baru mengembalikan null
| dan menyebabkan key Midtrans hilang (lihat laporan audit: CRITICAL-2,
| MEDIUM-4).
|
*/

return [

    // Payment gateway Midtrans (top-up online)
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
    ],

    // reCAPTCHA login
    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

];
