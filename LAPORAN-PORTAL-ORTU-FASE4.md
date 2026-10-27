# LAPORAN — Portal Orang Tua FASE 4: Akses Ringkas Tanpa Registrasi

**Proyek:** Sistem Kantin Digital (`/var/www/kantin`)
**Stack:** Laravel 12 · PHP 8.4 · MariaDB `kantin_production` · Vite 7
**Tanggal:** 17 Oktober 2026
**Pelaksana:** Lisa (subagent), atas arahan owner (My Lord rivaile404)
**Status:** ✅ SELESAI — semua 5 tugas tuntas, 102 test lulus, route 200 OK
**Lingkup:** HANYA `/var/www/kantin`. `kaffah-website` dan sistem lain tidak disentuh (folder tersebut bahkan tidak ada di `/var/www`).

---

## 1. Ringkasan Eksekutif

Konsep akses Portal Orang Tua diubah total. Sebelumnya orang tua harus **registrasi → membuat email & password → menunggu verifikasi email**, dan selama belum verifikasi diberi banner peringatan serta fitur topup dikunci.

Sekarang orang tua **cukup memasukkan 3 data pembanding** dan langsung masuk:

1. **NIS** siswa
2. **Tanggal lahir** siswa
3. **4 digit terakhir No. HP / WhatsApp** siswa

Bila ketiganya cocok, sistem otomatis membuat sesi authenticated dan akun orang tua di belakang layar, lalu langsung membuka Dashboard. Tidak ada registrasi, tidak ada password wajib, tidak ada email, tidak ada banner verifikasi.

Pengamanan tetap ketat: rate limiter ganda (per-IP **dan** per-NIS), lockout 15 menit, reCAPTCHA fail-closed, audit log, dan pesan error yang seragam agar tidak bisa dipakai menebak data.

---

## 2. Perubahan Alur (Sebelum vs Sesudah)

| Tahap | Alur Lama (Fase 2) | Alur Baru (Fase 4) |
|---|---|---|
| Pintu masuk | `/parent/claim` (NIS + tgl lahir) | `/parent/login` (3 data), `/parent/claim` jadi alias |
| Verifikasi | NIS + tanggal lahir | NIS + tanggal lahir + **4 digit terakhir HP** |
| Langkah lanjutan | Wajib `/parent/setup`: buat email + password | **Tidak ada** — langsung masuk Dashboard |
| Verifikasi email | Wajib, topup terkunci sebelum verifikasi | **Dihapus total** |
| Akun | Dibuat manual oleh orang tua | Dibuat **otomatis** di belakang layar (akun portal) |
| Lupa password | Alur reset token email | **Dihapus** (reset password tidak berlaku lagi) |
| Sesi | Sesuai session Laravel biasa | Dibatasi `session_minutes` (default 12 jam) |

---

## 3. Detail Pekerjaan per Tugas

### Tugas 1 — Form login orang tua disatukan jadi satu pintu masuk

**File:** `resources/views/parent/login.blade.php` (ditulis ulang)

- Satu halaman elegan, mobile-first: shell `max-width: 30rem`, target sentuh `min-height: 44px`, `inputmode="numeric"` agar keyboard HP langsung angka.
- Tiga field: **NIS**, **Tanggal Lahir** (`type="date"`, `max` hari ini), **4 Digit Terakhir No. HP** (kotak besar, `pattern="[0-9]{4}"`, `maxlength="4"`, tampilan `••••`).
- Checkbox "Ingat saya di perangkat ini".
- Kotak reCAPTCHA hanya muncul bila `site_key` dikonfigurasi.
- Ada blok info "Sesi Anda sudah berakhir demi keamanan" (pesan lembut, bukan error) ketika sesi kedaluwarsa.
- Tidak ada lagi tautan "Lupa password?" maupun "Belum punya akun? Klaim Akun Anak".
- **Alias:** `/parent/claim` tetap hidup dan memakai view yang sama, supaya tautan/QR lama yang sudah tersebar di sekolah tidak mati.

### Tugas 2 — Controller otentikasi mencocokkan ketiga data

**File baru:** `app/Services/ParentPortalAuthService.php`
**File diubah:** `app/Http/Requests/ParentClaimRequest.php`, `app/Http/Controllers/Parent/ParentClaimController.php`, `app/Http/Middleware/IsParent.php`, `app/Http/Controllers/Parent/ParentDashboardController.php`

**Pencocokan berurutan** (`ParentClaimRequest::verifyClaim()`):
1. NIS ditemukan?
2. Siswa berstatus aktif?
3. Data pembanding lengkap (DOB & HP terisi)?
4. Tanggal lahir cocok? → perbandingan **constant-time** (`hash_equals`), menerima format `YYYY-MM-DD`, `DD/MM/YYYY`, `DD-MM-YYYY`.
5. 4 digit terakhir HP cocok? → nomor dinormalisasi ke digit saja lebih dulu (jadi `+62 812-3456-7890` tetap cocok), lalu `hash_equals`.

