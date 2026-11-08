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
 * Admin bisa mematikan metode dari menu Setting. Toggle adalah PENENTU TUNGGAL:
 *  - AKTIF   -> tampil di portal ortu DAN boleh dipanggil (termasuk via curl).
 *  - NONAKTIF -> tidak ditampilkan DAN permintaannya DITOLAK server.
 * Kredensial gateway (client_id/secret_key Doku) TIDAK dihapus saat metode
 * dimatikan — yang dimatikan hanya pemanggilannya. Karena itu toggle
 * didahulukan sebelum pemeriksaan `available()`: metode yang kembali
 * diaktifkan langsung bisa dipakai lagi tanpa mengisi ulang kredensial.
 *
 * MINIMAL SATU METODE HARUS AKTIF. Larangan "semua mati" ditegakkan di dua
 * lapis: form admin menolak (validasi) dan `isEnabled()` mengembalikan true
 * paksa bila datanya ternyata kosong — supaya admin yang salah edit atau
 * baris setting yang terhapus tidak membuat portal ortu buntu total.
 *
 * DIMANA SAJA KELAS INI WAJIB DIPAKAI
 * -----------------------------------
 *  - validasi & cabang metode di ParentDashboardController::submitTopup()
 *  - pemilihan radio button di resources/views/parent/topup.blade.php
 *  - penolakan API (TopupApiController) dan FormRequest/middleware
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
     * Manual ditaruh pertama karena selalu tersedia (tanpa kredensial pihak
     * ketiga) dan tidak pernah bisa dimatikan.
     */
    public const METHOD_KEYS = [
        self::MANUAL,
        self::DOKU,
    ];

    /**
     * Metode yang TIDAK BOLEH dimatikan, apa pun isi setting-nya.
     *
     * Manual adalah jalur terakhir ortu saat gateway bermasalah (mis. Doku
     * gangguan atau kredensial belum siap). Mematikannya berarti tidak ada
     * jalan sama sekali untuk mengisi saldo.
     */
    public const ALWAYS_ON = [
        self::MANUAL,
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
        self::MANUAL => 'Ortu transfer ke rekening sekolah lalu kirim bukti WhatsApp. Saldo masuk setelah disetujui admin/kasir. Tidak butuh kredensial pihak ketiga, jadi selalu bisa dipakai sebagai jalur terakhir.',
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
     * Apakah metode ini BOLEH DIMATIKAN admin?
     *
     * Metode di ALWAYS_ON tidak boleh — checkbox-nya di menu Setting tampil
     * sebagai terkunci, dan server tetap menolak walau request dipalsukan.
     */
    public static function canBeDisabled(string $method): bool
    {
        return self::isKnown($method) && ! in_array($method, self::ALWAYS_ON, true);
    }

    /** Apakah metode ini metode gateway online (bukan transfer manual)? */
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
     * @return list<string>
     */
    public static function enabled(): array
    {
        $disabled = self::disabledKeys();

        $enabled = array_values(array_filter(
            self::METHOD_KEYS,
            static fn (string $m) => ! in_array($m, $disabled, true)
        ));

        // JARING PENGAMAN: tidak boleh kosong. Bila data setting rusak atau
        // seluruh metode yang boleh dimatikan ternyata dimatikan, jatuhkan ke
        // ALWAYS_ON supaya portal ortu tidak buntu.
        if ($enabled === []) {
            return self::ALWAYS_ON;
        }

        return $enabled;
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

        // Hanya kunci yang dikenal DAN boleh dimatikan yang dihormati.
        // Nilai asing (mis. sisa metode yang sudah dihapus dari kode) diabaikan
        // agar data lama tidak diam-diam mematikan metode baru.
        return array_values(array_unique(array_filter(
            array_map(static fn ($v) => is_string($v) ? $v : '', $raw),
            static fn (string $m) => self::canBeDisabled($m)
        )));
    }

    /**
     * Simpan daftar metode NONAKTIF ke setting, DITURUNKAN dari daftar aktif.
     *
     * `$enabled` berasal dari checkbox admin. Semantiknya "yang dicentang =
     * boleh dipakai ortu", jauh lebih sulit salah baca daripada mengirim daftar
     * yang dimatikan (checkbox kosong = tidak terkirim sama sekali).
     *
     * Metode di ALWAYS_ON selalu dianggap aktif, apa pun isi request.
     *
     * @param  array<int|string, mixed>  $enabled
     */
    public static function saveEnabled(Setting $setting, array $enabled): void
    {
        $enabled = array_map(static fn ($v) => is_string($v) ? $v : '', $enabled);

        $disabled = array_values(array_filter(
            self::METHOD_KEYS,
            static fn (string $m) => self::canBeDisabled($m) && ! in_array($m, $enabled, true)
        ));

        $setting->disabled_payment_methods = $disabled === [] ? null : json_encode($disabled);
    }

    /**
     * Validasi aturan form: minimal satu metode tetap aktif.
     *
     * @param  array<int|string, mixed>  $enabled
     * @return bool true bila hasil akhirnya masih menyisakan metode aktif.
     */
    public static function leavesAtLeastOneEnabled(array $enabled): bool
    {
        $enabled = array_map(static fn ($v) => is_string($v) ? $v : '', $enabled);

        // Metode ALWAYS_ON selalu aktif, jadi hasilnya tidak pernah kosong.
        // Pemeriksaan ini tetap ditulis eksplisit supaya aturannya terbaca dan
        // tetap benar bila kelak ALWAYS_ON dikosongkan.
        $remaining = array_filter(
            self::METHOD_KEYS,
            static fn (string $m) => in_array($m, self::ALWAYS_ON, true)
                || in_array($m, $enabled, true)
        );

        return count($remaining) >= 1;
    }
}
