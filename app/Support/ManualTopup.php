<?php

namespace App\Support;

/**
 * Helper TOPUP MANUAL: info rekening tujuan + link WhatsApp admin.
 *
 * Nilai dibaca lewat config('kantin.*') (BUKAN env() runtime) supaya tetap
 * benar setelah `php artisan config:cache` (lihat AUDIT-SECURITY-LISA.md).
 */
final class ManualTopup
{
    /**
     * Nomor WA admin dalam format internasional (628xxx), siap dipakai wa.me.
     * Input boleh ditulis '+62 878-...' atau lokal '0878-...' — semuanya
     * dinormalisasi ke digit saja lalu ke awalan 62.
     */
    public static function adminWhatsapp(): string
    {
        try {
            $setting = \App\Models\Setting::first();
            if ($setting && !empty($setting->admin_whatsapp)) {
                $normalized = self::normalizePhone((string) $setting->admin_whatsapp);
                if ($normalized !== '') {
                    return $normalized;
                }
            }
        } catch (\Throwable $e) {
            // Fallback to config if DB not ready
        }

        $raw = (string) config('kantin.admin_whatsapp', '6287801177413');

        return self::normalizePhone($raw) ?: '6287801177413';
    }

    /**
     * Normalisasi nomor lokal Indonesia (08xxx) ke format internasional (628xxx).
     * Nomor lain dibiarkan apa adanya (asumsi sudah internasional).
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $digits = ltrim($digits, '+');

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /** URL wa.me dengan pesan ter-encode (rawurlencode: newline menjadi %0A). */
    public static function whatsappUrl(string $message): string
    {
        return 'https://wa.me/' . self::adminWhatsapp() . '?text=' . rawurlencode($message);
    }

    /**
     * Rekening tujuan transfer sekolah.
     *
     * @return array{name: string, account_number: string, account_name: string}
     */
    public static function bank(): array
    {
        try {
            $setting = \App\Models\Setting::first();
            if ($setting) {
                return [
                    'name' => !empty($setting->bank_name) ? (string) $setting->bank_name : (string) config('kantin.bank.name', 'Bank Syariah Indonesia (BSI)'),
                    'account_number' => !empty($setting->bank_account_number) ? (string) $setting->bank_account_number : (string) config('kantin.bank.account_number', '7123456789'),
                    'account_name' => !empty($setting->bank_account_name) ? (string) $setting->bank_account_name : (string) config('kantin.bank.account_name', 'Kantin Kaffah Islamic School'),
                ];
            }
        } catch (\Throwable $e) {
            // Fallback to config if DB not ready
        }

        return [
            'name' => (string) config('kantin.bank.name', 'Bank Syariah Indonesia (BSI)'),
            'account_number' => (string) config('kantin.bank.account_number', '7123456789'),
            'account_name' => (string) config('kantin.bank.account_name', 'Kantin Kaffah Islamic School'),
        ];
    }
}
