# LAPORAN DEPLOY PRODUKSI — SISTEM KANTIN

> **CATATAN RIWAYAT (2026-10-27):** laporan ini mendokumentasikan deploy awal
> 2026-10-16 saat aplikasi masih memakai domain `kantin.brody.my.id`. Domain itu
> **sudah dipensiunkan 2026-10-27** (DNS dihapus, NXDOMAIN). Domain aktif sekarang
> `https://kantin.kaffahislamicschool.sch.id`. Nama domain di bawah sudah disesuaikan;
> angka/status tetap seperti saat pengujian dilakukan.

**Domain** : https://kantin.kaffahislamicschool.sch.id
**Tanggal** : 2026-10-16
**Status** : ✅ LIVE (HTTP origin + HTTPS publik via Cloudflare)
**Stack** : Laravel 12.70.0 · PHP-FPM 8.4.26 · MariaDB 10.11.19 · Nginx 1.22.1

---

## 1. KEPUTUSAN PENTING: Aplikasi DIPINDAH ke /var/www/kantin

**Alasan:** aplikasi berada di `/root/sistem_kantin` dengan permission `/root` = 700.
PHP-FPM berjalan sebagai `www-data` dan **tidak bisa membaca `/root`**. Pilihan yang
tersedia: (a) `chmod o+rX /root` — **ditolak**, karena membuka seluruh isi `/root`
(termasuk private key/konfigurasi lain) ke semua user; (b) **pindah ke `/var/www/kantin`**
— **DIPILIH** karena paling aman & konsisten dengan standar layout web.

- `mv /root/sistem_kantin /var/www/kantin` (185 MB, atribut dipertahankan)
- Symlink `ln -s /var/www/kantin /root/sistem_kantin` dibuat agar path lama tetap valid.
- **Tidak ada perubahan permission pada `/root`** (tetap 700).

---

## 2. DATABASE MariaDB

| Item | Nilai |
|---|---|
| Database | `kantin_production` (utf8mb4 / utf8mb4_unicode_ci) |
| User | `kantin_app`@`localhost` |
| Password | **di-generate acak** (40 char alfanumerik, `openssl rand`), disimpan **langsung ke `.env`** — tidak pernah dicetak ke output |
| Privileges | `ALL PRIVILEGES ON kantin_production.*` saja (bukan global) |
| Tables | 20 tabel berhasil dibuat |

Dibuat via socket root (`mysql -uroot`), bersifat idempoten (`CREATE ... IF NOT EXISTS`
+ `ALTER USER`). File sementara password sudah di-`shred` dan dihapus.

**Verifikasi koneksi PDO sebagai `kantin_app`:** ✅ OK (`MariaDB 10.11.19`, charset utf8mb4).

---

## 3. KONFIGURASI `.env` (final)

```
APP_ENV=production            APP_DEBUG=false
APP_URL=https://kantin.kaffahislamicschool.sch.id
APP_KEY=base64:...            (di-generate ULANG untuk produksi)
DB_CONNECTION=mysql           DB_HOST=127.0.0.1
DB_PORT=3306                  DB_DATABASE=kantin_production
DB_USERNAME=kantin_app        DB_PASSWORD=<acak kuat, tidak ditampilkan>
SESSION_DRIVER=database       SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true          CACHE_STORE=database
QUEUE_CONNECTION=database     LOG_LEVEL=warning   APP_INSTALLED=true
```

> Catatan: `.env` di-backup ke `.env.bak.<timestamp>` sebelum diubah.
> `SESSION_ENCRYPT=true` dinaikkan (bonus hardening) dan `LOG_LEVEL` diturunkan dari
> `debug` → `warning` agar log produksi tidak bocor detail.

---

## 4. MIGRASI & SEEDER

**`php artisan migrate --force`** → ✅ 15 migrasi sukses, 20 tabel.

**`php artisan db:seed --force`** → ⚠️ **SENGAJA TIDAK DIJALANKAN.**

Hasil audit `database/seeders/DatabaseSeeder.php` menemukan **3 akun dengan password
default lemah** (`Hash::make('password')`):

| Email | Role | Masalah |
|---|---|---|
| `admin@sekolah.com` | admin | password = `password` |
| `kasir@sekolah.com` | cashier | password = `password` |
| `ortu@rumah.com` | parent | password = `password` |

Seeder ini murni **data demo** (siswa dummy Budi/Siti, produk dummy). Menjalankannya di
produksi akan membuat **admin dengan password publik yang diketahui siapa pun**.
Karena itu seeder di-skip total, dan admin pertama dibuat secara terkontrol (bagian 6).

> **Rekomendasi:** perbaiki `DatabaseSeeder.php` agar tidak lagi hard-code password,
> atau pisahkan menjadi `DemoSeeder` yang dilarang jalan di `APP_ENV=production`.

---

## 5. CACHE & PERMISSION