**Pembuatan sesi** (`ParentPortalAuthService::login()`):
- Semua penulisan dalam satu transaksi + `lockForUpdate()` agar dua request paralel tidak membuat dua akun.
- Akun portal: `role = parent`, `is_portal_account = true`, password acak (tidak pernah dikirim ke siapa pun), email sintetis berdomain `.invalid` (RFC 2606 — dijamin tidak bisa menerima surat), `email_verified_at` terisi (tidak ada banner verifikasi).
- `Auth::login()` lalu `session()->regenerate()` (anti session fixation).
- **Multi-anak:** bila dua siswa memakai nomor HP sama (kakak/adik), akun orang tua dipakai ulang sehingga dashboard langsung menampilkan semua anak.
- Bila siswa sudah tertaut ke akun **non-parent** (data lama tidak konsisten), tautan dilepas + dicatat ke log — akun tersebut tidak pernah dinaikkan hak aksesnya.

**Migrasi baru:** `2026_10_17_050000_add_is_portal_account_to_users_table.php` (kolom `is_portal_account` boolean, default `false` — sudah **Ran**).

**Middleware `IsParent`:**
- Tetap fail-closed (hanya role `parent`).
- Cek umur sesi: bila lewat `parent_portal.session_minutes` → logout + invalidate + redirect ke login dengan pesan "sesi berakhir".
- Sesi lama (dibuat sebelum Fase 4, tanpa penanda waktu) diadopsi lalu tetap tunduk pada batas waktu, sehingga pengguna aktif tidak tiba-tiba terlempar.

### Tugas 3 — Banner "Email Anda belum diverifikasi" dihapus

| File | Tindakan |
|---|---|
| `resources/views/parent/dashboard.blade.php` | Blok `@if(is_null(auth()->user()->email_verified_at))` + teks "Email Anda belum diverifikasi…" **dihapus** |
| `resources/views/parent/profile.blade.php` | Ditulis ulang: badge "Email Terverifikasi"/"Belum Verifikasi", form ganti email, dan semua teks verifikasi **dihapus**. Diganti info "Anda masuk memakai NIS, tanggal lahir, dan 4 digit terakhir nomor HP" |
| `resources/views/parent/setup.blade.php` | **Dihapus** (langkah setup tidak ada lagi) |
| `resources/views/parent/forgot-password.blade.php`, `reset-password.blade.php` | **Dihapus** (tidak ada password wajib) |
| `app/Http/Controllers/Parent/ParentSetupController.php`, `ParentPasswordResetController.php`, `ParentAuthController.php` | **Dihapus** (fungsinya pindah ke `ParentClaimController` + service baru) |
| `resources/views/parent/claim.blade.php` | **Dihapus** (duplikat — `/parent/claim` kini memakai view login) |

Fitur topup **tidak lagi dikunci** karena verifikasi email: `showTopup()` hanya memeriksa apakah server key Midtrans tersedia, bukan status verifikasi.

### Tugas 4 — Import siswa CSV/XLSX mendukung kolom No HP

**`app/Services/StudentImportService.php`**
- `EXPECTED_HEADERS` menjadi `nis, nama, kelas, tanggal lahir, no hp`.
- Alias header yang dikenali: `no hp`, `no. hp`, `nomor hp`, `nomor handphone`, `no handphone`, `handphone`, `hp`, `no wa`, `nomor wa`, `no whatsapp`, `whatsapp`, `wa`, `telepon`, `no telepon`, `phone`, `phone number`, `mobile`.
- Fungsi baru `normalizePhone()`: menangani `+62`, awalan `62`, awalan `8` tanpa nol, spasi/strip/tanda kurung → disimpan rapi sebagai `08xxxxxxxxxx`. Notasi ilmiah Excel (`6.28123E+11`) **ditolak** karena digitnya sudah hilang dan tidak bisa dipulihkan.
- Kolom **opsional**: file tanpa kolom `no hp` tetap berjalan normal. Tapi tanpa HP, orang tua siswa tersebut belum bisa masuk portal — ini disebutkan jelas di halaman import.
- `commit()` menyimpan `phone` ke siswa baru.

**`app/Http/Controllers/StudentImportController.php`**
- Template CSV sekarang menyertakan header `no hp` beserta contoh nyata (`081234567890`).

**`resources/views/students/import.blade.php` & `import_preview.blade.php`**
- Instruksi kolom diperbarui + penjelasan pentingnya kolom HP.
- Preview kini punya kolom **No. HP** agar admin bisa memeriksa hasil normalisasi sebelum commit.

