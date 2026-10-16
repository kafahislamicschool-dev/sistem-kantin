# Laporan Audit Keamanan & Bug — "Sistem Kantin Pintar" (sistem_kantin)

- **Auditor**: Lisa — Senior Software Engineer (AppSec & Laravel)
- **Atasan**: Brody
- **Target**: `/root/sistem_kantin` — Laravel 12.70.0, PHP >= 8.2 (runtime 8.4), Sanctum 4.3.3
- **Sifat**: READ-ONLY. Tidak ada file yang diubah/dihapus, tidak ada deployment.
- **Status codebase**: Belum dideploy. Sudah pernah melewati satu putaran remediasi (banyak komentar `SEC (...)` di kode), sehingga sebagian temuan lama sudah tertutup.

---

## Ringkasan Eksekutif

Kualitas keamanan codebase ini **jauh di atas rata-rata** aplikasi kantin sekolah. Bagian yang paling berisiko pada domain POS/wallet — yaitu **manipulasi harga/total dari klien** dan **verifikasi signature webhook Midtrans** — sudah ditangani dengan benar (server menghitung ulang semua uang; `hash_equals` + fail-closed). Query builder dipakai secara parameterized di seluruh aplikasi, tidak ada `DB::raw` dengan input pengguna, tidak ada `eval`/`shell_exec`.

Temuan yang tersisa terkebanyakan bersifat **defense-in-depth** dan **hardening deployment**, bukan lubang langsung yang bisa dieksploitasi jarak jauh. Namun ada **3 temuan High** yang menurut saya wajib dibereskan sebelum aplikasi menyentuh server produksi, karena satu di antaranya (kebocoran direktori installer) bisa membuka jalan re-installasi total.

| Severity | Jumlah |
|---|---|
| Critical | 0 |
| High | 3 |
| Medium | 6 |
| Low | 5 |

---

## TEMUAN DETAIL

### 🔴 HIGH-1 — Halaman installer pra-instalasi dapat diakses publik tanpa proteksi tambahan

**File:** `routes/web.php:31-32`, `app/Http/Controllers/InstallController.php:11-19`, `app/Http/Middleware/CheckInstallation.php:36-44`

```
routes/web.php:31  Route::get('/install', [InstallController::class, 'index'])->name('installer.index');
routes/web.php:32  Route::post('/install/setup', [InstallController::class, 'setup'])->name('installer.setup');
```

**Analisis:** Saat `APP_INSTALLED=true` (kondisi saat ini di `.env`, baris 66), kedua rute ini sudah **terkunci dengan benar** — `InstallController` memanggil `CheckInstallation::isInstalled()` dan menolak dengan 403, ditambah middleware global di `bootstrap/app.php:16` menendang balik ke `/`. Jadi **tidak ada kerentanan aktif hari ini**.

Masalahnya ada pada **jendela waktu sebelum instalasi**: aplikasi yang belum di-install akan mengekspos `/install/setup` ke siapa pun yang bisa menjangkau HTTP-nya. Form installer menerima `db_host`, `db_port`, `db_name`, `db_user`, `db_pass` dari klien, lalu menulis ulang `.env` (`InstallController::setEnvValue`, baris 101-111) dan menjalankan `Artisan::call('migrate')` + membuat super admin. Penyerang yang menang lomba (race) bisa menunjuk database ke server miliknya sendiri atau menanam kredensial super admin pilihannya.

Selain itu `setEnvValue()` memakai `preg_replace("/^{$key}=.*/m", ...)` **tanpa menyaring karakter newline** pada `$value`. Jika `$key`/`$value` bisa dikendalikan (saat ini terbatas pada field form yang divalidasi, tapi `db_pass` dan `app_name` hanya `string`), karakter `\n` dapat menyuntikkan baris `.env` baru (mis. menambah `APP_DEBUG=true` atau menimpa `APP_ENV`).

