<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Topup;
use App\Models\WalletLog;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Integrasi ESPAY Payment Gateway untuk topup online (menggantikan Midtrans).
 *
 * Alur (docs sandbox-kit.espay.id → Payment Gateway):
 *  1. requestTopup buat record Topup 'pending' + paymentId (= order_id acak);
 *     klien memuat Embed Kit iframe (kit_url + key + paymentId + backUrl).
 *  2. ESPAY POST INQUIRY ke /api/topup/espay/inquiry → kita jawab detail trx.
 *  3. Setelah dibayar, ESPAY POST PAYMENTREPORT ke /api/topup/espay/notification
 *     → validasi signature+comm_code+amount, kredit saldo idempotent & atomic.
 *  4. Verifikasi mandiri via POST /rest/merchant/status (Check Payment Status).
 *
 * KEAMANAN (semua fail-closed, mengikuti standar audit Tio 2026-10-17):
 *  - Signature diverifikasi hash_equals; config kosong → semua endpoint tolak.
 *  - amount payload WAJIB sama dengan record DB (anti manipulasi nominal).
 *  - Kredit saldo: DB::transaction + lockForUpdate Topup & Student + cek ulang
 *    status pending (anti double-credit / race) + WalletLog sebagai audit trail.
 *  - Detail exception tidak pernah dikirim ke klien (anti information disclosure).
 */
class EspayTopupService
{
    /**
     * Signature key untuk REST API (16 char). BUKAN api_key.
     *
     * TEMUAN LIVE 2026-10-19: api_key (32 char) hanya untuk Embed Kit iframe;
     * REST API memakai "Signature" key terpisah (16 char). Memakai api_key di
     * sini membuat semua request REST ditolak `IRF Signature Error`.
     * Fallback ke api_key hanya agar instalasi lama tidak langsung mati.
     */
    private function key(): string
    {
        $sig = (string) config('kantin.espay.signature_key');

        return $sig !== '' ? $sig : (string) config('kantin.espay.api_key');
    }

    /** API key Embed Kit iframe (32 char) — dipakai halaman pembayaran. */
    private function kitKey(): string
    {
        return (string) config('kantin.espay.api_key');
    }

    private function commCode(): string
    {
        return (string) config('kantin.espay.comm_code');
    }

    private function password(): string
    {
        return (string) config('kantin.espay.password');
    }

    /** Pembayaran online siap dipakai? (fail-closed) */
    public function available(): bool
    {
        return (string) config('kantin.espay.comm_code') !== ''
            && (string) $this->kitKey() !== ''
            && (string) $this->key() !== '';
    }

    /** Data yang dibutuhkan halaman topup untuk memuat Embed Kit. */
    public function embedKitData(Topup $topup): array
    {
        return [
            'payment_id' => $topup->order_id,
            'key' => $this->kitKey(),
            'kit_url' => rtrim((string) config('kantin.espay.kit_url'), '/'),
        ];
    }

