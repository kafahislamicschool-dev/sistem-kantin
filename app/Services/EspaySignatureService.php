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
     */
    public static function generate(array $params): string
    {
        $raw = '##' . implode('##', $params) . '##';

        return strtoupper(hash('sha256', strtoupper($raw)));
    }

    /** Signature untuk INQUIRY & PAYMENTREPORT. */
    public static function forTransaction(string $key, string $rqDatetime, string $orderId, string $mode): string
    {
        return self::generate([$key, $rqDatetime, $orderId, $mode]);
    }

    /**
     * Verifikasi signature request dari server ESPAY.
     * Fail-closed: signature wajib ada & match (hash_equals, anti timing-attack).
     */
    public static function verify(?string $given, array $params): bool
    {
        if (empty($given)) {
            return false;
        }

        return hash_equals(self::generate($params), strtoupper((string) $given));
    }
}
