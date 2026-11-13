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

    // Payment gateway DOKU (DOKU Checkout — non-SNAP).
    //
    // Satu-satunya gateway online. Flip for Business DIHAPUS PERMANEN
    // (keputusan 2026-11-08): status akun & kredensial tidak jelas, dan tidak
    // ada satu pun transaksi Flip yang pernah tercatat di database. Kode lama
    // tetap bisa dipulihkan dari riwayat git bila suatu hari dibutuhkan.
    //
    //
    // Ortu diarahkan ke halaman bayar DOKU, lalu DOKU
    // mengirim HTTP notification ke /api/topup/doku/notification dan saldo
    // dikredit otomatis setelah TERVERIFIKASI.
    //
    // SEC (fail-closed): bila client_id ATAU secret_key kosong, opsi Doku
    // TIDAK ditampilkan dan SEMUA callback ditolak — tidak ada kredit saldo.
    //
    // Catatan implementasi:
    //  - Auth API : signature non-SNAP di header (Client-Id, Request-Id,
    //               Request-Timestamp, Request-Target, Digest) — HMAC-SHA256
    //               dengan secret key, base64, prefix "HMACSHA256=".
    //  - Callback : signature header DIVERIFIKASI (pertahanan lapis 1), TETAPI
    //               yang jadi bukti uang tetap Check Status API
    //               (GET /orders/v1/status/{invoice_number}) — body callback
    //               tidak pernah dipercaya untuk soal nominal/status.
    //  - Sandbox DOKU sedang bermasalah (2026-11-07), jadi integrasi ini belum
    //               bisa diuji end-to-end. Kode sengaja dibuat fail-closed.
    'doku' => [
        // Mode integrasi DOKU.
        //
        //   checkout — DOKU Checkout non-SNAP (halaman bayar DOKU). Perilaku
        //              yang berjalan sekarang. DEFAULT.
        //   snap     — DOKU SNAP Direct API (VA DGPC) via DokuSnapGateway.
        //
        // Dibaca lewat App\Services\Gateways\TopupGatewayManager. Jangan
        // memanggil DokuTopupService langsung dari kode baru — pakai kontrak
        // App\Contracts\TopupGateway agar perpindahan ke SNAP tidak menyentuh
        // pemanggil.
        'mode' => env('KANTIN_DOKU_MODE', 'checkout'),

        'client_id' => env('DOKU_CLIENT_ID'),
        'secret_key' => env('DOKU_SECRET_KEY'),
        // Sandbox: https://api-sandbox.doku.com — Production: https://api.doku.com
        'base_url' => env('DOKU_BASE_URL', 'https://api.doku.com'),
        'is_staging' => env('DOKU_IS_STAGING', false),
        // URL publik notification (didaftarkan di Dashboard DOKU → Notification URL).
        'callback_url' => env('DOKU_CALLBACK_URL', env('APP_URL', 'https://kantin.kaffahislamicschool.sch.id') . '/api/topup/doku/notification'),
        'redirect_url' => env('DOKU_REDIRECT_URL', env('APP_URL', 'https://kantin.kaffahislamicschool.sch.id') . '/parent/topup/riwayat'),
        'cancel_url' => env('DOKU_CANCEL_URL', env('APP_URL', 'https://kantin.kaffahislamicschool.sch.id') . '/parent/topup/riwayat'),
        'title' => env('DOKU_TITLE', 'Top Up Saldo Kantin Kaffah'),
        // Masa berlaku halaman bayar DOKU (MENIT) — default DOKU 60 menit.
        // Ini masa hidup HALAMAN BAYAR, bukan masa berlaku tagihan internal.
        // Bila ortu membayar setelah tagihan internal ditutup (expired), uang
        // tetap masuk setelah Check Status membuktikannya — dicatat sebagai
        // pembayaran telat.
        'payment_due_minutes' => (int) env('DOKU_PAYMENT_DUE_MINUTES', 60),
        // Verifikasi signature pada HTTP notification (pertahanan lapis 1).
        // Default AKTIF. Bila format signature notifikasi DOKU ternyata
        // berbeda dari dokumentasi, jangan matikan ini tanpa menggantinya
        // dengan pemeriksaan lain — Check Status tetap jadi bukti uang.
        'verify_signature' => env('DOKU_VERIFY_SIGNATURE', true),

        // -----------------------------------------------------------------
        // SNAP Direct API (mode=snap)
        // -----------------------------------------------------------------
        // Client ID & Secret Key SNAP dipakai ulang dari doku.client_id /
        // doku.secret_key (sandbox DOKU memakai pasangan yang sama).
        // Private key RSA: kita yang generate, public key-nya terdaftar di
        // Dashboard DOKU → Merchant Public Key. Isi file TIDAK pernah dicetak.
        'snap' => [
            'private_key_path' => env('DOKU_SNAP_PRIVATE_KEY_PATH'),
            'doku_public_key_path' => env('DOKU_SNAP_DOKU_PUBLIC_KEY_PATH'),
            // Channel VA SNAP yang dipakai. Semua channel di bawah sudah
            // diuji Create VA di sandbox (2002700 Successful).
            'channel' => env('DOKU_SNAP_CHANNEL', 'VIRTUAL_ACCOUNT_BCA'),

            // Peta channel SNAP. WAJIB per-channel, diambil dari Dashboard
            // DOKU → Configuration → Virtual Account → Configure:
            //
            //   partnerServiceId = Merchant BIN (8 char, left-pad SPASI)
            //   customerNo       = Prefix Customer + digit acak
            //
            // JANGAN memakai "Partner Service ID" (contoh BCA 19008) sebagai
            // partnerServiceId — DOKU menolaknya 4032715 "Combination of
            // partnerServiceId, customerNo, and virtualAccountNo". Yang benar
            // adalah Merchant BIN (contoh BCA 190089). Bukti uji 2026-11-12.
            //
            // Panjang customerNo maksimum 9 digit untuk BIN 6 digit (VA total
            // 16 digit); lebih dari itu ditolak 4032715.
            // `label` = nama bank yang ditampilkan ke ortu.
            // `enabled` = boleh dipilih ortu di portal. Matikan salah satu
            // bila bank tersebut sedang gangguan — VA yang sudah terlanjur
            // dibuat tetap bisa dibayar (nomornya tidak berubah).
            'channels' => [
                'VIRTUAL_ACCOUNT_BCA' => [
                    'label' => 'BCA',
                    'enabled' => env('DOKU_SNAP_ON_BCA', true),
                    'merchant_bin' => env('DOKU_SNAP_BIN_BCA', '190089'),
                    'prefix' => env('DOKU_SNAP_PREFIX_BCA', '9'),
                ],
                'VIRTUAL_ACCOUNT_BANK_MANDIRI' => [
                    'label' => 'Mandiri',
                    'enabled' => env('DOKU_SNAP_ON_MANDIRI', true),
                    'merchant_bin' => env('DOKU_SNAP_BIN_MANDIRI', '861880'),
                    'prefix' => env('DOKU_SNAP_PREFIX_MANDIRI', '0'),
                ],
                'VIRTUAL_ACCOUNT_BSI' => [
                    'label' => 'BSI',
                    'enabled' => env('DOKU_SNAP_ON_BSI', true),
                    'merchant_bin' => env('DOKU_SNAP_BIN_BSI', '202020'),
                    'prefix' => env('DOKU_SNAP_PREFIX_BSI', '2'),
                ],
                'VIRTUAL_ACCOUNT_BNI' => [
                    'label' => 'BNI',
                    'enabled' => env('DOKU_SNAP_ON_BNI', true),
                    'merchant_bin' => env('DOKU_SNAP_BIN_BNI', '84923'),
                    'prefix' => env('DOKU_SNAP_PREFIX_BNI', '3'),
                ],
                'VIRTUAL_ACCOUNT_BRI' => [
                    'label' => 'BRI',
                    'enabled' => env('DOKU_SNAP_ON_BRI', true),
                    'merchant_bin' => env('DOKU_SNAP_BIN_BRI', '139256'),
                    'prefix' => env('DOKU_SNAP_PREFIX_BRI', '6'),
                ],
            ],
            // Umur cache access token B2B (detik). Token DOKU 900s, cache
            // sengaja lebih pendek supaya refresh sebelum kedaluwarsa.
            'token_cache_seconds' => (int) env('DOKU_SNAP_TOKEN_CACHE', 720),
        ],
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
    /*
    |--------------------------------------------------------------------------
    | PREFIX ORDER ID — IDENTITAS UNIT
    |--------------------------------------------------------------------------
    |
    | Order ID (invoice_number gateway) dibentuk:
    |
    |     {prefix}{yymmddHHMM}-{suffix 5 base36}
    |
    | Totalnya WAJIB <= 20 karakter (lihat Topup::MAX_ORDER_ID_LENGTH).
    | Karena itu timestamp sengaja hanya sampai MENIT, bukan detik: prefix
    | 4 karakter + 12 timestamp + 1 pemisah + 5 suffix sudah 22 karakter dan
    | akan ditolak gateway. Keunikan tetap terjaga oleh suffix acak base36
    | (~60 juta kemungkinan) plus pengecekan tabrakan ke database.
    |
    | Satu instalasi = satu unit. Kantin Paseban memakai KTNP, kantin Johar
    | nanti cukup KTNJ lewat .env tanpa mengubah kode.
    |
    */
    'order_prefix' => env('KANTIN_ORDER_PREFIX', 'KTNP'),

    'parent_portal' => [
        // FASE 4: masa berlaku sesi login ortu (menit) sejak 3 data pembanding cocok.
        // Setelah lewat, ortu harus memasukkan ulang NIS + tanggal lahir + 4 digit HP.
        'session_minutes' => (int) env('PARENT_SESSION_MINUTES', 720),
        // Batas percobaan verifikasi (login) yang gagal sebelum lockout.
        'claim_max_attempts' => (int) env('PARENT_CLAIM_MAX_ATTEMPTS', 10),
        // Durasi lockout (detik) setelah melewati batas percobaan gagal.
        'claim_lockout_seconds' => (int) env('PARENT_CLAIM_LOCKOUT_SECONDS', 900), // 15 menit
        // Masa berlaku sesi setup pertama kali (menit) — signed link.
        'setup_session_minutes' => (int) env('PARENT_SETUP_SESSION_MINUTES', 15),
        // Masa berlaku token reset password (menit).
        'password_reset_minutes' => (int) env('PARENT_PASSWORD_RESET_MINUTES', 60),
        // Batas nominal topup yang boleh diajukan ortu.
        'topup_min' => (int) env('PARENT_TOPUP_MIN', 10000),
        'topup_max' => (int) env('PARENT_TOPUP_MAX', 5000000),
        // Masa berlaku tagihan gateway (menit). Disamakan dengan masa berlaku
        // VA/QRIS di halaman bayar Doku (payment_due_minutes = 60) supaya aturan
        // konsisten: "tagihan berlaku 1 jam". Lewat batas ini, tagihan yang
        // belum dibayar DITUTUP (bukan dikredit) supaya ortu bisa membuat
        // tagihan baru. Lihat Topup::scopeOverdueGateway().
        'topup_expiry_minutes' => (int) env('PARENT_TOPUP_EXPIRY_MINUTES', 60),

        // Batas pengajuan topup MANUAL per 24 jam (per siswa, per akun ortu).
        // Hanya pengajuan yang masih menunggu admin yang dihitung, sehingga
        // ortu tidak terkunci oleh pengajuan yang sudah ditolak/kedaluwarsa.
        'topup_manual_max_per_day' => (int) env('PARENT_TOPUP_MANUAL_MAX_PER_DAY', 3),
    ],

];
