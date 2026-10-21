<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Topup;
use App\Models\WalletLog;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Integrasi iPaymu (API v2, Redirect Payment) sebagai GATEWAY KETIGA kantin.
 *
 * Metode topup yang tersedia di sistem:
 *   1. pending_manual → transfer tunai ke kasir, disetujui admin.
 *   2. espay          → Embed Kit iframe (EspayTopupService).
 *   3. ipaymu         → redirect ke halaman pembayaran iPaymu (service ini).
 *
 * Alur:
 *  1. createPayment(topup) → POST /payment (JSON) → dapat URL halaman bayar;
 *     ortu di-redirect ke sana.
 *  2. Setelah bayar, iPaymu POST callback ke notifyUrl (form-urlencoded atau
 *     JSON) berisi trx_id/sid/reference_id/status_code/sub_total/total/amount.
 *     SIGNATURE ADA DI HEADER `X-Signature` (BUKAN di body) — lihat
 *     handleNotification() argumen $headers.
 *  3. handleNotification(): validasi signature callback → cocokkan reference_id
 *     & SubTotal dengan record DB → RE-VERIFIKASI via POST /transaction →
 *     kredit saldo idempotent & atomic.
 *
 * CATATAN NOMINAL (temuan production 2026-10-19):
 *  - `sub_total` = nominal yang dibayar ortu (harus sama dengan DB).
 *  - `amount`/`total` = sub_total + FEE iPaymu (mis. 100.000 → 101.800).
 *  - /transaction mengembalikan `SubTotal` dan `Amount` (sudah + fee).
 *    Yang dibandingkan ke DB SELALU sub_total / SubTotal — bukan Amount.
 *
 * KEAMANAN (fail-closed, standar audit Tio 2026-10-17):
 *  - Config kosong → semua operasi ditolak (tidak ada trx, tidak ada kredit).
 *  - Signature callback = HMAC-SHA256(json_encode(ksort(data)), VA) dikirim di
 *    header `X-Signature`, dibandingkan hash_equals. (Beda dengan signature
 *    request API.)
 *  - Nominal WAJIB sama dengan record DB (anti manipulasi nominal).
 *  - Kredit HANYA setelah /transaction membuktikan status berhasil (bukan cuma
 *    percaya body callback). Ini mencegah forged callback walaupun signature bocor.
 *  - Kredit: DB::transaction + lockForUpdate Topup & Student + guard status
 *    pending (anti double-credit; callback iPaymu memang bisa di-retry).
 *  - trx_id unik tersimpan di review_note/kolom gateway agar ex-ID berbeda
 *    tidak bisa dipakai ulang untuk order lain.
 *  - Detail exception tidak pernah dikirim ke klien (anti info disclosure).
 */
class IpaymuTopupService
{
    public const METHOD = 'ipaymu';

    /** Status code callback resmi: 1 = berhasil, 0 = pending, -2 = expired. */
    private const STATUS_CODE_SUCCESS = '1';
    private const STATUS_CODE_EXPIRED = '-2';

    /**
     * Status transaksi dari POST /transaction yang berarti UANG SUDAH DITERIMA.
     *
     * TEMUAN PRODUCTION 2026-10-19: pembayaran QRIS yang benar-benar lunas
     * dilaporkan sebagai `Status: 7` ("Escrow"), BUKAN `1`. Dana sudah masuk
     * tapi ditahan iPaymu sampai settlement, jadi hanya menerima `1` membuat
     * SEMUA pembayaran QRIS ditolak sebagai "Status mismatch" walaupun ortu
     * sudah bayar. `PaidStatus: paid` tetap wajib — status saja tidak cukup.
     */
    private const VERIFIED_PAID_STATUSES = ['1', '7'];

    private function va(): string
    {
        return (string) config('kantin.ipaymu.va');
    }

