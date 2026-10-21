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
        // TEMUAN LIVE 2026-10-19: Espay memakai DUA kredensial berbeda.
        //  - api_key       (32 char) → Embed Kit iframe (SHA1 paymentId+'590'+key).
        //  - signature_key (16 char) → signature REST API (##KEY##rq##order##MODE##).
        // Memakai api_key untuk REST API menghasilkan "IRF Signature Error"
        // pada SEMUA request, termasuk Check Payment Status.
        'signature_key' => env('ESPAY_SIGNATURE_KEY'),
        'password' => env('ESPAY_PASSWORD'),
        'is_production' => env('ESPAY_IS_PRODUCTION', false),
        'api_url' => env('ESPAY_API_URL', 'https://sandbox-api.espay.id'),
        'kit_url' => env('ESPAY_KIT_URL', 'https://sandbox-kit.espay.id'),
    ],

    // Payment gateway iPayMu (top-up online, gateway kedua) — ditambah 2026-10-19.
    // Mode sandbox dulu; production tinggal swap VA + API key (signature spec sama).
    // SEC: sama dengan espay — bila VA/API key kosong, pembayaran online dinonaktifkan.
    'ipaymu' => [
        'va' => env('IPAYMU_VA'),
        'api_key' => env('IPAYMU_API_KEY'),
        'is_production' => env('IPAYMU_IS_PRODUCTION', false),
        'api_url' => env('IPAYMU_API_URL', 'https://sandbox.ipaymu.com/api/v2'),
        'callback_url' => env('IPAYMU_CALLBACK_URL'),
        'return_url' => env('IPAYMU_RETURN_URL'),
        'cancel_url' => env('IPAYMU_CANCEL_URL'),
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
        // Masa berlaku tagihan gateway (menit). Lewat batas ini, tagihan yang
        // belum dibayar DITUTUP (bukan dikredit) supaya ortu bisa membuat
        // tagihan baru. Lihat Topup::scopeOverdueGateway().
        'topup_expiry_minutes' => (int) env('PARENT_TOPUP_EXPIRY_MINUTES', 1440),

        // Batas pengajuan topup MANUAL per 24 jam (per siswa, per akun ortu).
        // Hanya pengajuan yang masih menunggu admin yang dihitung, sehingga
        // ortu tidak terkunci oleh pengajuan yang sudah ditolak/kedaluwarsa.
        'topup_manual_max_per_day' => (int) env('PARENT_TOPUP_MANUAL_MAX_PER_DAY', 3),
    ],

];
