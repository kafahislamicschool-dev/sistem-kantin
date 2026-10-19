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

    // Payment gateway ESPAY (top-up online) — migrasi dari Midtrans 2026-10-19.
    // SEC: api_key & password rahasia, hanya di server. Semua validasi fail-closed:
    // bila api_key/comm_code kosong, pembayaran online dinonaktifkan & callback ditolak.
    'espay' => [
        'comm_code' => env('ESPAY_COMM_CODE'),
        'api_key' => env('ESPAY_API_KEY'),
        'password' => env('ESPAY_PASSWORD'),
        'is_production' => env('ESPAY_IS_PRODUCTION', false),
        'api_url' => env('ESPAY_API_URL', 'https://sandbox-api.espay.id'),
        'kit_url' => env('ESPAY_KIT_URL', 'https://sandbox-kit.espay.id'),
    ],

    // reCAPTCHA login
    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

    // ---------------------------------------------------------------------
    // Topup MANUAL (transfer bank → konfirmasi WhatsApp → disetujui admin)
    // ---------------------------------------------------------------------
    // Nomor WhatsApp admin (format internasional tanpa '+', contoh 62812xxxx).
    // Dipakai untuk tombol "Kirim Bukti Transfer via WhatsApp".
    'admin_whatsapp' => env('ADMIN_WHATSAPP', '6287801177413'),

    // Rekening tujuan transfer topup manual.
    'bank' => [
        'name' => env('BANK_NAME', 'Bank Syariah Indonesia (BSI)'),
        'account_number' => env('BANK_ACCOUNT_NUMBER', '7123456789'),
        'account_name' => env('BANK_ACCOUNT_NAME', 'Kantin Kaffah Islamic School'),
    ],

    // Portal Orang Tua (Fase 2, 3 & 4)
    'parent_portal' => [
        // FASE 4: masa berlaku sesi login ortu (menit) sejak 3 data pembanding cocok.
        // Setelah lewat, ortu harus memasukkan ulang NIS + tanggal lahir + 4 digit HP.
        'session_minutes' => (int) env('PARENT_SESSION_MINUTES', 720),
        // Batas percobaan verifikasi (login) yang gagal sebelum lockout.
        'claim_max_attempts' => (int) env('PARENT_CLAIM_MAX_ATTEMPTS', 5),
        // Durasi lockout (detik) setelah melewati batas percobaan gagal.
        'claim_lockout_seconds' => (int) env('PARENT_CLAIM_LOCKOUT_SECONDS', 900), // 15 menit
        // Masa berlaku sesi setup pertama kali (menit) — signed link.
        'setup_session_minutes' => (int) env('PARENT_SETUP_SESSION_MINUTES', 15),
        // Masa berlaku token reset password (menit).
        'password_reset_minutes' => (int) env('PARENT_PASSWORD_RESET_MINUTES', 60),
        // Batas nominal topup yang boleh diajukan ortu.
        'topup_min' => (int) env('PARENT_TOPUP_MIN', 10000),
        'topup_max' => (int) env('PARENT_TOPUP_MAX', 5000000),
    ],

];