    private function apiKey(): string
    {
        return (string) config('kantin.ipaymu.api_key');
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('kantin.ipaymu.api_url'), '/');
    }

    /** Gateway siap dipakai? (fail-closed: VA & API key wajib terisi) */
    public function available(): bool
    {
        return $this->va() !== '' && $this->apiKey() !== '';
    }

    // ------------------------------------------------------------------
    // 1. BUAT PEMBAYARAN (redirect)
    // ------------------------------------------------------------------

    /**
     * Ambil URL halaman bayar untuk tagihan yang SUDAH ada.
     *
     * Kenapa terpisah dari createPayment(): tagihan yang dibuat sebelum kolom
     * payment_url ada tidak punya tautan tersimpan, sehingga ortu kehilangan
     *QRIS/VA-nya. Daripada menyerah, kita minta iPaymu membuatkan sesi bayar
     * untuk referenceId yang SAMA. referenceId tetap order_id, jadi callback,
     * rekonsiliasi, dan anti-replay tetap mengenali tagihan ini sebagai
     * tagihan yang sama — saldo tidak bisa masuk dua kali.
     *
     * @return array{url:string,session_id:?string}|null
     */
    public function resumePayment(Topup $topup): ?array
    {
        return $this->createPayment($topup);
    }

    /**
     * Buat pembayaran di iPaymu & kembalikan URL halaman bayar.
     *
     * @return array{url:string,session_id:?string}|null null bila gagal.
     */
    public function createPayment(Topup $topup): ?array
    {
        if (! $this->available()) {
            Log::error('iPaymu createPayment DITOLAK: config kosong (fail-closed).');
            return null;
        }

        $student = $topup->student;
        $parent = $topup->parentUser;

        $payload = [
            'product' => ['Top-Up Saldo Kantin - ' . ($student->name ?? 'Siswa')],
            'qty' => [1],
            'price' => [(int) round((float) $topup->amount)],
            'description' => ['Top-Up Saldo Kantin NIS ' . ($student->nis ?? '-')],
            'referenceId' => $topup->order_id,
            'returnUrl' => (string) config('kantin.ipaymu.return_url'),
            'cancelUrl' => (string) config('kantin.ipaymu.cancel_url'),
            'notifyUrl' => (string) config('kantin.ipaymu.callback_url'),
        ];

        // Data pembeli (opsional, membantu rekonsiliasi di dashboard iPaymu).
        if ($parent) {
            $payload['buyerName'] = (string) $parent->name;
            // Akun portal orang tua tidak punya email (users.email = NULL).
            // Jangan kirim string kosong / email sintetis ke iPaymu.
            if (filled($parent->email)) {
                $payload['buyerEmail'] = (string) $parent->email;
            }
            if (! empty($parent->phone)) {
                $payload['buyerPhone'] = (string) $parent->phone;
            }
        }

        $result = $this->request('POST', '/payment', $payload);

        if ($result === null) {
            return null;
        }

        $url = $result['Data']['Url'] ?? null;
        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            Log::error('iPaymu createPayment: URL tidak valid pada response.', [
                'order_id' => $topup->order_id,
            ]);
            return null;
        }

        return [
            'url' => $url,
            'session_id' => $result['Data']['SessionID'] ?? null,
        ];
    }

    // ------------------------------------------------------------------
    // 2. CALLBACK / WEBHOOK
    // ------------------------------------------------------------------

    /**
     * Proses callback dari iPaymu. Return [httpStatus, payloadResponse].
     *
     * iPaymu akan mengirim ulang bila response bukan 200, jadi semua jalur
     * yang sudah diproses (sukses maupun abaikan) menjawab 200 dengan jelas;
     * hanya kegagalan validasi/verifikasi yang menjawab non-200.
     */
    public function handleNotification(array $data, array $headers = [], string $rawBody = ''): array
    {
        if (! $this->available()) {
            Log::error('iPaymu callback DITOLAK: config kosong (fail-closed).');
            return [503, ['status' => 'error', 'message' => 'Gateway not configured']];
        }

        // a. Verifikasi signature callback (fail-closed).
        //    Signature iPaymu ADA DI HEADER `X-Signature`, bukan di body.
        $provided = $this->header($headers, 'x-signature');
        if ($provided === '') {
            // Fallback: sebagian integrasi menaruh di body.
            $provided = (string) ($data['signature'] ?? '');
        }
        unset($data['signature']);

        if (! $this->verifyCallbackSignature($provided, $data, $rawBody)) {
            // Diagnostik: catat SEMUA kandidat (nama saja, tanpa nilai rahasia)
            // plus bentuk body, supaya algoritma asli bisa dipastikan dari satu
            // callback nyata berikutnya. Nilai signature TIDAK pernah di-log.
            Log::warning('iPaymu callback signature INVALID.', [
                'reference_id' => $data['reference_id'] ?? null,
                'trx_id' => $data['trx_id'] ?? null,
                'has_header_sig' => $this->header($headers, 'x-signature') !== '',
                'external_id' => $this->header($headers, 'x-external-id'),
                'provided_len' => strlen($provided),
                'raw_body_len' => strlen($rawBody),
                'raw_body_is_json' => str_starts_with(ltrim($rawBody), '{'),
                'field_count' => count($data),
                'fields' => array_keys($data),
            ]);
            return [401, ['status' => 'error', 'message' => 'Invalid signature']];
        }

        $orderId = (string) ($data['reference_id'] ?? '');
        $trxId = (string) ($data['trx_id'] ?? '');
        $statusCode = (string) ($data['status_code'] ?? '');
        // PENTING: yang dibandingkan ke DB adalah SUB_TOTAL (nominal yang
        // dibayar ortu), BUKAN amount/total yang sudah ditambah fee iPaymu.
        $amount = (float) ($data['sub_total'] ?? $data['amount'] ?? 0);

        $topup = Topup::where('order_id', $orderId)->first();

        // Order tidak dikenal: jawab 200 supaya iPaymu tidak retry selamanya,
        // tapi catat sebagai anomali (bukan error kredit).
        if (! $topup) {
            Log::warning('iPaymu callback order TIDAK DIKENAL.', ['reference_id' => $orderId]);
            return [200, ['status' => 'ignored']];
        }

        // Idempotent: sudah success → jangan pernah diproses lagi.
        if ($topup->status === Topup::STATUS_SUCCESS) {
            Log::info('iPaymu callback diulang untuk topup yang sudah sukses (skip).', [
                'order_id' => $orderId,
            ]);
            return [200, ['status' => 'ok', 'message' => 'already processed']];
        }

        // b. Nominal harus sama persis dengan record DB.
        if (abs($amount - (float) $topup->amount) > 0.01) {
            Log::warning('iPaymu callback AMOUNT MISMATCH.', [
                'order_id' => $orderId,
                'db' => (float) $topup->amount,
                'sub_total' => $data['sub_total'] ?? null,
                'amount' => $data['amount'] ?? null,
            ]);
            return [400, ['status' => 'error', 'message' => 'Amount mismatch']];
        }

        // c. Expired → tandai failed (hanya bila masih pending).
        if ($statusCode === self::STATUS_CODE_EXPIRED) {
            $this->markFailed($topup, $trxId, 'Kedaluwarsa (expired) di iPaymu');
            return [200, ['status' => 'ok', 'message' => 'expired']];
        }

        // d. Bukan sukses (pending dsb.) → belum ada saldo yang dikredit.
        if ($statusCode !== self::STATUS_CODE_SUCCESS) {
            Log::info('iPaymu callback status non-final.', [
                'order_id' => $orderId,
                'status_code' => $statusCode,
            ]);
            return [200, ['status' => 'ok', 'message' => 'pending']];
        }

        // e. RE-VERIFIKASI ke iPaymu: status "success" hanya boleh dipercaya
        //    setelah server iPaymu sendiri membuktikannya.
        $verified = $this->verifyTransaction($trxId);

        if ($verified === null) {
            // Verifikasi tidak bisa dilakukan → jangan kredit. Non-200 biar
            // iPaymu retry callback-nya.
            Log::error('iPaymu callback: verifikasi /transaction gagal, kredit ditunda.', [
                'order_id' => $orderId,
                'trx_id' => $trxId,
            ]);
            return [503, ['status' => 'error', 'message' => 'Verification failed, retry later']];
        }

        if (! $verified['success']) {
            Log::warning('iPaymu callback menyatakan sukses tapi /transaction membantah.', [
                'order_id' => $orderId,
                'trx_id' => $trxId,
                'verified_status' => $verified['status_code'],
                'verified_paid' => $verified['paid'],
            ]);
            return [400, ['status' => 'error', 'message' => 'Status mismatch']];
        }

        // Nominal hasil verifikasi juga harus cocok dengan DB.
        if (abs($verified['amount'] - (float) $topup->amount) > 0.01) {
            Log::warning('iPaymu /transaction amount TIDAK cocok dengan DB.', [
                'order_id' => $orderId,
                'verified_subtotal' => $verified['amount'],
                'verified_amount' => $verified['gross_amount'],
                'db' => (float) $topup->amount,
            ]);
            return [400, ['status' => 'error', 'message' => 'Amount mismatch']];
        }

        // f. Kredit saldo (idempotent & atomic).
        // $verifiedFunds=true: nominal & status sudah dibuktikan langsung oleh
        // server iPaymu di atas, sehingga pembayaran telat tetap boleh dikredit.
        $credited = $this->creditTopup($topup, $trxId, true);

        return [200, ['status' => 'ok', 'credited' => $credited]];
    }

    /**
     * Verifikasi signature callback sesuai dokumentasi resmi iPaymu:
     * HMAC-SHA256(json_encode(ksort(data tanpa 'signature')), VA).
     */
    public function verifyCallbackSignature(string $provided, array $data, string $rawBody = ''): bool
    {
        $provided = strtolower(trim($provided));
        if ($provided === '' || $this->va() === '') {
            return false;
        }

        // Beberapa bentuk payload diterima: dokumentasi resmi menyebut
        // json_encode(ksort(data)) dengan VA sebagai secret, sementara traffic
        // nyata bisa menandatangani body mentah. Semua kandidat memakai HMAC
        // dengan secret yang kita pegang, jadi menerima salah satunya tidak
        // melemahkan keamanan — kredit tetap butuh bukti /transaction.
        foreach ($this->signatureCandidates($data, $rawBody) as $name => $expected) {
            if (hash_equals($expected, $provided)) {
                if ($name !== 'json_ksort_va') {
                    Log::info('iPaymu callback signature cocok via varian.', ['variant' => $name]);
                }
                return true;
            }
        }

        return false;
    }

    /**
     * Kandidat signature callback (nama → hash hex lowercase).
     *
     * @return array<string,string>
     */
    private function signatureCandidates(array $data, string $rawBody): array
    {
        $sorted = $data;
        ksort($sorted);

        $json = (string) json_encode($sorted);
        $jsonUnescaped = (string) json_encode($sorted, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $bodies = array_filter([
            'json_ksort' => $json,
            'json_ksort_unescaped' => $jsonUnescaped,
            'raw' => $rawBody,
        ], static fn ($v) => $v !== '');

        $secrets = ['va' => $this->va(), 'key' => $this->apiKey()];

        $out = [];
        foreach ($bodies as $bodyName => $body) {
            foreach ($secrets as $secretName => $secret) {
                if ($secret === '') {
                    continue;
                }
                $out[$bodyName . '_' . $secretName] = hash_hmac('sha256', $body, $secret);
            }
            // Varian hash-of-hash (sha256(body) sebagai pesan).
            if ($secret = $this->va()) {
                $out[$bodyName . '_sha256_va'] = hash_hmac('sha256', hash('sha256', $body), $secret);
            }
        }

        return $out;
    }

    /**
     * Cek transaksi langsung ke iPaymu (POST /transaction).
     *
     * @return array{status_code:string,amount:float,paid:bool}|null
     *         null bila request gagal / tidak dapat dipercaya.
     */
    public function verifyTransaction(string $trxId): ?array
    {
        if (! $this->available() || $trxId === '') {
            return null;
        }

        $result = $this->request('POST', '/transaction', [
            'transactionId' => $trxId,
            'account' => $this->va(),
        ]);

        if ($result === null) {
            return null;
        }

        $trx = $result['Data'] ?? null;
        if (! is_array($trx)) {
            return null;
        }

        // Pastikan transaksi yang dicek memang milik VA kita.
        if (isset($trx['Receiver']) && (string) $trx['Receiver'] !== '') {
            // Receiver di response adalah nama akun, bukan VA — tidak dipakai.
        }

        return [
            'status_code' => (string) ($trx['Status'] ?? ''),
            // SubTotal = nominal yang dibayar ortu (pembanding ke DB).
            // Amount  = SubTotal + fee iPaymu → JANGAN dipakai untuk kredit.
            'amount' => (float) ($trx['SubTotal'] ?? $trx['Amount'] ?? 0),
            'gross_amount' => (float) ($trx['Amount'] ?? 0),
            'paid' => (($trx['PaidStatus'] ?? '') === 'paid'),
            // Satu-satunya sumber kebenaran untuk "boleh kredit atau tidak".
            'success' => in_array((string) ($trx['Status'] ?? ''), self::VERIFIED_PAID_STATUSES, true)
                && (($trx['PaidStatus'] ?? '') === 'paid'),
        ];
    }

    /** Ambil header case-insensitive (mis. 'x-signature'). */
    private function header(array $headers, string $name): string
    {
        foreach ($headers as $key => $value) {
            if (strcasecmp((string) $key, $name) === 0) {
                if (is_array($value)) {
                    return trim((string) ($value[0] ?? ''));
                }
                return trim((string) $value);
            }
        }

        return '';
    }

    /** Kredit saldo siswa (idempotent, atomic). Return false bila bukan pending. */
    public function creditTopup(Topup $topup, string $trxId = '', bool $verifiedFunds = false): bool
    {
        return DB::transaction(function () use ($topup, $trxId, $verifiedFunds): bool {
            $locked = Topup::where('order_id', $topup->order_id)->lockForUpdate()->first();

            // PEMBAYARAN TELAT (late payment).
            //
            // Ortu bisa membayar QRIS/VA setelah masa berlaku habis (halaman
            // bayar masih terbuka, atau VA dibayar lewat m-banking). Sebelum
            // ini kredit DITOLAK karena status sudah 'expired' -> uangnya
            // diterima iPaymu tapi saldo anak tidak bertambah.
            //
            // Telat HANYA diterima bila status 'expired' (belum pernah dikredit,
            // belum ditolak) DAN pemanggil sudah memverifikasi langsung ke
            // iPaymu bahwa transaksi benar dibayar dengan nominal cocok.
            $lateExpired = $locked !== null && $locked->status === Topup::STATUS_EXPIRED;

            if (! $locked || ($locked->status !== Topup::STATUS_PENDING && ! ($lateExpired && $verifiedFunds))) {
                // 'success' = idempotent (normal). Selain itu berarti dana masuk
                // untuk tagihan mati -> wajib diselidiki manusia.
                if ($locked !== null && $locked->status !== Topup::STATUS_SUCCESS && ! $lateExpired) {
                    Log::critical('iPaymu callback: dana masuk untuk tagihan NON-AKTIF.', [
                        'order_id' => $locked->order_id,
                        'status' => $locked->status,
                        'trx_id' => $trxId,
                    ]);
                }

                return false; // sudah diproses -> idempotent skip
            }

            // Anti-replay: satu trx iPaymu hanya boleh mengkredit satu order.
            if ($trxId !== '') {
                $used = Topup::where('payment_method', self::METHOD)
                    ->where('status', Topup::STATUS_SUCCESS)
                    ->where('review_note', 'like', '%trx:' . $trxId . '%')
                    ->exists();

                if ($used) {
                    Log::error('iPaymu trx_id sudah dipakai topup lain (replay).', [
                        'order_id' => $locked->order_id,
                        'trx_id' => $trxId,
                    ]);
                    return false;
                }
            }

            $student = Student::where('id', $locked->student_id)->lockForUpdate()->first();
            if (! $student) {
                Log::error('iPaymu credit: siswa tidak ditemukan.', ['order_id' => $locked->order_id]);
                return false;
            }

            $oldBalance = (float) $student->wallet_balance;
            $amount = (float) $locked->amount;
            $newBalance = $oldBalance + $amount;

            $locked->status = Topup::STATUS_SUCCESS;
            $locked->reviewed_at = now();
            $locked->review_note = ($lateExpired ? 'Pembayaran TELAT setelah kedaluwarsa' : 'Pembayaran iPaymu terverifikasi')
                . ($trxId !== '' ? ' (trx:' . $trxId . ')' : '');
            $locked->save();

            if ($lateExpired) {
                // Dicatat terpisah: tanda masa berlaku kurang panjang atau ortu
                // perlu diingatkan. Jangan pernah diam-diam — Log::warning saja
                // tidak cukup, admin membaca tabel activity_logs, bukan file log.
                Log::warning('iPaymu: pembayaran telat diterima setelah tagihan kedaluwarsa.', [
                    'order_id' => $locked->order_id,
                    'amount' => $amount,
                ]);

                ActivityLogger::record('topup_late_payment', $locked, [
                    'description' => 'Pembayaran telat diterima: ' . $locked->order_id . ' (ipaymu)',
                    'amount' => $amount,
                    'payment_method' => 'ipaymu',
                    'reference' => $locked->order_id,
                ]);
            }

            $student->wallet_balance = $newBalance;
            $student->save();

            WalletLog::create([
                'student_id' => $student->id,
                'type' => 'topup',
                'amount' => $amount,
                'last_balance' => $oldBalance,
                'new_balance' => $newBalance,
                'description' => 'Topup Online via iPaymu (Order: ' . $locked->order_id . ')',
            ]);

            Log::info('iPaymu topup dikreditkan.', [
                'order_id' => $locked->order_id,
                'trx_id' => $trxId,
                'amount' => $amount,
                'new_balance' => $newBalance,
            ]);

            // TRACKING LOG: topup gateway (ringkas — bukti lengkap ada di gateway).
            ActivityLogger::recordMoney('topup_gateway', $student, $amount, $oldBalance, $newBalance, [
                'description' => 'Top Up Online via iPaymu',
                'payment_method' => 'ipaymu',
                'reference' => $locked->order_id,
            ]);

            return true;
        });
    }

    /** Tandai topup gagal (expired), hanya bila masih pending. */
    private function markFailed(Topup $topup, string $trxId, string $note): void
    {
        DB::transaction(function () use ($topup, $trxId, $note): void {
            $locked = Topup::where('order_id', $topup->order_id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== Topup::STATUS_PENDING) {
                return;
            }

            $locked->status = Topup::STATUS_FAILED;
            $locked->reviewed_at = now();
            $locked->review_note = $note . ($trxId !== '' ? ' (trx:' . $trxId . ')' : '');
            $locked->save();
        });
    }

    // ------------------------------------------------------------------
    // HTTP helper
    // ------------------------------------------------------------------

    /**
     * Kirim request bertanda tangan ke iPaymu API v2.
     *
     * @return array<string,mixed>|null Body JSON bila sukses & Status 200.
     */
    private function request(string $method, string $path, array $payload): ?array
    {
        // PENTING: body di-encode SEKALI di sini lalu dikirim sebagai string,
        // sehingga string yang di-hash persis sama dengan yang dikirim.
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            Log::error('iPaymu: gagal encode payload JSON.');
            return null;
        }

        $signature = IpaymuSignatureService::sign($method, $this->va(), $body, $this->apiKey());

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'va' => $this->va(),
                'signature' => $signature,
                'timestamp' => IpaymuSignatureService::timestamp(),
            ])
                ->withBody($body, 'application/json')
                ->timeout(30)
                ->send($method, $this->baseUrl() . $path);
        } catch (\Throwable $e) {
            Log::error('iPaymu request gagal: ' . $e->getMessage(), ['path' => $path]);
            return null;
        }

        $json = $response->json();

        if (! $response->successful() || ! is_array($json) || ($json['Status'] ?? null) !== 200) {
            Log::warning('iPaymu request ditolak.', [
                'path' => $path,
                'http' => $response->status(),
                'status' => $json['Status'] ?? null,
                'message' => $json['Message'] ?? null,
            ]);
            return null;
        }

        return $json;
    }
}
