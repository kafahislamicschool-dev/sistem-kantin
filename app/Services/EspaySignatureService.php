<?php

namespace App\Services;

/**
 * Generator & validator signature ESPAY Payment Gateway.
 *
 * Format signature PG (docs sandbox-kit.espay.id → Signature Payment Gateway):
 * gabungkan parameter dengan '##' (dengan '##' di awal & akhir), UPPERCASE
 * seluruh string, lalu hash SHA256.
 *
 * Inquiry & Payment Notification memakai urutan:
 *   ##KEY##rq_datetime##order_id##MODE##
 * dengan MODE = INQUIRY | PAYMENTREPORT.
 */
class EspaySignatureService
{
    /**
     * Generate signature dari daftar parameter (urutan sesuai spesifikasi).
     *
     * TEMUAN LIVE 2026-10-19 (diverifikasi 3x ke sandbox-api.espay.id):
     * hasil akhir SHA256 harus **hex LOWERCASE**, bukan uppercase. Contoh di
     * dokumentasi resmi pun lowercase (`67747e2e6b21...`). Memakai uppercase
     * membuat SEMUA request REST ditolak `IRF Signature Error`.
     *
     * Yang di-uppercase hanya STRING yang di-hash, bukan hasil hash-nya.
     */
    public static function generate(array $params): string
    {
        $raw = '##' . implode('##', $params) . '##';

        return hash('sha256', strtoupper($raw));
    }

    /** Signature untuk INQUIRY & PAYMENTREPORT. */
    public static function forTransaction(string $key, string $rqDatetime, string $orderId, string $mode): string
    {
        return self::generate([$key, $rqDatetime, $orderId, $mode]);
    }

    /**
     * Verifikasi signature request dari server ESPAY.
     * Fail-closed: signature wajib ada & match (hash_equals, anti timing-attack).
     *
     * Perbandingan case-insensitive: hex itu case-insensitive, dan Espay bisa
     * mengirim uppercase maupun lowercase tergantung endpoint/versi.
     */
    public static function verify(?string $given, array $params): bool
    {
        if (empty($given)) {
            return false;
        }

        return hash_equals(self::generate($params), strtolower(trim((string) $given)));
    }
}
