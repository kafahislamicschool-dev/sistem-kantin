<?php

namespace App\Services;

/**
 * Signature iPaymu API v2 (Close API) — murni statis, tanpa state.
 *
 * Spesifikasi resmi (iPaymu-signature-documentation-v2.pdf):
 *   StringToSign = HTTPMETHOD:VaNumber:lower(sha256hex(RequestBody)):ApiKey
 *   Signature    = HMAC-SHA256(StringToSign, ApiKey)  → hex LOWERCASE
 *
 * CATATAN PENTING:
 *  - Beda total dengan Espay (yang memakai sha1 uppercase gabungan field).
 *    JANGAN pernah pakai EspaySignatureService untuk iPaymu.
 *  - Body yang di-hash WAJIB string JSON *persis* yang dikirim di request
 *    (hasil json_encode tanpa whitespace ekstra). Kalau memakai
 *    Http::post(..., array), Laravel bisa meng-encode ulang dengan format
 *    berbeda (spasi/urutan) → signature tidak cocok. Selalu encode dulu
 *    lalu kirim sebagai string.
 *  - Verifikasi memakai hash_equals (timing-safe).
 */
class IpaymuSignatureService
{
    /** StringToSign yang ditandatangani. */
    public static function stringToSign(string $method, string $va, string $body, string $apiKey): string
    {
        $bodyHash = hash('sha256', $body); // lowercase hex by default

        return strtoupper($method) . ':' . $va . ':' . $bodyHash . ':' . $apiKey;
    }

    /** Hitung signature hex lowercase. */
    public static function sign(string $method, string $va, string $body, string $apiKey): string
    {
        return hash_hmac('sha256', self::stringToSign($method, $va, $body, $apiKey), $apiKey);
    }

    /** Verifikasi signature dengan perbandingan timing-safe. */
    public static function verify(?string $provided, string $method, string $va, string $body, string $apiKey): bool
    {
        if ($provided === null || $provided === '' || $apiKey === '') {
            return false;
        }

        return hash_equals(self::sign($method, $va, $body, $apiKey), strtolower(trim($provided)));
    }

    /** Timestamp header format iPaymu: YYYYMMDDhhmmss (waktu lokal, tanpa T/Z). */
    public static function timestamp(?\DateTimeInterface $at = null): string
    {
        return ($at ?? now())->format('YmdHis');
    }
}
