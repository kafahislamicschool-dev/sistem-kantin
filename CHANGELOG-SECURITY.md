# CHANGELOG — SECURITY PATCH Sistem Kantin Pintar

Tanggal: 2026-10-16
Executor: Kalista (patch resume, otorisasi eksplisit My Lord Riva)
Lingkup: `/root/sistem_kantin` (working tree, TANPA commit/push)

Legend verifikasi: ✅ = terverifikasi dinamis di instance lokal `127.0.0.1:8099` (SQLite test DB `database/testing_local.sqlite`, terpisah dari DB lain) dengan bukti output aktual.

---

## CRITICAL

### C1 — Total POS dihitung ulang di server ✅
- **File**: `app/Http/Controllers/PosController.php` (method `store`)
- **Perubahan**:
  - `total_amount` dari klien TIDAK dipercaya. Nilai klien hanya dipakai untuk deteksi mismatch (audit log `POS total mismatch`).
  - Pre-check saldo memakai total hasil hitung server (price_sell × qty dari DB), lalu di dalam `DB::transaction` total dihitung ulang dengan `Product::lockForUpdate()` (konsisten pola `app/Services/TransactionService.php`).
  - Harga & subtotal item di `TransactionItem` diambil dari harga DB, bukan payload klien.
  - Respons `sisa_saldo` dibaca ulang dari DB (`$student->fresh()`) agar konsisten.
- **Verifikasi**:
  - Klien kirim `total_amount=1` (manipulasi) → DB mencatat `total_amount = 5000` (3000+2000 dari DB), saldo terpotong benar (50000→45000), stok turun benar (100→98, 20→18), log mismatch muncul: `POS total mismatch: klien kirim 1, server hitung 5000`.
  - Harga palsu dari klien (`price=1`) → DB mencatat 2000 (harga DB), saldo siswa 5000→3000 di DB dan di respons API (1000 pada transaksi berikutnya, cocok dengan DB).
  - Flow sah tidak rusak: stok kurang ditolak, limit jajan harian ditolak dengan pesan benar (`Limit Jajan Habis! Sisa kuota jajan hari ini: Rp 5.000`), topup manual admin tetap berfungsi.

### C2 — Midtrans webhook fail-closed ✅
- **File**: `app/Http/Controllers/Api/TopupApiController.php` (method `callback`)
- **Perubahan**:
  - `MIDTRANS_SERVER_KEY` kosong → callback DITOLAK 400 (dulu: hash dengan key kosong tetap bisa cocok → saldo gratis).
  - Signature diverifikasi `hash_equals(sha512(order_id+status_code+gross_amount+serverKey))` (constant-time).
  - `order_id` wajib dikenal di tabel `topups` (404 jika tidak).
  - `gross_amount` payload wajib sama dengan amount di DB (400 jika beda).
  - Status diverifikasi ulang langsung ke Midtrans API (`Midtrans\Transaction::status`); gagal verifikasi = fail-closed 400, saldo TIDAK ditambahkan.
  - Kredit saldo idempotent & atomic: `DB::transaction` + `lockForUpdate` + cek status `pending` di dalam lock (anti double-credit).
  - Konfigurasi Midtrans via `config('kantin.midtrans.*')`, bukan `env()` runtime (aman setelah `config:cache`).
- **Verifikasi**:
  - Tanpa server key → `{"message":"Callback rejected: payment gateway not configured"}` HTTP 400.
  - Key terpasang + signature palsu → HTTP 403 `invalid signature`.
  - Signature valid + order tak dikenal → HTTP 404 `unknown order`.
  - Signature valid + amount cocok + order pending, tapi API Midtrans tak terjangkau (key dummy) → HTTP 400 `unable to verify transaction with Midtrans`, saldo siswa TETAP 5000 (tidak bertambah).