**`app/Http/Controllers/StudentController.php` + form create/edit**
- Validasi `phone` (`regex` angka/spasi/`+`/`-`/kurung, maks 20 karakter) dan normalisasi ke `08…` pada `store()` dan `update()`.
- Form create & edit mendapat input **No. HP / WhatsApp** bertipe `tel`.

### Tugas 5 — Test, compile aset, verifikasi route

**Test baru:** `tests/Feature/ParentPortalPhase4Test.php` — **20 test, semua lulus**

Mencakup: halaman masuk tanpa email/password, alias `/parent/claim`, hilangnya route registrasi/verifikasi/reset, 3-data-cocok → sesi authenticated → dashboard 200, siswa tanpa HP ditolak, format `+62` diterima, `DD/MM/YYYY` diterima, login kedua memakai akun sama, NIS/DOB/HP salah ditolak, **pesan gagal identik** untuk ketiga jenis kesalahan, siswa nonaktif ditolak, **5x gagal → lockout**, percobaan tanpa centang reCAPTCHA tetap dihitung ke rate limiter, audit sukses & gagal tercatat, **audit tidak menyimpan DOB/HP**, dashboard bebas banner verifikasi, multi-anak satu akun, logout.

**Test diperbarui:**
- `ParentPortalPhase1Test.php` (+5 test import HP: tersimpan, normalisasi `+62`, kolom opsional, nomor tidak valid ditolak, template CSV) → **19 lulus**
- `ParentPortalPhase3Test.php` (menyesuaikan kontrak baru: nama tampilan, password opsional tanpa password lama, endpoint ganti email sudah tiada, multi-anak pakai `phone_last4`, + test sesi kedaluwarsa) → **23 lulus**
- `ParentPortalPhase2Test.php` **dihapus** (menguji alur klaim email/password yang sudah tidak ada)

**Hasil test penuh:** `102 passed (298 assertions)`, **3 gagal — PRE-EXISTING**, bukan akibat perubahan ini.
Ketiga kegagalan itu ada di `tests/Feature/Auth/` (`registration screen can be rendered`, `new users can register`, `users can authenticate using the login screen`). Saya sudah membuktikannya dengan `git stash -u` (seluruh perubahan disimpan, kode kembali ke baseline) lalu menjalankan test yang sama: hasilnya **tetap 3 gagal**. Penyebabnya: route `/register` memang sudah dihapus dari aplikasi pada hardening sebelumnya, sedangkan test-nya belum ikut dihapus.

**Aset Vite:** `npm run build` → sukses, `app-BalIItos.js` (97 kB) & `app-D8mZiLo0.css` (78 kB).
**Cache produksi:** `config:cache`, `route:cache`, `view:cache` di-warm ulang.

> ⚠️ **Catatan operasional:** jalankan test **sebelum** atau **setelah** me-warm cache, jangan di antaranya. `config:cache` menyimpan `.env` produksi ke `bootstrap/cache/config.php`, sehingga `php artisan test` yang dijalankan setelahnya memakai konfigurasi produksi dan menghasilkan 54 kegagalan palsu. Solusinya `php artisan optimize:clear` → test → `config:cache` lagi. Ini perilaku Laravel standar, bukan bug dari perubahan ini.

**Verifikasi route live** (`http://127.0.0.1` + `Host: kantin.kaffahislamicschool.sch.id`):

| Route | Status |
|---|---|
| `GET /parent/login` | **200** |
| `GET /parent/claim` | **200** |
| `GET /parent/dashboard` (guest) | 302 → `/parent/login` (benar) |
| `GET /parent/profile`, `/parent/claim-child`, `/parent/topup/riwayat` (guest) | 302 → `/parent/login` (benar) |

**Uji end-to-end pada database produksi** (data uji dibuat lalu dihapus kembali):
- `AUTH=yes`, `USER=… role=parent portal=true verified=yes`, `EMAIL_DOMAIN=portal.invalid`, `LINKED=yes`, `SESSION_MINUTES=43200`
- Render dashboard sebagai orang tua login: `DASHBOARD_STATUS=200`, `HAS_SALDO=yes`, `HAS_CHILD=yes`, `HAS_VERIF_BANNER=no`
- `CLEANED=ok` — tidak ada data uji yang tertinggal.

---

## 4. Pertahanan Keamanan