    /**
     * Handle INQUIRY dari ESPAY: verifikasi & jawab detail transaksi.
     * Response sesuai template docs:
     * error_code;error_message;order_id;amount;ccy;description;trx_date
     */
    public function handleInquiry(array $data): array
    {
        if (! $this->available()) {
            Log::error('Espay inquiry DITOLAK: config kosong (fail-closed).');
            return $this->inquiryError($data, 'Merchant not configured');
        }

        // Validasi signature: ##KEY##rq_datetime##order_id##INQUIRY##
        $ok = EspaySignatureService::verify(
            $data['signature'] ?? null,
            [$this->key(), (string) ($data['rq_datetime'] ?? ''), (string) ($data['order_id'] ?? ''), 'INQUIRY']
        );
        if (! $ok) {
            Log::warning('Espay inquiry signature INVALID.', ['order_id' => $data['order_id'] ?? null]);
            return $this->inquiryError($data, 'Invalid signature');
        }

        // comm_code wajib cocok dengan merchant kita.
        if (($data['comm_code'] ?? '') !== $this->commCode()) {
            Log::warning('Espay inquiry comm_code MISMATCH.', ['comm_code' => $data['comm_code'] ?? null]);
            return $this->inquiryError($data, 'Invalid merchant');
        }

        // Service password (opsional di docs tapi kami kirim & validasi bila diisi).
        $password = $this->password();
        if ($password !== '' && ($data['password'] ?? '') !== $password) {
            Log::warning('Espay inquiry password MISMATCH.');
            return $this->inquiryError($data, 'Invalid credentials');
        }

        $topup = Topup::where('order_id', $data['order_id'] ?? '')->first();
        if (! $topup || $topup->status !== Topup::STATUS_PENDING) {
            Log::warning('Espay inquiry order tidak dikenal / tidak pending.', ['order_id' => $data['order_id'] ?? null]);
            return $this->inquiryError($data, 'Invalid Order Id');
        }

        $amount = number_format((float) $topup->amount, 2, '.', '');

        // Docs Inquiry Transaction: response WAJIB mengembalikan rq_uuid &
        // rs_datetime, dan error_code sukses adalah "0000" (4 digit) — bukan
        // "0". Tanpa dua field itu ESPAY menampilkan "Inquiry failed" di
        // halaman pembayaran meski kita menjawab HTTP 200.
        return $this->inquiryEnvelope($data, [
            'error_code' => '0000',
            'error_message' => 'Success',
            'order_id' => $topup->order_id,
            'amount' => $amount,
            'ccy' => 'IDR',
            // max length 32 sesuai docs → potong agar tidak ditolak.
            'description' => Str::limit('Top-Up Saldo Kantin - ' . ($topup->student->name ?? 'Siswa'), 32, ''),
            'trx_date' => $topup->created_at?->format('Y-m-d H:i:s') ?? now()->format('Y-m-d H:i:s'),
            'signature' => '',
        ]);
    }

    /**
     * Bungkus payload inquiry dengan field wajib versi docs ESPAY.
     * Negatif response di docs hanya berisi rq_uuid + rs_datetime + error.
     */
    private function inquiryEnvelope(array $data, array $payload): array
    {
        return array_merge([
            'rq_uuid' => (string) ($data['rq_uuid'] ?? ''),
            'rs_datetime' => now()->setTimezone('Asia/Jakarta')->format('c'),
        ], $payload);
    }

    private function inquiryError(array $data, string $message): array
    {
        return $this->inquiryEnvelope($data, [
            'error_code' => '0014',
            'error_message' => $message,
        ]);
    }

