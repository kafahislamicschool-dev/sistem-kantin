<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Topup;

/**
 * REGISTRY METODE PEMBAYARAN TOPUP ORANG TUA.
 *
 * MASALAH YANG DIPERBAIKI
 * -----------------------
 * Sebelum ini daftar metode tersebar di banyak tempat dan ditulis ulang di
 * masing-masing: aturan validasi (`in:pending_manual,doku`), radio button di
 * view, label di tabel admin, dan teks "metode lain" pada pesan galat.
 * Menambah metode ke-4 berarti menyunting semuanya satu per satu, dan satu
 * tempat yang terlewat = metode baru tidak pernah bisa dipilih (atau lebih
 * buruk: masih bisa dipanggil padahal sudah dimatikan).
 *
 * Supaya nambah metode cukup di SATU tempat, semua daftar metode diturunkan
 * dari konstanta METHOD_KEYS di kelas ini. Isinya 2 sekarang, tapi bentuk
 * datanya (array berisi kunci metode) tidak dibatasi jumlah — 3, 4, atau 5
 * metode tidak memerlukan perubahan struktur, hanya entri baru di sini.
 *
 * ATURAN TOGGLE (keputusan 2026-11-08)
 * ------------------------------------
 * Admin bisa menghidup-matikan SETIAP metode dari menu Setting — termasuk
 * transfer manual. Tidak ada metode yang dikecualikan.
 *
 * Toggle adalah PENENTU TUNGGAL:
 *  - AKTIF    -> tampil di portal ortu DAN boleh dipanggil (termasuk via curl).
 *  - NONAKTIF -> tidak ditampilkan DAN permintaannya DITOLAK server.
 *
 * Kredensial gateway (client_id/secret_key Doku) TIDAK dihapus saat metode
 * dimatikan — yang dimatikan hanya pemanggilannya. Karena itu toggle
 * didahulukan sebelum pemeriksaan `available()`: metode yang kembali
 * diaktifkan langsung bisa dipakai lagi tanpa mengisi ulang kredensial.
 *
 * MINIMAL SATU METODE HARUS AKTIF (tidak boleh semua mati). Larangan ini
 * ditegakkan di SERVER saat menyimpan (SettingController), bukan hanya dengan
 * men-disable checkbox di browser — request bisa dipalsukan.
 *
 * PENTING: TIDAK ADA FALLBACK DIAM-DIAM. Bila data setting ternyata memuat
 * semua metode nonaktif (mis. hasil sunting manual database), `enabled()`
 * mengembalikan daftar kosong dan portal menampilkan "belum ada metode
 * pembayaran aktif". Sistem TIDAK boleh menyalakan salah satu metode sendiri,
 * karena itu berarti melanggar kehendak admin yang sudah mematikannya.
 *
 * DIMANA SAJA KELAS INI WAJIB DIPAKAI
 * -----------------------------------
 *  - validasi & cabang metode di ParentDashboardController::submitTopup()
 *  - pemilihan radio button di resources/views/parent/topup.blade.php
 *  - penolakan API (TopupApiController)
 *  - label metode di halaman admin
 * Jangan menulis daftar metode sendiri di tempat lain.
 */
final class PaymentMethod
{
    /** Metode transfer manual (menunggu persetujuan admin/kasir). */
    public const MANUAL = Topup::MANUAL_METHOD;

    /** Metode gateway Doku Checkout. Harus sama dengan DokuTopupService::METHOD. */
    public const DOKU = 'doku';

    /**
     * URUTAN DI SINI = URUTAN TAMPIL di portal ortu dan di menu Setting.
     */
    public const METHOD_KEYS = [
        self::MANUAL,
        self::DOKU,
    ];

    /**
     * Label tampilan per metode.
     *
     * Dipakai di menu admin DAN di riwayat/tabel topup, supaya nama metode
     * tidak lagi di-hardcode di view (`'pending_manual' => 'Transfer Manual'`).
     */
    public const LABELS = [
        self::MANUAL => 'Transfer Manual',
        self::DOKU => 'Doku',
    ];

    /**
     * Keterangan singkat yang ditampilkan di menu Setting admin.
     */
    public const DESCRIPTIONS = [
        self::MANUAL => 'Ortu transfer ke rekening sekolah lalu kirim bukti WhatsApp. Saldo masuk setelah disetujui admin/kasir. Tidak butuh kredensial pihak ketiga.',
        self::DOKU => 'Ortu diarahkan ke halaman bayar Doku (VA/QRIS). Saldo masuk otomatis setelah pembayaran terverifikasi. Membutuhkan DOKU_CLIENT_ID dan DOKU_SECRET_KEY yang terisi.',
    ];

    /** @return list<string> */
    public static function all(): array
    {
        return self::METHOD_KEYS;
    }