### C3 — Installer terkunci setelah install ✅
- **File**: `app/Http/Middleware/CheckInstallation.php`, `app/Http/Controllers/InstallController.php`, `config/kantin.php` (baru)
- **Perubahan**:
  - Status instalasi dicek via dua lapis: flag `config('kantin.installed')` (dari `APP_INSTALLED`) + file lock fisik `storage/app/installed` (dibuat installer saat selesai).
  - `env()` runtime diganti `config()` di seluruh pengecekan (env() selalu null setelah `config:cache` → installer terbuka kembali).
  - `InstallController@index` dan `InstallController@setup` melakukan pengecekan sendiri (defense in depth); setup menolak 403 JSON bila sudah ter-install.
- **Verifikasi**:
  - Ter-install: `GET /install` → 302 ke `/`; `POST /install/setup` → ditolak (redirect + guard 403 di controller).
  - Setelah `php artisan config:cache` (skenario produksi) → installer TETAP terkunci (dua lapis bekerja).
  - Simulasi cache basi: `APP_INSTALLED=false` di config TAPI file lock ada → `isInstalled()` tetap `true`, installer terkunci.
  - Belum ter-install (lock dihapus) → `GET /install` 200 (flow instalasi normal tidak rusak).

## HIGH

### H1 — Auth + throttle /api/topup/request ✅
- **File**: `routes/api.php`, `app/Http/Controllers/Api/TopupApiController.php`, `app/Models/User.php`
- **Perubahan**:
  - `/api/topup/request` → middleware `auth:sanctum` + `throttle:10,1`.
  - `/api/topup/status/{order_id}` → `auth:sanctum` + `throttle:20,1` (anti enum order_id).
  - `/api/topup/callback` → tanpa auth (dipanggil server Midtrans) tapi `throttle:60,1`; validasi ketat di controller (C2).
  - Record topup `pending` hanya dibuat SETELAH Snap token berhasil (spam tidak menghasilkan record sampah).
  - Exception Midtrans tidak dibocorkan ke klien; hanya pesan generik 500 + log server.
  - **Fix pendukung**: trait `Laravel\Sanctum\HasApiTokens` ditambahkan ke `App\Models\User` (sebelumnya hilang sehingga `auth:sanctum` mustahil sukses — token tidak bisa dibuat/divalidasi).
- **Verifikasi**:
  - Tanpa token → 401 `Unauthenticated.` (ping endpoint tetap terbuka).
  - Dengan token ortu → 200 `{"status":"success","data":{...,"payment_status":"pending",...}}` di endpoint status; endpoint request menghasilkan error 500 yang rapi (bukan crash) karena Snap API tak terjangkau di sandbox.
  - Throttle: 11 request cepat → request ke-11 dan seterusnya `429` (10 pertama lolos sesuai rate).

### H2 — APP_DEBUG=false & tidak bocorkan exception ✅
- **File**: `.env.example`, `app/Http/Controllers/PosController.php`, `app/Http/Controllers/Api/TopupApiController.php`, `app/Http/Controllers/StudentController.php`
- **Perubahan**: `APP_DEBUG=false` di `.env.example`; semua handler exception mengirim pesan generik ke klien + mencatat detail ke `Log::error`.
- **Verifikasi**: dengan `APP_DEBUG=false`, error menampilkan hanya `{"message":"CSRF token mismatch."}` tanpa stack trace (sebelumnya: full stack dengan path vendor bocor).

### H3 — composer/npm update ✅ (dengan catatan)
- **File**: `composer.lock`, `package-lock.json`
- **Perubahan**:
  - `composer update` (66 paket naik): Laravel framework v12.47.0→v12.70.0, guzzlehttp/guzzle 7.10.0→7.15.5 (CVE-2026-69245/69246), league/commonmark 2.8.0→2.10.3 (14 advisory), phpoffice/phpspreadsheet (9 advisory), symfony/http-foundation & routing & mime (CVE terkait), dll.
  - `composer audit` SETELAH update: **No security vulnerability advisories found** (sebelumnya 58 advisory / 17 paket).
  - `npm audit fix`: 19 (3 moderate, 14 high, 2 critical) → 7 (5 high, 2 moderate).