    /**
     * Handle PAYMENTREPORT (Payment Notification) dari ESPAY.
     * Return JSON response sesuai template docs (error_code 0000 = sukses).
     */
    public function handlePaymentNotification(array $data): array
    {
        if (! $this->available()) {
            Log::error('Espay notification DITOLAK: config kosong (fail-closed).');
            return $this->notificationError($data, 'Payment gateway not configured');
        }

        // Validasi signature: ##KEY##rq_datetime##order_id##PAYMENTREPORT##
        $ok = EspaySignatureService::verify(
            $data['signature'] ?? null,
            [$this->key(), (string) ($data['rq_datetime'] ?? ''), (string) ($data['order_id'] ?? ''), 'PAYMENTREPORT']
        );
        if (! $ok) {
            Log::warning('Espay notification signature INVALID.', ['order_id' => $data['order_id'] ?? null]);
            return $this->notificationError($data, 'Invalid signature');
        }

        if (($data['comm_code'] ?? '') !== $this->commCode()) {
            Log::warning('Espay notification comm_code MISMATCH.', ['comm_code' => $data['comm_code'] ?? null]);
            return $this->notificationError($data, 'Invalid merchant');
        }

        $password = $this->password();
        if ($password !== '' && ($data['password'] ?? '') !== $password) {
            Log::warning('Espay notification password MISMATCH.');
            return $this->notificationError($data, 'Invalid credentials');
        }

        $topup = Topup::where('order_id', $data['order_id'] ?? '')->first();
        if (! $topup) {
            Log::warning('Espay notification order tidak dikenal.', ['order_id' => $data['order_id'] ?? null]);
            return $this->notificationError($data, 'Invalid Order Id');
        }

        // SEC: nominal payload WAJIB sama dengan record DB.
        $payloadAmount = (float) ($data['amount'] ?? 0);
        if (abs($payloadAmount - (float) $topup->amount) >= 0.01) {
            Log::warning('Espay notification amount MISMATCH.', [
                'order_id' => $topup->order_id,
                'payload' => $payloadAmount,
                'db' => (string) $topup->amount,
            ]);
            return $this->notificationError($data, 'Amount mismatch');
        }

        // SEC: verifikasi ulang status ke ESPAY API (defense in depth, fail-closed).
        $status = $this->verifyPaymentStatus($topup->order_id);
        if ($status === null) {
            Log::error('Espay notification: verifikasi status GAGAL (fail-closed).', ['order_id' => $topup->order_id]);
            return $this->notificationError($data, 'Unable to verify transaction');
        }
        if ($status !== 'S') {
            Log::warning('Espay notification: transaksi belum success di ESPAY.', [
                'order_id' => $topup->order_id,
                'tx_status' => $status,
            ]);
            // Bukan error fatal — ESPAY akan retry setelah status berubah.
            return $this->notificationError($data, 'Transaction not settled');
        }

        // SEC: kredit idempotent & atomic (anti double-credit).
        // verifiedFunds=true: status 'S' & nominal sudah dibuktikan ESPAY sendiri.
        $credited = $this->creditTopup($topup, true);
        if (! $credited) {
            // Sudah diproses sebelumnya → balas sukses agar ESPAY berhenti retry.
            Log::info('Espay notification: topup sudah diproses (idempotent skip).', ['order_id' => $topup->order_id]);
        }

        return [
            'error_code' => '0000',
            'error_message' => 'Success',
            'order_id' => $topup->order_id,
            'reconcile_id' => (string) ($data['payment_ref'] ?? now()->format('YmdHis')),
            'reconcile_datetime' => now()->format('Y-m-d H:i:s'),
            'signature' => '',
        ];
    }

    private function notificationError(array $data, string $message): array
    {
        return [
            'error_code' => '0001',
            'error_message' => mb_substr($message, 0, 32),
            'order_id' => (string) ($data['order_id'] ?? ''),
            'reconcile_id' => '',
            'reconcile_datetime' => '',
        ];
    }