**Rekomendasi:**
1. Tambahkan gerbang kedua sebelum instalasi: izinkan `/install*` hanya dari `127.0.0.1`/`::1`, atau minta *install token* sekali-pakai yang dicetak ke console oleh `install.sh`.
2. Di `setEnvValue()`: buang `\r` dan `\n` dari `$value` sebelum ditulis, dan validasi `db_pass` dengan `regex:/^[^\r\n]*$/`.
3. Setelah instalasi selesai, hapus/rename file installer atau pastikan `storage/app/installed` selalu ada sebelum server publik dihidupkan (sudah dilakukan `install.sh` — verifikasi ulang bahwa file lock benar-benar dibuat SEBELUM web server menerima trafik).

---

### 🔴 HIGH-2 — Teka-teki mass assignment: `$guarded = ['id']` di 11 model (termasuk `Student`, `Transaction`, `WalletLog`)

**File:** `app/Models/Student.php:11`, `app/Models/Transaction.php:16`, `app/Models/TransactionItem.php:15`, `app/Models/WalletLog.php:13`, `app/Models/Product.php:9`, `app/Models/Supplier.php:9`, `app/Models/SchoolClass.php:14`, `app/Models/Setting.php:7`, `app/Models/Integration.php:14`

**Analisis:** Semua model inti kecuali `User` dan `Topup` memakai `protected $guarded = ['id']`, yang artinya **semua kolom lain boleh diisi massal** — termasuk kolom finansial/kritis.

Yang paling berbahaya adalah **`Student`**, yang memuat `wallet_balance`. Perhatikan `StudentController::store` (baris 44-58):

```php
'wallet_balance' => 'nullable|numeric|min:0',   // ← DITERIMA DARI FORM
...
Student::create($validated);                    // ← mass assignment
```

Artinya admin yang membuat siswa **memang sengaja** boleh menyetel saldo awal — itu fitur. Tapi karena `$guarded = ['id']`, jika di kemudian hari ada satu saja controller yang menulis `$student->update($request->all())` atau `Student::create($request->except('_token'))`, maka `wallet_balance`, `nis`, `nfc_card_id`, bahkan `user_id` (kepemilikan akun ortu) langsung dapat ditimpa dari request.

Saya sudah **menyisir seluruh controller** (`grep '->all()'`, `grep 'except('`): tidak ada satu pun pemakaian `$request->all()` yang masuk ke `create()`/`update()`. Semua memakai hasil `$request->validate()` yang array-nya ter-filter, atau assignment eksplisit per-field (`UserController:46-48`). Jadi **tidak ada eksploitasi hari ini** — tapi ini ranjau yang tinggal menunggu satu commit ceroboh.

**Rekomendasi:** Ganti `$guarded = ['id']` menjadi `$fillable` eksplisit di semua model, terutama:
- `Student::$fillable = ['name','nis','nfc_card_id','class_id','user_id','phone','email'];` — **tanpa** `wallet_balance` (saldo hanya diubah lewat `topUp()`/`TransactionService`, bukan mass assignment).
- `Transaction`: `invoice_code`, `student_id`, `cashier_id`, `total_amount`, `status`.
- `WalletLog`: `student_id`, `type`, `amount`, `last_balance`, `new_balance`, `description`.

---

### 🔴 HIGH-3 — `IsAdmin` gagal-terbuka bila user adalah `null`

**File:** `app/Http/Middleware/IsAdmin.php:19-28`

```php
if ($request->user() && $request->user()->role !== 'admin') {
    return redirect()->route('pos.index')->with('error', 'Akses Ditolak! ...');
}
return $next($request);   // ← user NULL juga sampai di sini
```

**Analisis:** Kondisi hanya menolak bila `$request->user()` **ada** dan bukan admin. Bila `$request->user()` bernilai `null`, blok `if` dilewati dan request **lolos ke controller**. Hari ini ini tidak dieksploitasi karena seluruh grup yang memakai `IsAdmin` juga dibungkus `Route::middleware('auth')` (`routes/web.php:57` + `:64`), sehingga `auth` akan menendang tamu lebih dulu. Tapi urutan *middleware* adalah detail yang rapuh: `IsAdmin` yang tertulis sebagai satu-satunya penjaga di suatu rute (mis. rute API baru, atau bila `auth` tak sengaja dilepas) akan menjadi **pintu terbuka**.