```
php artisan config:cache   → OK
php artisan route:cache    → OK
php artisan view:cache     → OK
php artisan storage:link   → OK (public/storage -> storage/app/public)
chown -R www-data:www-data storage bootstrap/cache → OK
```

`php artisan about` mengonfirmasi: **Config CACHED, Routes CACHED, Views CACHED**,
Database `mysql`, Cache/Session/Queue `database`, `public/storage LINKED`.

**Model permission yang dipakai (aman, tanpa membuka `/root`):**

| Path | Owner:Group | Mode | Keterangan |
|---|---|---|---|
| `/var/www/kantin` | root:www-data | 750 | www-data bisa masuk & baca |
| App dirs / files | root:www-data | 750 / 640 | read-only bagi www-data |
| `storage/`, `bootstrap/cache/` | www-data:www-data | 775 / 664 | write oleh app |
| `.env` | root:www-data | 640 | terbaca app, tidak world-readable |
| `ADMIN-CREDENTIALS.txt` | root:root | **600** | HANYA root |

Sudah diuji: `www-data` **bisa** baca `.env`, **tidak bisa** baca credentials,
**tidak bisa** list `/root`.

---

## 6. ADMIN PERTAMA

Dibuat langsung via Eloquent (bukan seeder) agar role & verifikasi terkontrol:

- Email : `admin@kantin.kaffahislamicschool.sch.id`
- Password : **acak kuat** (24 char alfanumerik)
- Role : `admin` · `email_verified_at` : terisi (wajib untuk middleware `verified` di `/dashboard`)
- ID : 1 · Hash password terverifikasi (`Hash::check` → ok)

**Lokasi kredensial:**
```
/var/www/kantin/ADMIN-CREDENTIALS.txt   (chmod 600, root-only)
```
Password **tidak** dikirim ke output chat. File berisi instruksi ganti password
setelah login pertama.

---

## 7. NGINX

Site baru: `/etc/nginx/sites-available/kantin` → enabled sebagai `sites-enabled/kantin`.

- `listen 80`, `server_name kantin.kaffahislamicschool.sch.id` (SSL menyusul)
- `root /var/www/kantin/public`, `index index.php`
- `php-fpm` via unix socket `/run/php/php8.4-fpm.sock`
- `location / { try_files $uri $uri/ /index.php?$query_string; }`
- Proteksi: `X-Frame-Options SAMEORIGIN`, `X-Content-Type-Options nosniff`,
  `Referrer-Policy strict-origin-when-cross-origin`, `client_max_body_size 20M`
- `deny all` + `return 404` untuk `.env`, dotfiles, `/storage/frames/`, `/storage/logs/`
- `set_real_ip_from` Cloudflare + `real_ip_header CF-Connecting-IP` (pola sama dengan site lain)
- Aset statis di-cache 7 hari

`nginx -t` → ✅ syntax ok. `systemctl reload nginx` → ✅.

### 🔧 PERBAIKAN PENTING: skema HTTPS di belakang Cloudflare

Ditemukan bug yang **akan menyebabkan login-loop di browser**:

Cloudflare (mode Flexible) menghubungi origin lewat **HTTP** tetapi mengirim header
`X-Forwarded-Proto: https`. Laravel tidak mempercayai proxy apa pun secara default,
sehingga mengira request datang via HTTP dan membuat redirect `Location: http://...`.
Karena `SESSION_SECURE_COOKIE=true`, browser **tidak akan mengirim cookie** ke `http://`
→ login gagal terus-menerus.

**Perbaikan (tanpa ubah kode aplikasi, murni layer Nginx):**
- `/etc/nginx/conf.d/kantin-forwarded.conf` → `map $http_x_forwarded_proto $kantin_is_https`
- Di blok `location ~ \.php$` ditambah `fastcgi_param HTTPS $kantin_is_https;`

**Hasil sesudah perbaikan:** redirect login menjadi
`Location: https://kantin.kaffahislamicschool.sch.id/dashboard` ✅ dan **0 referensi `http://`** di halaman.

---

## 8. VERIFIKASI (HASIL STATUS CODE)

### Origin — `curl -H "Host: kantin.kaffahislamicschool.sch.id" http://127.0.0.1/`
| Request | Hasil |
|---|---|
| `GET /` | **200** |
| `GET /login` | **200** (form email + password + CSRF tampil) |
| `GET /dashboard` (tanpa auth) | **302** → `/login` ✅ |
| `GET /products`, `/pos` (tanpa auth) | **302** → `/login` ✅ |

### Login end-to-end (cookie jar)
| Langkah | Hasil |
|---|---|
| `GET /login` → ambil CSRF + session | 200 |
| `POST /login` (kredensial admin) | **302** → `https://kantin.kaffahislamicschool.sch.id/dashboard` |
| `GET /dashboard` (dengan session) | **200**, 34 KB, link **Logout** ada ✅ |
| Semua route admin (`/products`, `/students`, `/suppliers`, `/users`, `/settings`, `/classes`, `/transactions`, `/topups`, `/reports/profit`, `/pos`) | **200** semua ✅ |
| `POST /login` password salah | **302** → `/login` (rate-limiter terisi di tabel `cache`) ✅ |

