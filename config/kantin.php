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

    // Payment gateway FLIP for Business (Accept Payment — Redirection v3).
    // Menggantikan Espay & iPaymu secara PERMANEN (keputusan 2026-10-26).
    //
    // SEC (fail-closed): bila secret_key ATAU validation_token kosong, pembayaran
    // online dinonaktifkan dan SEMUA callback ditolak — tidak ada kredit saldo.
    //
    // Catatan implementasi:
    //  - Auth API  : header `Authorization: Basic base64(secret_key . ':')`
    //                (dasar, BUKAN signature — tidak ada HMAC di Flip).
    //  - Callback  : Flip TIDAK menandatangani body. Satu-satunya bukti adalah
    //                `validation_token` statis di header yang dibandingkan
    //                hash_equals, LALU nominal & status DI-RE-VERIFIKASI ke API
    //                Flip (GET /v3/pwf/{bill_id}/payment) sebelum saldo dikredit.
    //  - ID        : link_id/bill_link_id akan jadi 19 digit (per 10 Apr 2026) →
    //                SELALU diperlakukan sebagai string, disimpan di VARCHAR.
    'flip' => [
        'secret_key' => env('FLIP_SECRET_KEY'),
        'validation_token' => env('FLIP_VALIDATION_TOKEN'),
        // Staging Flip memakai domain berbeda dari production; URL-nya diberikan
        // oleh PIC Flip (tidak dipublikasikan di dokumentasi).
        'base_url' => env('FLIP_BASE_URL', 'https://bigflip.id/big_api'),
        'is_staging' => env('FLIP_IS_STAGING', true),
        // Company ID merchant (Dashboard Flip → Manage API). Dipakai untuk
        // memvalidasi `company_id` pada callback. Bila KOSONG, pemeriksaan itu
        // tidak dapat dijalankan — dan itu dicatat di log, bukan dilewati diam-diam.
        // Tidak diisi = integrasi tetap jalan (callback v3 tidak selalu
        // mengirim company_id), namun pertahanan lapis pertama jadi nonaktif.
        'company_id' => env('FLIP_COMPANY_ID'),
        // URL publik callback (didaftarkan ke PIC Flip untuk environment staging).
        'callback_url' => env('FLIP_CALLBACK_URL', env('APP_URL', 'https://kantin.kaffahislamicschool.sch.id') . '/api/topup/flip/notification'),
        'redirect_url' => env('FLIP_REDIRECT_URL', env('APP_URL', 'https://kantin.kaffahislamicschool.sch.id') . '/parent/topup/riwayat'),
        'title' => env('FLIP_TITLE', 'Top Up Saldo Kantin Kaffah'),
        'sender_name' => env('FLIP_SENDER_NAME', 'Kantin Kaffah Islamic School'),
    ],

    // Payment gateway DOKU (DOKU Checkout — non-SNAP).
    //
    // Ditambahkan 2026-11-07 sebagai gateway KEDUA di bawah Flip. Alur uangnya
    // SAMA dengan Flip: ortu diarahkan ke halaman bayar DOKU, lalu DOKU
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
        // pembayaran telat, persis seperti Flip.
        'payment_due_minutes' => (int) env('DOKU_PAYMENT_DUE_MINUTES', 60),
        // Verifikasi signature pada HTTP notification (pertahanan lapis 1).
        // Default AKTIF. Bila format signature notifikasi DOKU ternyata
        // berbeda dari dokumentasi, jangan matikan ini tanpa menggantinya
        // dengan pemeriksaan lain — Check Status tetap jadi bukti uang.
        'verify_signature' => env('DOKU_VERIFY_SIGNATURE', true),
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