Ini kesalahan desain fail-open pada komponen keamanan — dan menurut saya lebih layak dianggap High daripada Low justru karena `IsAdmin` adalah gerbang tunggal ke seluruh area admin (users, settings, products, suppliers, students, reports).

**Rekomendasi:** Ubah menjadi fail-closed eksplisit:

```php
$user = $request->user();
if (! $user || $user->role !== 'admin') {
    abort(403);
}
return $next($request);
```

Hindari juga `redirect()->route('pos.index')` untuk kasir, karena itu memaksa kasir yang menembus rute admin tetap "terlihat sukses" — `abort(403)` lebih jelas untuk audit log.

---

### 🟠 MEDIUM-1 — `APP_DEBUG=true` + `APP_ENV=local` pada konfigurasi aktif

**File:** `.env:2` (`APP_ENV`), `.env:4` (`APP_DEBUG`), `.env:5` (`APP_URL`), `.env:21` (`LOG_LEVEL`)

**Analisis:** `.env` aktif memuat `APP_DEBUG=true`, `APP_ENV=local`, `LOG_LEVEL=debug`. Ini benar untuk development, **fatal bila ikut ter-deploy**. Dengan debug aktif, setiap exception menampilkan stack trace lengkap: path server, potongan query SQL, nilai variabel, hingga **kredensial database dan `MIDTRANS_SERVER_KEY`** yang tertangkap dalam trace. Ignition/Laravel 12 juga mengekspos `_ignition/health-check` dan (bila `APP_KEY` bocor) jalur RCE lewat deserialisasi.

Catatan: `.env` **sudah** masuk `.gitignore:3` (bagus) dan `.env` tidak akan ter-commit. Risikonya murni pada **paket deployment / `install.sh`** yang membawa `.env` mentah ke server.

**Rekomendasi:** Sebelum deploy, set `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`. Tambahkan *guard* di `AppServiceProvider::boot()` agar aplikasi menolak start bila `APP_DEBUG=true` dan `APP_ENV=production` secara bersamaan. Verifikasi juga bahwa `install.sh` menulis `APP_DEBUG=false` ke `.env` yang di-generate.

---

### 🟠 MEDIUM-2 — `APP_KEY` nyata tersimpan di `.env` yang berada di dalam direktori proyek

**File:** `.env:3` (`APP_KEY=base64:...`)

**Analisis:** `APP_KEY` sudah terisi (bagus — bukan placeholder). Tapi nilainya adalah kunci enkripsi session/cookie/data ternormalisasi aplikasi. Kunci ini berada di file yang bisa terbaca siapa pun yang mendapat akses filesystem/backup. Bila `APP_KEY` bocor, penyerang bisa memalsukan cookie terenkripsi dan — dengan `APP_DEBUG` menyala (MEDIUM-1) — memicu gadget deserialisasi Laravel.

Praktik: kunci **tidak boleh** ikut dalam artefak backup/repo, tidak dicetak di log, dan **harus di-rotate** bila pernah bocor. Saya **tidak** menyalin nilainya ke laporan ini.

**Rekomendasi:** Generate `APP_KEY` baru per-environment (jangan pakai kunci development di produksi). Simpan di secret manager / environment variable server, bukan file `.env` yang di-commit ke paket rilis. Rotasi kunci bila `.env` pernah dibagikan lewat chat/email/backup publik. Bila kunci dirotasi setelah ada data terenkripsi, siapkan migrasi re-enkripsi.

---

### 🟠 MEDIUM-3 — Kebocoran informasi lewat pesan exception di `ProductController::destroy` & `StudentController::destroy`

**File:** `app/Http/Controllers/ProductController.php` (blok `catch` `QueryException`), `app/Http/Controllers/StudentController.php:104` (`return ... 'Terjadi kesalahan sistem: ' . $e->getMessage()`)

```php
// StudentController.php:104
return redirect()->route('students.index')->with('error', 'Terjadi kesalahan sistem: ' . $e->getMessage());
```

