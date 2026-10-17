# LAPORAN — TOPUP MANUAL (Transfer Bank + Bukti WhatsApp + Persetujuan Admin)

Tanggal: 17 Oktober 2026
Aplikasi: `/var/www/kantin` (Laravel 12 + Blade + Alpine + Tailwind)
Status tes: **119 passed / 0 failed** (382 assertions)

---

## 1. Ringkasan yang dikerjakan

| # | Kebutuhan | Status | Lokasi |
|---|-----------|--------|--------|
| 1 | Submit topup manual → record `pending`, saldo BELUM bertambah | ✅ | `ParentDashboardController@submitTopup` |
| 2 | Halaman konfirmasi: Order ID, Nama, NIS, Nominal, Rekening, tombol WA | ✅ | `resources/views/parent/topup-confirm.blade.php` (`parent.topup.confirm`) |
| 3 | Tombol WA hijau → `https://wa.me/{ADMIN_WA}?text={ENCODED}` dgn pesan berformat | ✅ | `App\Support\ManualTopup`, `Topup::whatsappMessage()/whatsappUrl()` |
| 4 | Config `ADMIN_WHATSAPP`, `BANK_NAME`, `BANK_ACCOUNT_NUMBER`, `BANK_ACCOUNT_NAME` | ✅ | `config/kantin.php` + `.env` |
| 5 | Panel Admin `/topups`: tombol **Setujui** (hijau) & **Tolak** (merah) utk pending | ✅ | `resources/views/topups/index.blade.php` |
| 6 | Approve: transaction + `lockForUpdate` (Topup & Student) + guard idempotent + saldo + `balance_logs` + log aktivitas | ✅ | `App\Services\ManualTopupService@approve` |
| 7 | Reject: status `failed`, saldo TIDAK berubah, log aktivitas | ✅ | `App\Services\ManualTopupService@reject` |
| 8 | Riwayat topup ortu: tombol "Konfirmasi via WhatsApp" utk pending + badge warna | ✅ | `resources/views/parent/topup-history.blade.php` |

---

## 2. Alur Bisnis (hasil akhir)

```
Ortu /parent/anak/{id}/topup
   └─ submit (method=pending_manual, amount)
         ├─ Topup::create(status='pending')   ← saldo TIDAK disentuh
         └─ redirect → /parent/topup/{topup}/konfirmasi
                • Rincian: Order ID, Nama Siswa, NIS, Nominal, Status "Menunggu"
                • Rekening sekolah (BSI / 7123456789 / a.n. Kantin Kaffah Islamic School) + tombol Salin
                • Tombol hijau "Kirim Bukti Transfer via WhatsApp" → wa.me
                • Link "Lihat Riwayat Topup"

Admin /topups (pending)
   ├─ [Setujui] POST /topups/{topup}/approve
   │     DB::transaction:
   │       Topup::lockForUpdate → guard status masih 'pending' (idempotent)
   │       Student::lockForUpdate → wallet_balance += amount
   │       Topup.status = 'success', reviewed_by, reviewed_at
   │       WalletLog (type 'topup', last_balance, new_balance, "Topup Manual disetujui Admin")
   │       Log::info('topup.activity', {event: TOPUP_APPROVED, ...})
   └─ [Tolak] POST /topups/{topup}/reject
         DB::transaction:
           Topup::lockForUpdate → guard 'pending'
           status = 'failed', reviewed_by, reviewed_at, review_note
           (saldo & WalletLog TIDAK disentuh)
           Log::info('topup.activity', {event: TOPUP_REJECTED, ...})
```

**Pesan WhatsApp otomatis** (persis sesuai instruksi):

```
Halo Admin Kantin, saya orang tua dari {Nama Siswa} (NIS: {NIS}).
Saya baru saja mengajukan Top-up Saldo Manual sebesar Rp {Nominal} (Order ID: {Order_ID}).
Berikut saya lampirkan bukti transfernya. Mohon bantuannya untuk disetujui. Terima kasih!
```
Nominal diformat `50.000` (titik ribuan), pesan di-encode penuh (`rawurlencode`, newline → `%0A`).

**Fallback/normalisasi nomor admin:** `0878-0117-7413` / `+62 878…` → otomatis jadi `6287801177413`.

---

## 3. File yang diubah / ditambah

**Baru**
- `app/Support/ManualTopup.php` — helper rekening + normalisasi nomor + URL `wa.me`.
- `app/Services/ManualTopupService.php` — approve/reject (transaction, lockForUpdate, guard, WalletLog, log aktivitas).
- `resources/views/parent/topup-confirm.blade.php` — halaman konfirmasi ortu.
- `database/migrations/2026_10_17_060000_add_review_columns_to_topups_table.php` — kolom audit `reviewed_by`, `reviewed_at`, `review_note` (nullable, idempotent `hasColumn`).
- `tests/Feature/ManualTopupTest.php` — 14 test baru (80 assertion).