### Publik via Cloudflare (HTTPS)
| Request | Hasil |
|---|---|
| `https://kantin.kaffahislamicschool.sch.id/` | **200** (via 104.21.43.169) |
| `https://kantin.kaffahislamicschool.sch.id/login` | **200** |
| Login penuh via HTTPS publik → `/dashboard` | **200**, session valid, redirect tetap `https://` ✅ |

### Proteksi file sensitif (semua **404** ✅)
`/.env` · `/.git/config` · `/storage/logs/laravel.log` · `/storage/frames/` · `/composer.json`

### Header keamanan (terverifikasi di respons)
`X-Frame-Options: SAMEORIGIN` · `X-Content-Type-Options: nosniff` ·
`Referrer-Policy: strict-origin-when-cross-origin`
Cookie session: **`secure` + `httponly` + `samesite=lax`** ✅

---

## 9. CATATAN SSL — MASIH PERLU TINDAK LANJUT

Saat ini origin **hanya listen `:80`**. HTTPS publik sudah jalan, tetapi bergantung pada
**Cloudflare SSL mode = Flexible** (browser↔Cloudflare terenkripsi, Cloudflare↔origin **HTTP polos**).

**Risiko Flexible:** trafik Cloudflare→server tidak terenkripsi; jika ada yang bisa
menyadap jalur itu, data login bisa terbaca.

**Langkah yang disarankan (menyusul):**
1. Buat **Cloudflare Origin Certificate** (atau Let's Encrypt) untuk `kantin.kaffahislamicschool.sch.id`.
2. Simpan di `/etc/nginx/ssl/kantin.kaffahislamicschool.sch.id.pem` + `.key` (mode 600).
3. Tambahkan blok `server { listen 443 ssl http2; ... }` mengikuti pola
   `/etc/nginx/sites-available/kaffah`, plus redirect 80→301 https.
4. Ubah Cloudflare SSL mode ke **Full (strict)**.
5. Tambah `add_header Strict-Transport-Security` setelah SSL aktif.
6. Tambah juga `server_name` block `443 ssl` agar origin bisa diverifikasi langsung.

> Placeholder ACME sudah disiapkan: `location /.well-known/acme-challenge/ { root /var/www/html; }`

---

## 10. APLIKASI LAIN — TIDAK DISENTUH

| Aplikasi | Status |
|---|---|
| `kaffah` (`/root/kaffah-website`, port 3000) | ✅ jalan, konfigurasi tidak diubah |
| `brody.my.id` (proxy `127.0.0.1:8090`, sentinel) | ⚠️ **DIPENSIUNKAN 2026-10-27** — domain + seluruh vhost-nya dihentikan; sentinel kini internal-only (`127.0.0.1:8090`) |
| `openclaw` / `crowdsec` (`:8080`) | ✅ jalan, tidak diubah |
| DB `k@ff4h` | ✅ utuh |

---

## 11. RINGKASAN FILE PENTING

| File | Keterangan |
|---|---|
| `/var/www/kantin/` | Akar aplikasi (dipindah dari `/root/sistem_kantin`) |
| `/root/sistem_kantin` | Symlink → `/var/www/kantin` |
| `/var/www/kantin/.env` | Konfig produksi (chmod 640, root:www-data) |
| `/var/www/kantin/ADMIN-CREDENTIALS.txt` | **Kredensial admin (chmod 600, root-only)** |
| `/etc/nginx/sites-available/kantin` | Vhost kantin |
| `/etc/nginx/conf.d/kantin-forwarded.conf` | Map skema HTTPS Cloudflare |
| `/var/log/nginx/kantin.access.log`, `kantin.error.log` | Log Nginx |
| `/root/laravel.log.preprod.bak` | Backup log lama sebelum dirotasi |

---

## 12. TODO / REKOMENDASI

1. **SSL origin** (bagian 9) — prioritas tertinggi.
2. **Perbaiki `DatabaseSeeder.php`** — hapus hard-code `Hash::make('password')`.
3. Ganti password admin setelah login pertama, lalu hapus `ADMIN-CREDENTIALS.txt`.
4. Isi `MIDTRANS_SERVER_KEY` bila fitur top-up online mau dipakai (saat ini kosong →
   callback topup **fail-closed**, saldo tidak bisa dipalsukan — aman).
5. Isi `RECAPTCHA_SITE_KEY`/`SECRET_KEY` bila ingin captcha di login (saat ini tidak wajib).
6. Pertimbangkan `php-fpm` `pm.max_children` (saat ini 5) bila trafik naik.
7. Backup otomatis MariaDB `kantin_production` (`mysqldump` + cron).