**Analisis:** Menampilkan `$e->getMessage()` ke flash session berarti **pesan database mentah** (nama tabel, nama kolom, kadang nilai yang gagal) dapat dilihat admin — dan bila flash session direfleksikan ke halaman, masuk ke HTML. Ini kelas information disclosure yang sama dengan CRITICAL yang sudah diperbaiki pada `StudentController::import` (lihat `:284-286`, yang sudah benar: pesan generik + `Log::error`).

Ironisnya, blok yang sudah diperbaiki (import) dan blok yang belum (`destroy`) hidup berdampingan di file yang sama.

**Rekomendasi:** Samakan pola: `Log::error(...)` detail, return pesan generik ke user. Terapkan pada `StudentController::destroy:104` dan blok `catch` generik di `ProductController::destroy`.

---

### 🟠 MEDIUM-4 — Kebocoran informasi pada respons installer

**File:** `app/Http/Controllers/InstallController.php:92-97`

```php
'message' => 'Gagal! Pastikan Database sudah dibuat di server: ' . $e->getMessage()
```

**Analisis:** Sama seperti MEDIUM-3, tapi konteksnya lebih buruk: ini terjadi **sebelum autentikasi apa pun** ada (fase instalasi), dan pesan ini mengembalikan error koneksi PDO ("Access denied for user 'x'@'host'", "Unknown database 'y'") yang membocorkan topologi database ke penyerang anonim.

**Rekomendasi:** Kembalikan pesan generik ("Gagal koneksi database. Periksa host/user/password."), catat detail ke `Log::error`. Gabungkan perbaikannya dengan HIGH-1.

---

### 🟠 MEDIUM-5 — `SESSION_SECURE_COOKIE` tidak di-set dan `SESSION_ENCRYPT=false`

**File:** `.env:30` (`SESSION_DRIVER=database`), `.env:32` (`SESSION_ENCRYPT=false`), `config/session.php:172` (`'secure' => env('SESSION_SECURE_COOKIE')`), `:50` (`'encrypt' => env('SESSION_ENCRYPT', false)`)

**Analisis:** Cookie session belum dipaksa `Secure` (karena `SESSION_SECURE_COOKIE` tidak didefinisikan → `null` → Laravel mengikuti deteksi HTTPS). `SESSION_ENCRYPT=false` juga berarti isi session tak dienkripsi di sisi penyimpanan. Kombinasinya: pada lingkungan yang di-serve lewat proxy/HTTP internal tanpa `X-Forwarded-Proto` yang benar, cookie session bisa terkirim melalui koneksi plaintext dan dicuri lewat jaringan.

`http_only` (default `true`, `config/session.php:185`) dan `same_site=lax` (`:202`) sudah benar, dan `SESSION_DRIVER=database` lebih baik daripada `file` untuk multi-node.

**Rekomendasi:** Di produksi set `SESSION_SECURE_COOKIE=true` (wajib HTTPS), pertimbangkan `SESSION_ENCRYPT=true`, dan pastikan `TrustProxies` dikonfigurasi agar `$request->isSecure()` akurat bila ada reverse proxy/load balancer.

---

### 🟠 MEDIUM-6 — IDOR pada `checkStatus` topup via enumerasi `order_id`

**File:** `app/Http/Controllers/Api/TopupApiController.php:190-210`, `routes/api.php` (rute `/topup/status/{order_id}`)

**Analisis:** Endpoint memakai `Topup::where('order_id', $order_id)->first()` dan **tidak** memverifikasi bahwa topup tersebut milik siswa/orang tua yang sedang login. Rute sudah dilindungi `auth:sanctum` + `throttle:20,1` (perbaikan sebelumnya), sehingga bukan lagi akses anonim. Tapi masih ada celah **horizontal privilege escalation**: setiap user terautentikasi (mis. satu akun ortu) dapat membaca `amount`, `payment_status`, dan timestamp topup milik siswa lain, karena tidak ada pemeriksaan kepemilikan.

`order_id` dibentuk sebagai `'TOPUP-' . $student->id . '-' . time()` (baris 38) — **prediktabel** (ID siswa + Unix timestamp). Dengan throttle 20 req/menit, ruang pencarian $student_id × detik masih dapat ditembus untuk ID siswa kecil dan waktu yang diketahui.