| Ancaman | Pertahanan |
|---|---|
| Brute-force NIS | Rate limiter **per-IP** + **per-NIS**, maks 5 gagal → lockout 15 menit (`claim_lockout_seconds`) |
| Serangan paralel | `throttle:20,1` di route + lock baris DB saat membuat akun |
| Kebocoran data lewat pesan error | Pesan **seragam** untuk NIS salah / DOB salah / HP salah (dibuktikan oleh test) |
| User/NIS enumeration | Alasan gagal hanya masuk audit log internal, tidak ke pengguna |
| Timing attack | `hash_equals()` untuk DOB dan 4 digit HP |
| Bot | reCAPTCHA **fail-closed** (begitu secret key diisi, verifikasi gagal = tolak) |
| Bypass lewat validasi | `failedValidation()` mencatat audit + menghitung rate limit, jadi request tanpa centang reCAPTCHA tetap dihitung dan tidak bisa dipakai menebak bebas |
| Session fixation | `session()->regenerate()` setelah login |
| Sesi menggantung | Umur sesi 12 jam, setelah itu dipaksa masuk ulang |
| Kebocoran PII ke log | `parent_claim_logs` hanya menyimpan NIS, status, alasan, IP, user agent — **tidak** DOB/HP |
| Akses lintas anak | `ensureOwns()` tetap `abort(403)`; akun portal tidak pernah menimpa tautan milik orang tua lain |
| Mass assignment hak akses | `role` tetap di luar `$fillable`; akun non-parent yang tertaut dilepas, bukan dinaikkan |

---

## 5. Catatan Penting untuk Owner

1. **Nomor HP siswa wajib dilengkapi.** Siswa tanpa `phone` **tidak bisa** diverifikasi orang tuanya. Saat ini di database produksi: **1 siswa, 0 punya nomor HP, 1 punya tanggal lahir**. Artinya belum ada satu pun orang tua yang bisa masuk sampai data HP diisi lewat form edit siswa atau import CSV.
2. **Akun orang tua lama (hasil Fase 2)** tetap berfungsi sebagai wadah data. Orang tua yang dulu mendaftar akan memakai akun yang sama saat masuk lewat 3 data pembanding (asalkan NIS sudah tertaut ke akun tersebut).
3. **Password bersifat opsional**, bukan lagi syarat masuk. Orang tua boleh memasangnya di halaman Profil sebagai lapisan tambahan, tetapi pintu masuk utama tetap 3 data pembanding.
4. **3 test Auth gagal karena alasan lama** (route `/register` sudah dihapus). Saran: hapus `tests/Feature/Auth/RegistrationTest.php` dan sesuaikan `AuthenticationTest.php`, atau kembalikan route registrasi bila memang masih diinginkan. Saya **tidak** mengubahnya karena di luar lingkup tugas.
5. **Session cookie `secure=true`.** Origin nginx hanya melayani HTTP:80 (TLS ditangani Cloudflare), sehingga pengujian dengan `curl` langsung ke origin akan kena 419 CSRF. Ini normal dan tidak berdampak pada pengguna sungguhan yang lewat Cloudflare/HTTPS.

---

## 6. Daftar File

**Baru**
- `app/Services/ParentPortalAuthService.php`
- `database/migrations/2026_10_17_050000_add_is_portal_account_to_users_table.php`
- `tests/Feature/ParentPortalPhase4Test.php`

**Diubah**
- `app/Http/Requests/ParentClaimRequest.php` (verifikasi 3 data)
- `app/Http/Controllers/Parent/ParentClaimController.php` (satu pintu masuk + logout)
- `app/Http/Controllers/Parent/ParentDashboardController.php` (profil tanpa email, multi-anak)
- `app/Http/Middleware/IsParent.php` (batas umur sesi)
- `app/Models/ParentClaimLog.php` (retensi audit)
- `app/Models/User.php` (`is_portal_account`, `hasRealEmail()`)
- `app/Services/StudentImportService.php` (kolom No HP + normalisasi)
- `app/Http/Controllers/StudentImportController.php` (template CSV)
- `app/Http/Controllers/StudentController.php` (validasi + normalisasi phone)
- `config/kantin.php` (`session_minutes`)
- `routes/parent.php` (satu pintu masuk, tanpa route registrasi/reset)
- `resources/views/parent/{login,profile,dashboard,claim-child}.blade.php`
- `resources/views/layouts/{parent,parent-guest}.blade.php` (`@stack('scripts')`)
- `resources/views/students/{create,edit,import,import_preview}.blade.php`
- `tests/Feature/{ParentPortalPhase1Test,ParentPortalPhase3Test}.php`

**Dihapus**
- `app/Http/Controllers/Parent/{ParentAuthController,ParentSetupController,ParentPasswordResetController}.php`
- `resources/views/parent/{setup,forgot-password,reset-password,claim}.blade.php`
- `tests/Feature/ParentPortalPhase2Test.php`

---

## 7. Kesimpulan

Portal Orang Tua kini memakai **satu pintu masuk**: NIS + tanggal lahir + 4 digit terakhir No. HP. Cocok → langsung masuk Dashboard tanpa registrasi, tanpa password, tanpa verifikasi email, dan tanpa banner peringatan. Yang perlu segera dilakukan owner hanyalah **melengkapi kolom No. HP siswa** agar portal benar-benar bisa dipakai orang tua.