**Diubah**
- `config/kantin.php` — `admin_whatsapp`, `bank.{name,account_number,account_name}` (via `config()`, bukan `env()` runtime → aman saat `config:cache`).
- `.env` — blok `# TOPUP MANUAL` dengan 4 variabel.
- `app/Models/Topup.php` — konstanta status, cast, `reviewed_*` di fillable (hanya diisi server), `isPending()`, `whatsappMessage()`, `whatsappUrl()`.
- `app/Http/Controllers/TopupController.php` — `approve()`, `reject()`, `reviewResponse()` (JSON utk AJAX, redirect + flash utk form).
- `app/Http/Controllers/Parent/ParentDashboardController.php` — redirect ke halaman konfirmasi untuk `pending_manual`, `topupConfirm()` (ownership `parent_id` + anak), `topupHistory()` mengirim data rekening.
- `routes/web.php` — `POST topups/{topup}/approve|reject` di dalam grup middleware `IsAdmin` (CSRF aktif otomatis).
- `routes/parent.php` — `GET parent/topup/{topup}/konfirmasi` (didaftarkan setelah `topup/riwayat`).
- `resources/views/topups/index.blade.php` — kolom **Aksi** + flash success/error + error `topup`, badge "Manual", colspan empty-state 4→5.
- `resources/views/parent/topup-history.blade.php` — badge: Berhasil (hijau) / Menunggu (kuning) / Ditolak (merah), tombol "Konfirmasi via WhatsApp" khusus pending + info rekening.
- `tests/Feature/ParentPortalPhase3Test.php` — ekspektasi redirect submit disesuaikan ke halaman konfirmasi.
- `phpunit.xml` — `RECAPTCHA_SECRET_KEY` & `RECAPTCHA_SITE_KEY` dipaksa kosong saat test (dulu nilai produksi di `.env` bocor ke suite → login test gagal & nyaris memanggil API Google).
- `tests/Feature/Auth/RegistrationTest.php` — disesuaikan dengan kontrak aktual: `/register` **memang ditutup permanen** → test kini mengunci 404 + tidak ada user terbuat (dulu mengharap 200).
- `public/build/*` — hasil `npm run build`.

---

## 4. Keamanan yang diterapkan

1. **Otorisasi:** approve/reject berada di grup `Route::middleware(IsAdmin::class)` → hanya role `admin` (kasir, ortu, guest ditolak).
2. **CSRF:** kedua tombol adalah `<form method="POST">` + `@csrf`; GET tidak diterima (dites).
3. **Mass assignment:** `wallet_balance` tetap tidak ada di `Student::$fillable`; saldo diubah eksplisit. `reviewed_by` hanya diisi server dari `auth()->id()`.
4. **Transaction + `lockForUpdate`:** pada record Topup dan Student → klik ganda / dua admin bersamaan tidak dapat menambah saldo dua kali.
5. **Idempotent guard:** status wajib `pending`; topup lain → `ValidationException` + flash error (bukan 500).
6. **Ownership portal:** halaman konfirmasi hanya bisa dibuka ortu pengaju (`parent_id`) sekaligus pemilik siswa; ortu lain 403.
7. **Escaping XSS:** seluruh output via `{{ }}`; link WA berasal dari data server, bukan input bebas.
8. **Audit:** `WalletLog` + `Log::info('topup.activity')` untuk setiap keputusan.

---

## 5. Tes

```
php artisan test  →  119 passed, 0 failed (382 assertions)
```
Test baru `ManualTopupTest` (14/14 hijau): submit→konfirmasi, format pesan WA & encoding, normalisasi nomor, ownership konfirmasi, riwayat (badge + tombol WA), approve (saldo 10.000→60.000 + WalletLog last/new), approve ganda (tidak dobel), approve topup failed (ditolak), reject (saldo tetap, tanpa WalletLog), reject topup success (ditolak), kasir/ortu/guest ditolak, route hanya POST, tombol tampil di `/topups`.

---

## 6. Catatan & tindak lanjut

- **Suite sebelumnya KOTOR karena cache basi + .env bocor ke test:** `bootstrap/cache/config.php` (`APP_ENV=production`, `SESSION_DRIVER=database`) dipakai saat test → 54 test gagal (419 CSRF). Setelah `config:clear`, tersisa 3 gagal: login (reCAPTCHA produksi wajib saat test) dan 2 di `RegistrationTest` (route `/register` sengaja ditutup permanen). Ketiganya sudah dibenahi: reCAPTCHA dipaksa kosong di `phpunit.xml`, dan `RegistrationTest` kini menguji kontrak barunya (404). Hasil akhir: **119 passed, 0 failed**.
- **Penting — cache:** sebelumnya `bootstrap/cache/config.php` & `routes-v7.php` berisi cache basi (`APP_ENV=production` di test sehingga puluhan test gagal). Sudah di-`config:clear`/`route:clear`/`view:clear`. Setelah deploy, jalankan:
  ```
  php artisan migrate --force
  php artisan config:cache && php artisan route:cache && php artisan view:cache
  ```
  Migrasi (`--pretend`) terkonfirmasi terdeteksi dan belum dijalankan di produksi (konfirmasi manual dihentikan karena `APP_ENV=production`).
- Vite di-build ulang (`npm run build`): `app-DUWXpRnc.css` sudah memuat `bg-[#25D366]` dkk.
- `kaffah-website` **tidak disentuh**.