**Rekomendasi:** Tambahkan otorisasi kepemilikan:

```php
$topup = Topup::where('order_id', $order_id)->firstOrFail();
$studentIds = $request->user()->students()->pluck('id');
abort_unless($studentIds->contains($topup->student_id) || $request->user()->isAdmin(), 404);
```

Dan/atau ganti `order_id` menjadi token acak non-prediktabel (mis. `Str::random(24)`) alih-alih `time()`.

---

### 🟡 LOW-1 — Path traversal pada CSV import (mitigasi sudah ada, perlu verifikasi)

**File:** `app/Http/Controllers/StudentController.php:164-170`

```php
'file' => 'required|file|mimes:csv,txt|max:2048'
$handle = fopen($file->getPathname(), "r");
```

**Analisis:** `fopen` dipanggil pada **file upload**, bukan pada path dari input pengguna langsung — jadi tidak ada traversal di sini. `$file->getPathname()` mengembalikan path di direktori temp PHP yang dikendalikan framework. Selain itu `mimes:csv,txt` (cek MIME konten, bukan ekstensi) membatasi tipe.

Namun `mimes:csv,txt` **tidak** menjamin isi benar-benar CSV — file dengan konten teks arbitrer lolos. Ini telah dimitigasi di tingkat per-baris (`:176-199`: panjang nama, regex `nis`/`nfc`, validasi angka saldo), dan pesan error sudah tidak membocorkan (`:284-286`). Jadi risikonya Low saja.

**Rekomendasi:** Tambahkan validasi jumlah baris/maksimum agar DoS via file raksasa tidak terjadi (`max:2048` sudah ada, tapi baris tanpa batas). Pertimbangkan `fgetcsv` dengan limitasi jumlah baris.

---

### 🟡 LOW-2 — Tidak ada batas percobaan login selain `throttle` bawaan

**File:** `app/Http/Requests/Auth/LoginRequest.php`; `routes/auth.php`

**Analisis:** `LoginRequest` sudah memiliki rate limiter (`ensureIsNotRateLimited`) — saya melihat custom message bahasa Indonesia-nya. Perlu diverifikasi bahwa kuncinya adalah `email + IP` (bukan IP saja), supaya penyerang dengan banyak IP tidak bisa mem-bypass, dan sebaliknya satu IP kantin (NAT sekolah) tidak saling memblokir. Tidak ada lockout per-akun, sehingga *password spraying* lambat tetap mungkin.

**Rekomendasi:** Pastikan throttle login `5/1 menit` per `email|IP`, dan pertimbangkan lockout sementara per-akun setelah N kegagalan. Aktifkan reCAPTCHA di form login (infrastruktur `config/kantin.recaptcha` sudah ada dan dipakai di LoginRequest:38-52).

---

### 🟡 LOW-3 — `WalletLog`/`Transaction` mass-assignment terbuka (turunan HIGH-2)

**File:** `app/Models/WalletLog.php:13`, `app/Models/Transaction.php:16`, `app/Models/TransactionItem.php:15`

**Analisis:** Sama seperti HIGH-2. Saat ini semua penulisan `WalletLog::create()` dan `Transaction::create()` di `TransactionService.php:71-97` memakai array eksplisit dengan nilai yang **dihitung server**, jadi tidak ada eksploitasi. Tapi `TransactionItem::create()` di baris 81-86 **tidak menyertakan `capital_at_transaction`**, sedangkan `ReportController.php:45` membaca `$item->capital_at_transaction` untuk menghitung modal. Lihat LOW-4.

**Rekomendasi:** Tutup dengan `$fillable` eksplisit.

---

### 🟡 LOW-4 — **BUG LOGIKA**: `capital_at_transaction` tidak pernah diisi saat transaksi dibuat

**File:** `app/Services/TransactionService.php:81-86` vs `app/Http/Controllers/ReportController.php:45`