- **Belum bisa diperbaiki (dicatat)**: 7 advisory npm tersisa (`braces`, `chokidar`, `fast-glob`, `micromatch`, `postcss-nested`, `postcss-selector-parser`, `tailwindcss` v3 chain). Satu-satunya fix adalah upgrade `tailwindcss` v3 → v4 yang **breaking change** (`isSemVerMajor=true`) — di luar lingkup patch keamanan ini, perlu migrasi UI terpisah. Risiko: build-time saja (devDependencies), tidak terekspos di runtime produksi.
- Verifikasi regressi: `php artisan test` 23 passed / 2 failed (2 failed = test `RegistrationTest` Breeze yang memang matang sejak commit Jan 2026 — fitur register ditutup permanen pemilik, BUKAN regresi patch; lihat bagian N/A).

## MEDIUM / LOW

### M1 — Throttle endpoint API ✅
- `routes/api.php`: callback `throttle:60,1`, request `throttle:10,1`, status `throttle:20,1`. Terverifikasi lewat uji H1 (429 pada request ke-11).

### M2 — Import CSV validasi + audit trail WalletLog ✅
- **File**: `app/Http/Controllers/StudentController.php`
- **Perubahan**:
  - Validasi per-baris: nama ≤255, NIS `^[A-Za-z0-9\-]+$`, NFC hex 8–20 (jika diisi), saldo 0–10.000.000 numeric.
  - NFC duplikat antar-siswa ditolak (dicek ke DB per NIS lain).
  - Baris bermasalah dilaporkan di pesan sukses (max 5 + counter), baris kosong dihitung `skipped`.
  - Import tetap atomic (`DB::beginTransaction/commit/rollBack`); exception tidak dibocorkan (H2).
  - **Audit trail**: saldo awal siswa baru dari CSV tercatat di `WalletLog` (`type=topup`, description berisi NIS + user ID importan).
- **Verifikasi** (panggilan langsung controller dengan file uji):
  - CSV campur baris jahat → semua baris jahat ditolak dengan pesan spesifik per baris; `NIS '90"03;DROP'` ditolak; saldo `99999999999` ditolak; **0 siswa jahat masuk DB**; data lama tak tersentuh.
  - CSV valid (2 siswa, NFC hex) → 2 siswa dibuat dengan saldo benar (9001→10000, 9005→20000), **2 WalletLog tercatat** (`Saldo awal via import CSV (NIS: 9001) oleh user ID 1`), baris NFC duplikat (CARD001 milik siswa lain) ditolak.

### M3 — Fix migrasi wallet_logs duplikat ✅
- **File**: `database/migrations/2026_01_21_101309_create_wallet_logs_table.php`
- **Perubahan**: guard `Schema::hasTable('wallet_logs')` sebelum `Schema::create` (tabel sudah dibuat migration `2026_01_18_085301_create_kantin_system_tables.php`; dulu `migrate:fresh` gagal "table already exists").
- **Verifikasi**: `php artisan migrate:fresh --seed` sukses penuh tanpa error di DB test.

### L1 — Password min 8 ✅
- **File**: `app/Http/Controllers/UserController.php` — `min:4` → `min:8` pada store + validasi `min:8` pada update password.

### M4 — env() runtime → config() ✅
- **File**: `config/kantin.php` (baru), `app/Http/Controllers/Api/TopupApiController.php`, `app/Http/Middleware/CheckInstallation.php`, `resources/views/auth/login.blade.php`
- Semua akses `env()` runtime dipindah ke `config('kantin.*')` (Midtrans, recaptcha, installed). Grep final: tidak ada `env(` tersisa di app/ routes/ views/ (hanya komentar).

---