    /** Apakah kunci metode ini dikenal aplikasi? */
    public static function isKnown(string $method): bool
    {
        return in_array($method, self::METHOD_KEYS, true);
    }

    /**
     * Apakah metode ini metode gateway online (bukan transfer manual)?
     */
    public static function isGateway(string $method): bool
    {
        return self::isKnown($method) && $method !== self::MANUAL;
    }

    /** Label tampilan; fallback ke kunci metode bila tidak dikenal. */
    public static function label(string $method): string
    {
        return self::LABELS[$method] ?? strtoupper(str_replace('_', ' ', $method));
    }

    /**
     * Nama metode yang sedang AKTIF menurut setting admin.
     *
     * Bisa mengembalikan array KOSONG bila semua metode dimatikan lewat
     * sunting langsung di database. Itu disengaja: pemanggil wajib
     * memperlakukan "kosong" sebagai "belum ada metode tersedia" dan
     * memberitahu pengguna — BUKAN menghidupkan metode sendiri.
     *
     * @return list<string>
     */
    public static function enabled(): array
    {
        $disabled = self::disabledKeys();

        return array_values(array_filter(
            self::METHOD_KEYS,
            static fn (string $m) => ! in_array($m, $disabled, true)
        ));
    }

    /**
     * Apakah metode ini aktif?
     *
     * Catatan: fungsi ini HANYA membaca toggle admin. Kesiapan teknis gateway
     * (kredensial kosong) diperiksa TERPISAH lewat `available()` milik service
     * masing-masing. Pemisahan ini disengaja: toggle = niat admin, kredensial =
     * kondisi teknis. UI portal memakai keduanya, gerbang keamanan server cukup
     * memakai toggle.
     */
    public static function isEnabled(string $method): bool
    {
        return in_array($method, self::enabled(), true);
    }

    /**
     * Daftar metode yang dimatikan admin, dibaca dari tabel settings.
     *
     * Bentuk data: JSON array di kolom `settings.disabled_payment_methods`,
     * contoh `["doku"]`. Disimpan sebagai array (bukan kolom boolean per
     * metode) supaya menambah metode ke-4/5 tidak memerlukan migrasi baru.
     *
     * Dibaca ulang setiap panggilan (bukan di-cache statis) karena admin
     * mematikan metode justru saat ortu sedang memakai portal.
     *
     * GAGAL-BACA = ANGGAP SEMUA AKTIF. Bila tabel/kolom belum ada (mis. saat
     * `migrate` baru dijalankan) kita tidak boleh mematikan seluruh metode
     * hanya karena data tidak terbaca.
     *
     * @return list<string>
     */
    public static function disabledKeys(): array
    {
        try {
            $setting = Setting::query()->first();

            $raw = $setting?->disabled_payment_methods;

            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                $raw = is_array($decoded) ? $decoded : [];
            }

            if (! is_array($raw)) {
                return [];
            }
        } catch (\Throwable $e) {
            return [];
        }

        // Hanya kunci metode yang dikenal yang dihormati. Nilai asing (mis.
        // sisa metode yang sudah dihapus dari kode) diabaikan agar data lama
        // tidak diam-diam mematikan metode baru.
        return array_values(array_unique(array_filter(
            array_map(static fn ($v) => is_string($v) ? $v : '', $raw),
            static fn (string $m) => self::isKnown($m)
        )));
    }

    /**
     * Simpan daftar metode NONAKTIF ke setting, DITURUNKAN dari daftar aktif.
     *
     * `$enabled` berasal dari checkbox admin. Semantiknya "yang dicentang =
     * boleh dipakai ortu", jauh lebih sulit salah baca daripada mengirim daftar
     * yang dimatikan (checkbox kosong = tidak terkirim sama sekali).
     *
     * @param  array<int|string, mixed>  $enabled
     */
    public static function saveEnabled(Setting $setting, array $enabled): void
    {
        $enabled = array_map(static fn ($v) => is_string($v) ? $v : '', $enabled);

        $disabled = array_values(array_filter(
            self::METHOD_KEYS,
            static fn (string $m) => ! in_array($m, $enabled, true)
        ));

        $setting->disabled_payment_methods = $disabled === [] ? null : json_encode($disabled);
    }

    /**
     * Validasi aturan form: minimal satu metode tetap aktif.
     *
     * @param  array<int|string, mixed>  $enabled
     * @return bool true bila masih ada minimal satu metode yang dicentang.
     */
    public static function leavesAtLeastOneEnabled(array $enabled): bool
    {
        $enabled = array_map(static fn ($v) => is_string($v) ? $v : '', $enabled);

        $remaining = array_filter(
            self::METHOD_KEYS,
            static fn (string $m) => in_array($m, $enabled, true)
        );

        return count($remaining) >= 1;
    }
}