```php
// TransactionService.php:81  — saat transaksi dibuat
TransactionItem::create([
    'transaction_id'        => $transaction->id,
    'product_id'            => $data['product']->id,
    'qty'                     => $data['qty'],
    'price_at_transaction'  => $data['price'],
    // ❌ capital_at_transaction TIDAK ADA
]);
```

```php
// ReportController.php:44-46  — saat laporan laba dihitung
$omset = $item->qty * $item->price_at_transaction;
$modal = $item->qty * $item->capital_at_transaction;   // ← selalu 0 / null
$laba  = $omset - $modal;
```

**Analisis:** Ini bug fungsional nyata, bukan sekadar higiene. Migrasi `2026_03_06_015912_add_capital_price_to_transaction_items_table.php` menambahkan kolom `capital_at_transaction`, dan `ReportController` (juga `printSchoolProfit`) bergantung padanya untuk menghitung **Total Modal** dan **Laba Kantin**. Karena `TransactionService` tidak pernah mengisi kolom itu saat menjual, semua baris akan bernilai default (0/null). Akibatnya:

- `totalModal` = **0**
- `labaKantin` = **= totalOmset** (laba dilaporkan sama dengan omzet → **overstate laba 100%**)
- `supplierData` (tagihan barang titipan) ikut salah, karena bergantung pada modal.
- `is_settled` di `SupplierController::settle` menandai item LUNAS padahal nilai setoran yang dihitung dari data ini salah.

Untuk aplikasi keuangan kantin, ini merusak integritas laporan dan berpotensi menyebabkan pembayaran ke supplier tidak sesuai. Menurut saya ini temuan **fungsional paling penting** di seluruh audit — lebih penting dari semua hardening di atas dalam hal dampak ke user nyata (Pak Abdul). Saya tetap menaruh severity Low **hanya** karena ini tidak dapat dieksploitasi penyerang; sebagai bug bisnis ia sejajar Medium/High.

**Rekomendasi:** Simpan modal saat transaksi dibuat:

```php
TransactionItem::create([
    'transaction_id'         => $transaction->id,
    'product_id'             => $data['product']->id,
    'qty'                    => $data['qty'],
    'price_at_transaction'   => $data['price'],
    'capital_at_transaction' => $data['product']->price_capital,  // ← tambahkan
]);
```

Tambahkan juga test/laporan yang memverifikasi `labaKantin < totalOmset` untuk setidaknya satu produk dengan `price_capital > 0`. Data historis yang sudah ada perlu backfill (modal produk mungkin sudah berubah — putuskan kebijakan: pakai modal saat ini atau tandai sebagai tidak akurat).

---

### 🟡 LOW-5 — Potensi N+1 / performa pada `ReportController::profit` dan `DashboardController`

**File:** `app/Http/Controllers/ReportController.php:19-24`, `DashboardController` (baris dengan `DB::raw('SUM(qty)')`, `DATE(created_at)`, `MONTH(created_at)`)

**Analisis:** Bukan isu keamanan, tapi `ReportController::profit` memuat **seluruh** `TransactionItem` dalam rentang tanggal ke memori (`->get()`) lalu mengiterasi di PHP (`:42`). Untuk kantin dengan ribuan transaksi/bulan, ini bisa jadi masalah memori/timeout. Query agregat `DB::raw` di Dashboard bersifat **statis** (tidak ada input pengguna disuntikkan) sehingga aman secara injeksi.

**Rekomendasi:** Pindahkan agregasi ke SQL (`selectRaw('SUM(qty * price_at_transaction) as omset')`) dengan `groupBy`, atau gunakan `chunk()`.

---

## Hal-hal yang SUDAH BENAR (jangan diubah)

Supaya jelas mana yang sudah tuntas dari remediasi sebelumnya:

1. **Anti-manipulasi harga di POS** — `PosController::store` mengabaikan `total_amount` dari klien; semua harga dihitung ulang server-side dari `Product::price_sell` (`TransactionService:39`). Ada row-lock `lockForUpdate()` saat final (`:29`). Ini kelas CRITICAL yang **sudah tertutup dengan benar**.
2. **Verifikasi webhook Midtrans** — `TopupApiController::callback` memakai `hash_equals` (constant-time, `:42-43`), **fail-closed** bila `server_key` kosong (`:29-31`), memverifikasi `gross_amount` terhadap DB (`:56-61`), dan cross-check ulang ke Midtrans API (`:68-73`). Sangat solid.
3. **Tidak ada SQL injection** — seluruh aplikasi memakai query builder parameterized. `DB::raw` hanya dipakai dengan string literal statis.
4. **Middleware `CheckInstallation`** — fail-closed dengan dua lapis (config + file lock fisik) di `:36-44`.
5. **CSRF** — semua rute POST/PUT/DELETE berada dalam grup `web` (CSRF aktif), dan tidak ada rute `api.php` yang mengubah saldo tanpa verifikasi signature.
6. **Password hashing** — `User` memakai cast `hashed` + `Hash::make` eksplisit di `UserController`; `BCRYPT_ROUNDS` terkonfigurasi.
7. **Pencegahan self-delete** — `UserController::destroy` memblokir admin menghapus akunnya sendiri.
8. **CSV import diperkeras** — validasi per-baris + `DB::transaction` atomic + pesan error tidak bocor.
9. **`.gitignore`** sudah mengecualikan `.env`, `vendor`, `node_modules`, `*.log`, `auth.json`.
10. **Dependensi terkini** — saya memeriksa `composer.lock`: `laravel/framework v12.70.0`, `laravel/sanctum v4.3.3`, `symfony/* v7.4.21`, `guzzlehttp/guzzle 7.15.5`, `maatwebsite/excel 3.1.70`, `phpoffice/phpspreadsheet 1.30.7`, `league/commonmark 2.10.3`, `nesbot/carbon 3.14.2`. **Tidak ada paket dengan kerentanan publik yang belum ditambal (CVE) pada versi-versi ini.** Perhatikan bahwa `phpoffice/phpspreadsheet` ada di jalur 1.x (upstream sudah 2.x/3.x+) — bukan kerentanan aktif, tapi pantau advisory, dan `maatwebsite/excel 3.1.70` akan menariknya ke atas bila dinaikkan.

---

## Rekomendasi Prioritas (urutan kerja)

**Sebelum deploy:**
1. `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning` (MEDIUM-1) — *wajib, non-negosiasi*.
2. Ganti `IsAdmin` menjadi fail-closed (HIGH-3) — *perubahan 2 baris, dampak besar*.
3. Verifikasi ulang gerbang installer + hardening `setEnvValue` (HIGH-1, MEDIUM-4).
4. Perbaiki `capital_at_transaction` (LOW-4) — **sebelum** ada data transaksi nyata, karena backfill akan lebih mahal nanti.
5. `SESSION_SECURE_COOKIE=true` di produksi (MEDIUM-5).

**Segera setelah itu:**
6. Ganti `$guarded = ['id']` → `$fillable` eksplisit di semua model (HIGH-2) — kerjakan sebagai satu PR.
7. Bersihkan pesan exception yang bocor (MEDIUM-3) dan tambahkan otorisasi kepemilikan pada `checkStatus` (MEDIUM-6).
8. Rotasi `APP_KEY` untuk produksi (MEDIUM-2).

**Backlog:**
9. Rate-limit/lockout login per akun (LOW-2).
10. Batasi jumlah baris CSV import (LOW-1).
11. Optimasi agregasi laporan (LOW-5).

---

## Catatan Metodologi & Batasan

- Audit statis berbasis pembacaan kode pada `/root/sistem_kantin`. Tidak ada pengujian dinamis (DAST) atau exploitasi yang dijalankan.
- File `.env` dibaca dalam mode **key-only / value-masked**; tidak ada nilai kredensial (`APP_KEY`, `DB_PASSWORD`, `MIDTRANS_SERVER_KEY`) yang disalin ke laporan ini.
- `vendor/` diperiksa hanya melalui `composer.lock` terhadap versi upstream yang diketahui aman. Untuk jaminan penuh, jalankan `composer audit` di lingkungan yang punya akses packagist.
- Tidak ada file yang dimodifikasi. Laporan ini disimpan sebagai artefak audit.