## Perbaikan sisa patch sebelumnya yang dipulihkan

1. **`LoginRequest.php` (sisa patch reCAPTCHA test)** — DULU: `g-recaptcha-response` wajib tanpa syarat → login normal BREEZE/Pest gagal (3 test gagal). SEKARANG: reCAPTCHA hanya diwajibkan bila `RECAPTCHA_SECRET_KEY` dikonfigurasi (fail-closed tetap berlaku saat aktif); blade login me-render widget hanya bila `RECAPTCHA_SITE_KEY` ada. Verifikasi: test `users can authenticate using the login screen` hijau kembali.
2. **`PosController` setengah jadi** — `$payAmount` dipakai sebelum didefinisikan (fatal error runtime di path limit harian); loop hitung total dobel (pre-check + in-transaction). Diperbaiki: pre-check terpusat sebelum saldo-check, komentar dipertegas.
3. **`App\Models\User` tanpa `HasApiTokens`** — middleware `auth:sanctum` yang ditambahkan patch sebelumnya tidak akan pernah berhasil. Trait ditambahkan.
4. **Respons `sisa_saldo` POS** — nilai basi dari model in-memory diganti fresh dari DB.

## N/A (tidak diubah, dengan alasan)

- **2 test gagal `RegistrationTest`** — `routes/auth.php` sejak commit `0a0a7f2` (2026-01-18, jauh sebelum patch keamanan) menghapus route register secara sengaja ("FITUR REGISTER DITUTUP PERMANEN DEMI KEAMANAN SISTEM TERTUTUP"). Test Breeze defaultnya usang, bukan regresi patch. Saran: hapus `tests/Feature/Auth/RegistrationTest.php` di PR kebersihan terpisah (tidak dilakukan di sini agar patch tetap fokus keamanan).
- **`.env` lokal** hanya disentuh sementara untuk pengujian (MIDTRANS key dummy, APP_DEBUG=false) dan **dikembalikan ke nilai semula** setelah verifikasi.

## File yang berubah (14 + 1 baru)

| File | Jenis |
|---|---|
| `config/kantin.php` | BARU |
| `.env.example` | M |
| `app/Http/Controllers/Api/TopupApiController.php` | M |
| `app/Http/Controllers/InstallController.php` | M |
| `app/Http/Controllers/PosController.php` | M |
| `app/Http/Controllers/StudentController.php` | M |
| `app/Http/Controllers/UserController.php` | M |
| `app/Http/Middleware/CheckInstallation.php` | M |
| `app/Http/Requests/Auth/LoginRequest.php` | M |
| `app/Models/User.php` | M |
| `database/migrations/2026_01_21_101309_create_wallet_logs_table.php` | M |
| `resources/views/auth/login.blade.php` | M |
| `routes/api.php` | M |
| `composer.lock` | M (update keamanan) |
| `package-lock.json` | M (update keamanan) |

## Checklist kesiapan deploy produksi

- [ ] Isi `MIDTRANS_SERVER_KEY` asli di `.env` produksi (kosong = topup online ditolak fail-closed).
- [ ] Isi `RECAPTCHA_SITE_KEY` + `RECAPTCHA_SECRET_KEY` bila ingin reCAPTCHA login aktif (kosong = login normal tanpa recaptcha).
- [ ] Pastikan `APP_DEBUG=false` di produksi.
- [ ] Jalankan `php artisan config:cache` SETELAH `.env` final (semua kode sudah aman terhadap config:cache).
- [ ] Installer otomatis terkunci setelah instalasi (file `storage/app/installed` dibuat otomatis; jangan dihapus).
- [ ] Build frontend: `npm run build` (sisa 7 advisory npm adalah devDependency tailwind v3 chain; fix membutuhkan migrasi tailwind v4 terpisah).
- [ ] `php artisan migrate --force` untuk DB produksi (migrasi wallet_logs sudah aman untuk fresh & incremental).
