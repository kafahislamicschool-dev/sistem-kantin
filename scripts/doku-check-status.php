#!/usr/bin/env php
<?php

/**
 * Probe Check Status DOKU untuk satu invoice — alat diagnosa rekonsiliasi.
 *
 * Gunanya: menjawab "pembayaran ini masuk lewat bank apa dan statusnya apa"
 * langsung dari server DOKU, tanpa membuka dashboard dan tanpa menebak.
 * Skrip ini HANYA membaca; tidak membuat tagihan dan tidak mengubah data.
 *
 * Pemakaian:
 *   php scripts/doku-check-status.php KTNP2611111940-QNYTB
 *
 * Signature disamakan persis dengan DokuTopupService::queryStatus():
 * Request-Target memakai path apa adanya (tanpa rawurlencode ganda), dan
 * Digest TIDAK disertakan untuk GET. Dua hal itu yang membuat percobaan
 * pertama dengan curl manual ditolak "invalid_signature".
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;

$invoice = trim((string) ($argv[1] ?? ''));

if ($invoice === '') {
    fwrite(STDERR, "Pemakaian: php scripts/doku-check-status.php <invoice_number>\n");
    exit(1);
}

$clientId = (string) config('kantin.doku.client_id');
$secretKey = (string) config('kantin.doku.secret_key');
$baseUrl = rtrim((string) config('kantin.doku.base_url', ''), '/');

if ($clientId === '' || $secretKey === '' || $baseUrl === '') {
    fwrite(STDERR, "Konfigurasi DOKU belum lengkap (client_id / secret_key / base_url).\n");
    exit(1);
}

$path = '/orders/v1/status/' . rawurlencode($invoice);
$requestId = (string) Str::uuid();
$timestamp = now()->utc()->format('Y-m-d\TH:i:s\Z');

$component = 'Client-Id:' . $clientId . "\n"
    . 'Request-Id:' . $requestId . "\n"
    . 'Request-Timestamp:' . $timestamp . "\n"
    . 'Request-Target:' . $path;

$signature = 'HMACSHA256=' . base64_encode(hash_hmac('sha256', $component, $secretKey, true));

try {
    $response = Http::withHeaders([
        'Client-Id' => $clientId,
        'Request-Id' => $requestId,
        'Request-Timestamp' => $timestamp,
        'Request-Target' => $path,
        'Signature' => $signature,
        'Accept' => 'application/json',
    ])->timeout(30)->get($baseUrl . $path);
} catch (\Throwable $e) {
    fwrite(STDERR, 'Gagal menghubungi DOKU: ' . $e->getMessage() . "\n");
    exit(1);
}

echo 'invoice : ' . $invoice . "\n";
echo 'endpoint: ' . $baseUrl . "\n";
echo 'HTTP    : ' . $response->status() . "\n\n";

$json = $response->json();

if (! is_array($json)) {
    echo "Respons bukan JSON:\n" . $response->body() . "\n";
    exit(1);
}

// Ringkasan yang paling sering ditanyakan, lalu JSON mentah untuk sisanya.
echo 'status  : ' . ($json['transaction']['status'] ?? '-') . "\n";
echo 'channel : ' . ($json['channel']['id'] ?? '-') . "\n";
echo 'acquirer: ' . ($json['acquirer']['id'] ?? ($json['acquirer']['name'] ?? '-')) . "\n";
echo 'service : ' . ($json['service']['id'] ?? '-') . "\n";
echo 'VA      : ' . ($json['virtual_account_info']['virtual_account_number'] ?? '-') . "\n";
echo 'nominal : ' . ($json['order']['amount'] ?? '-') . "\n";
echo 'invoice : ' . ($json['order']['invoice_number'] ?? '-') . "\n";
echo 'trx_id  : ' . ($json['transaction']['original_request_id'] ?? '-') . "\n";
echo "\n--- respons mentah ---\n";
echo json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