    /** Kredit saldo siswa (idempotent, atomic). Return false bila bukan pending. */
    public function creditTopup(Topup $topup, bool $verifiedFunds = false): bool
    {
        return DB::transaction(function () use ($topup, $verifiedFunds): bool {
            $locked = Topup::where('order_id', $topup->order_id)->lockForUpdate()->first();

            // PEMBAYARAN TELAT: sama seperti iPaymu. Status 'expired' tetap boleh
            // dikredit bila ESPAY sendiri sudah membuktikan transaksi 'S' dan
            // nominal cocok (diverifikasi pemanggil). 'failed'/'rejected' tidak
            // pernah dikredit otomatis — dana masuk untuk tagihan mati harus
            // diselidiki manusia.
            $lateExpired = $locked !== null && $locked->status === Topup::STATUS_EXPIRED;

            if (! $locked || ($locked->status !== Topup::STATUS_PENDING && ! ($lateExpired && $verifiedFunds))) {
                if ($locked !== null && $locked->status !== Topup::STATUS_SUCCESS && ! $lateExpired) {
                    Log::critical('Espay notification: dana masuk untuk tagihan NON-AKTIF.', [
                        'order_id' => $locked->order_id,
                        'status' => $locked->status,
                    ]);
                }

                return false; // sudah diproses → idempotent skip
            }

            $student = Student::where('id', $locked->student_id)->lockForUpdate()->first();
            if (! $student) {
                Log::error('Espay credit: siswa tidak ditemukan.', ['order_id' => $locked->order_id]);
                return false;
            }

            $oldBalance = (float) $student->wallet_balance;
            $amount = (float) $locked->amount;
            $newBalance = $oldBalance + $amount;

            $locked->status = Topup::STATUS_SUCCESS;
            $locked->reviewed_at = now();
            $locked->review_note = ($lateExpired
                ? 'Pembayaran TELAT setelah kedaluwarsa'
                : 'Pembayaran Espay terverifikasi');
            $locked->save();

            $student->wallet_balance = $newBalance;
            $student->save();

            WalletLog::create([
                'student_id' => $student->id,
                'type' => 'topup',
                'amount' => $amount,
                'last_balance' => $oldBalance,
                'new_balance' => $newBalance,
                'description' => 'Top-Up Online (Espay: ' . $locked->order_id . ')',
            ]);

            Log::info('Espay topup sukses & saldo masuk.', [
                'order_id' => $locked->order_id,
                'student_id' => $student->id,
            ]);

            // TRACKING LOG: topup gateway (ringkas — bukti lengkap ada di gateway).
            ActivityLogger::recordMoney('topup_gateway', $student, $amount, $oldBalance, $newBalance, [
                'description' => 'Top Up Online via Espay',
                'payment_method' => 'espay',
                'reference' => $locked->order_id,
            ]);

            // PEMBAYARAN TELAT dicatat sebagai baris audit tersendiri, bukan cuma
            // Log::warning: ortu membayar setelah tagihan kedaluwarsa artinya masa
            // berlaku tagihan kurang panjang atau orang tua perlu dihubungi.
            // Jangan pernah diam-diam — baris ini yang dicari admin nanti.
            if ($lateExpired) {
                Log::warning('Espay: pembayaran telat diterima setelah tagihan kedaluwarsa.', [
                    'order_id' => $locked->order_id,
                    'amount' => $amount,
                ]);

                ActivityLogger::record('topup_late_payment', $locked, [
                    'description' => 'Pembayaran telat diterima: ' . $locked->order_id . ' (espay)',
                    'amount' => $amount,
                    'payment_method' => 'espay',
                    'reference' => $locked->order_id,
                ]);
            }

            return true;
        });
    }

    /**
     * Check Payment Status ke ESPAY (/rest/merchant/status).
     * Return tx_status ('S','F','IP',...) atau null bila gagal (fail-closed).
     */
    public function verifyPaymentStatus(string $orderId): ?string
    {
        $key = $this->key();
        if ($key === '' || $this->commCode() === '') {
            return null;
        }

        $rqDatetime = now()->format('Y-m-d H:i:s');
        $signature = EspaySignatureService::forTransaction($key, $rqDatetime, $orderId, 'CHECKSTATUS');

        try {
            $response = Http::asForm()->timeout(15)->post(
                rtrim((string) config('kantin.espay.api_url'), '/') . '/rest/merchant/status',
                [
                    'uuid' => (string) \Illuminate\Support\Str::uuid(),
                    'rq_datetime' => $rqDatetime,
                    'comm_code' => $this->commCode(),
                    'order_id' => $orderId,
                    'signature' => $signature,
                ]
            );
        } catch (\Throwable $e) {
            Log::error('Espay checkstatus gagal: ' . $e->getMessage(), ['order_id' => $orderId]);
            return null;
        }

        if (! $response->successful()) {
            Log::error('Espay checkstatus HTTP ' . $response->status(), ['order_id' => $orderId]);
            return null;
        }

        $body = $response->json();
        if (($body['error_code'] ?? null) !== '0000') {
            Log::warning('Espay checkstatus error_code != 0000.', [
                'order_id' => $orderId,
                'error_code' => $body['error_code'] ?? null,
            ]);
            return null;
        }

        return $body['tx_status'] ?? null;
    }
}
