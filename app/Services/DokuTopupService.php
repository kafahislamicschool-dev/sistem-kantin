<?php

namespace App\Services;

use App\Contracts\TopupGateway;
use App\Models\Student;
use App\Models\Topup;
use App\Models\WalletLog;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Integrasi DOKU Checkout (non-SNAP) sebagai gateway online KEDUA kantin,
 *
 * Alur uang:
 *  1. createPayment(topup) → POST /checkout/v1/payment → `response.payment.url`;
 *     ortu di-redirect ke halaman bayar DOKU.
 *  2. Setelah ortu bayar, DOKU POST HTTP notification ke
 *     /api/topup/doku/notification (Client-Id, Request-Id, Request-Timestamp,
 *     Signature di header).
 *  3. handleNotification():
 *       a. Client-Id harus milik kita (bila dikirim),
 *       b. Signature header diverifikasi (HMAC-SHA256, pertahanan lapis 1),
 *       c. `order.invoice_number` harus menunjuk tagihan doku yang masih pending,
 *       d. RE-VERIFIKASI ke Check Status API
 *          (GET /orders/v1/status/{invoice_number}) — nominal, status, dan
 *          invoice dibuktikan server DOKU, BUKAN body notification,
 *       e. kredit saldo idempotent & atomic.
 *
 * KEAMANAN (fail-closed):
 *  - Config kosong → semua operasi ditolak (tidak ada trx, tidak ada kredit).
 *  - Body notification TIDAK PERNAH dipercaya untuk soal uang. Signature hanya
 *    menyaring pengirim; keputusan kredit selalu dari Check Status API yang
 *    kita panggil sendiri dengan kredensial kita. Penyerang yang bisa memalsukan
 *    callback tetap tidak bisa mengkredit karena DOKU akan menjawab PENDING.
 *  - Nominal WAJIB sama dengan record DB (anti manipulasi nominal).
 *  - invoice_number = order_id kita (unik), sehingga satu tagihan hanya bisa
 *    dikredit sekali; guard status menutup replay ke tagihan yang sama.
 *  - Detail exception tidak pernah dikirim ke klien (anti info disclosure).
 *
 * CATATAN STATUS (2026-11-07): sandbox DOKU sedang error, jadi integrasi ini
 * BELUM diuji end-to-end. Semua jalur gagal dibuat menutup (fail-closed).
 */
class DokuTopupService implements TopupGateway
{
    public const METHOD = 'doku';

    /**
     * Nama metode menurut kontrak TopupGateway.
     *
     * Sengaja mengembalikan konstanta yang sama dengan METHOD supaya
     * PaymentMethod::DOKU, validasi lama, dan data di kolom
     * topups.payment_method tetap konsisten. Jangan diubah tanpa migrasi data.
     */
    public static function method(): string
    {
        return self::METHOD;
    }

    /** Status transaksi DOKU yang berarti UANG SUDAH DITERIMA. */
    private const STATUS_SUCCESS = 'SUCCESS';

    /** Status yang berarti belum ada uang (tidak ada aksi, tunggu notification). */
    private const STATUS_PENDING = 'PENDING';

    /** Perbandingan nominal: toleransi pembulatan rupiah penuh. */
    private const AMOUNT_EPSILON = 0.01;

    /** Path Checkout (dipakai juga sebagai Request-Target signature). */
    private const CHECKOUT_PATH = '/checkout/v1/payment';

    /** Path Check Status (GET → TANPA komponen Digest). */
    private const STATUS_PATH = '/orders/v1/status/';

    // ------------------------------------------------------------------
    // KONFIGURASI (fail-closed)
    // ------------------------------------------------------------------

    public function available(): bool
    {
        return $this->clientId() !== '' && $this->secretKey() !== '';
    }

    private function clientId(): string
    {
        return trim((string) config('kantin.doku.client_id'));
    }

    private function secretKey(): string
    {
        return trim((string) config('kantin.doku.secret_key'));
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('kantin.doku.base_url', 'https://api.doku.com'), '/');
    }

    private function verifySignatureEnabled(): bool
    {
        return (bool) config('kantin.doku.verify_signature', true);
    }

    // ------------------------------------------------------------------
    // 0. SIGNATURE (non-SNAP)
    // ------------------------------------------------------------------

    /**
     * Digest = BASE64(SHA256(body mentah)).
     *
     * PENTING: yang di-hash adalah body yang BENAR-BENAR dikirim, byte per byte.
     * Karena itu body di-encode sekali lalu string hasilnya dipakai untuk
     * Digest DAN untuk request — jangan encode dua kali (json_encode bisa
     * menghasilkan urutan/escape berbeda dan signature langsung ditolak).
     */
    public function digest(string $rawBody): string
    {
        return base64_encode(hash('sha256', $rawBody, true));
    }

    /**
     * Bangun nilai header `Signature`.
     *
     * Komponen (urutan wajib, dipisah "\n"):
     *   Client-Id:{id}
     *   Request-Id:{id}
     *   Request-Timestamp:{ISO8601 UTC}
     *   Request-Target:{path tanpa query}
     *   Digest:{base64}          ← HANYA untuk POST/PUT dengan body
     *
     * Untuk GET/DELETE komponen Digest TIDAK disertakan (dokumentasi DOKU:
     * "For GET Method, you don't need to generate a Digest").
     */
    public function signature(string $requestId, string $timestamp, string $target, ?string $digest = null): string
    {
        $component = 'Client-Id:' . $this->clientId() . "\n"
            . 'Request-Id:' . $requestId . "\n"
            . 'Request-Timestamp:' . $timestamp . "\n"
            . 'Request-Target:' . $target;

        if ($digest !== null && $digest !== '') {
            $component .= "\n" . 'Digest:' . $digest;
        }

        $raw = hash_hmac('sha256', $component, $this->secretKey(), true);

        return 'HMACSHA256=' . base64_encode($raw);
    }

    /** Timestamp DOKU: ISO8601 UTC+0, contoh 2020-11-18T08:45:42Z. */
    private function timestamp(): string
    {
        return now()->utc()->format('Y-m-d\TH:i:s\Z');
    }

    // ------------------------------------------------------------------
    // 1. BUAT PEMBAYARAN (redirect)
    // ------------------------------------------------------------------

    /**
     * Ambil URL checkout untuk tagihan yang SUDAH ada (tombol "Lanjutkan
     * Pembayaran"). invoice_number tetap order_id yang sama, sehingga
     * notification & anti-replay mengenali tagihan ini — saldo tidak bisa
     * masuk dua kali.
     *
     * @return array{url:string,session_id:?string}|null
     */
    public function resumePayment(Topup $topup): ?array
    {
        return $this->createPayment($topup);
    }

    /**
     * Buat sesi bayar DOKU & kembalikan URL checkout.
     *
     * @return array{url:string,session_id:?string,request_id:?string}|null null bila gagal.
     */
    public function createPayment(Topup $topup): ?array
    {
        if (! $this->available()) {
            Log::error('Doku createPayment DITOLAK: config kosong (fail-closed).');
            return null;
        }

        $amount = (int) round((float) $topup->amount);

        // order.amount wajib IDR tanpa desimal, maksimum 12 digit.
        if ($amount < 10000 || $amount > 999999999999) {
            Log::error('Doku createPayment DITOLAK: nominal di luar batas DOKU.', [
                'order_id' => $topup->order_id,
                'amount' => $amount,
            ]);
            return null;
        }

        $student = $topup->student;

        $body = [
            'order' => [
                'amount' => $amount,
                // invoice_number = order_id kita (<= 20 karakter, jauh di bawah
                // batas 64 / 30 untuk channel kartu kredit, dan tanpa simbol).
                'invoice_number' => (string) $topup->order_id,
                'currency' => 'IDR',
                // Browser user diarahkan pulang ke halaman web riwayat,
                // BUKAN ke endpoint webhook API (callback_url adalah redirect,
                // bukan notification — notification dikirim server-ke-server).
                'callback_url' => (string) config('kantin.doku.redirect_url'),
                'callback_url_cancel' => (string) config('kantin.doku.cancel_url'),
                'callback_url_result' => (string) config('kantin.doku.redirect_url'),
            ],
            'payment' => [
                // Masa hidup HALAMAN BAYAR (menit), default DOKU 60.
                'payment_due_date' => max(1, (int) config('kantin.doku.payment_due_minutes', 60)),
                'type' => 'SALE',
            ],
        ];

        // Paksa arah notifikasi Checkout ke endpoint kita, tanpa bergantung
        // pada setelan Notification URL per bank di Back Office DOKU.
        // Tanpa ini, Checkout memakai setelan merchant/bank yang tidak dapat
        // kita pastikan — dan callback yang tidak datang berarti pembayaran
        // sah tidak pernah masuk saldo.
        $callbackUrl = (string) config('kantin.doku.callback_url');

        if ($callbackUrl !== '') {
            $body['additional_info'] = [
                'override_notification_url' => $callbackUrl,
            ];
        }

        if ($student) {
            $body['order']['line_items'] = [[
                'id' => (string) $topup->order_id,
                'name' => 'Top Up Saldo Kantin - ' . mb_substr((string) $student->name, 0, 50),
                'quantity' => 1,
                'price' => $amount,
                'url' => (string) config('kantin.doku.redirect_url'),
            ]];
        }

        $checkoutRequestId = null;
        $result = $this->postJson(self::CHECKOUT_PATH, $body, $checkoutRequestId);

        if ($result === null) {
            return null;
        }

        // Respons sukses DOKU: { message: ["SUCCESS"], response: { payment: { url }, order: { session_id } } }
        $payment = $result['response']['payment'] ?? null;
        $url = is_array($payment) ? ($payment['url'] ?? null) : null;

        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            Log::error('Doku createPayment: response.payment.url tidak ada/tidak valid.', [
                'order_id' => $topup->order_id,
                'message' => $result['message'] ?? null,
            ]);
            return null;
        }

        $sessionId = $result['response']['order']['session_id'] ?? null;

        return [
            'url' => $url,
            'session_id' => is_string($sessionId) && $sessionId !== '' ? $sessionId : null,
            // WAJIB disimpan: satu-satunya kunci yang diterima Check Status DOKU.
            'request_id' => is_string($checkoutRequestId) && $checkoutRequestId !== '' ? $checkoutRequestId : null,
        ];
    }

    // ------------------------------------------------------------------
    // 2. CALLBACK / HTTP NOTIFICATION
    // ------------------------------------------------------------------

    /**
     * Proses HTTP notification dari DOKU. Return [httpStatus, payloadResponse].
     *
     * Semua jalur yang sudah diproses (sukses maupun tidak relevan) menjawab
     * 200 supaya DOKU tidak mengirim ulang tanpa akhir. Yang menjawab non-2xx
     * hanya kegagalan yang MEMANG layak di-retry (config kosong / gangguan
     * Check Status).
     *
     * @param  array<string,mixed>  $data
     * @param  array<string,mixed>  $headers
     */
    public function handleNotification(array $data, array $headers = [], string $rawBody = ''): array
    {
        if (! $this->available()) {
            Log::error('Doku notification DITOLAK: config kosong (fail-closed).');
            return [503, ['status' => 'error', 'message' => 'Gateway not configured']];
        }

        $headers = $this->normalizeHeaders($headers);

        // a. Client-Id harus milik kita. Legit DOKU SELALU mengirim Client-Id
        //    milik merchant penerima, jadi ketidakcocokan = bukan untuk kita.
        $clientId = trim((string) ($headers['client-id'] ?? ''));
        if ($clientId !== '' && ! hash_equals($this->clientId(), $clientId)) {
            Log::warning('Doku notification DITOLAK: Client-Id bukan milik merchant ini.', [
                'client_id' => $clientId,
                'ip' => request()->ip(),
            ]);
            return [401, ['status' => 'error', 'message' => 'Invalid client']];
        }

        // b. Signature header (lapis 1). Bila tidak cocok, JANGAN kredit.
        //    Catatan: format Request-Target pada notifikasi tidak dipublikasikan
        //    secara eksplisit, jadi beberapa bentuk kandidat diuji. Bila semua
        //    gagal dan verifikasi dimatikan lewat config, Check Status tetap
        //    menjadi penentu uang (tidak ada risiko kredit palsu).
        $signatureOk = $this->verifyNotificationSignature($headers, $rawBody);

        if (! $signatureOk) {
            if ($this->verifySignatureEnabled()) {
                Log::warning('Doku notification DITOLAK: signature tidak cocok.', [
                    'ip' => request()->ip(),
                    'request_id' => $headers['request-id'] ?? null,
                ]);
                return [401, ['status' => 'error', 'message' => 'Invalid signature']];
            }

            Log::warning('Doku notification: signature tidak cocok, verifikasi signature dimatikan — lanjut ke Check Status.', [
                'request_id' => $headers['request-id'] ?? null,
            ]);
        }

        $invoiceNumber = trim((string) ($data['order']['invoice_number'] ?? ''));
        $status = strtoupper((string) ($data['transaction']['status'] ?? ''));

        if ($invoiceNumber === '') {
            Log::warning('Doku notification tanpa order.invoice_number — diabaikan.');
            return [200, ['status' => 'ignored', 'message' => 'Missing invoice_number']];
        }

        $topup = Topup::where('order_id', $invoiceNumber)
            ->where('payment_method', self::METHOD)
            ->first();

        if (! $topup) {
            Log::warning('Doku notification untuk order tak dikenal — diabaikan.', [
                'invoice_number' => $invoiceNumber,
                'status' => $status,
            ]);
            return [200, ['status' => 'ignored', 'message' => 'Unknown invoice']];
        }

        // c. Belum dibayar → tidak ada aksi (DOKU akan mengirim lagi).
        if ($status === self::STATUS_PENDING || $status === '') {
            return [200, ['status' => 'pending']];
        }

        if ($status !== self::STATUS_SUCCESS) {
            Log::info('Doku notification status non-sukses — tidak ada kredit.', [
                'order_id' => $topup->order_id,
                'status' => $status,
            ]);
            return [200, ['status' => 'ok', 'credited' => false]];
        }

        // d. RE-VERIFIKASI ke Check Status API. Ini bukti sebenarnya — body
        //    notification tidak pernah dipercaya untuk soal uang.
        // Kunci kedua = Request-Id yang tersimpan; invoice_number kita sendiri
        // dibalas 404 oleh DOKU sehingga Request-Id yang biasanya berhasil.
        $verified = $this->verifyTransaction($invoiceNumber, (string) ($topup->gateway_request_id ?? ''));

        if ($verified === null) {
            // Gangguan API / verifikasi gagal → minta DOKU kirim ulang nanti.
            Log::error('Doku notification: re-verifikasi gagal, minta retry.', [
                'order_id' => $topup->order_id,
            ]);
            return [503, ['status' => 'error', 'message' => 'Verification unavailable']];
        }

        if (! $verified['paid']) {
            Log::warning('Doku: notification menyatakan SUCCESS tetapi Check Status tidak.', [
                'order_id' => $topup->order_id,
                'verified_status' => $verified['status'],
            ]);
            return [200, ['status' => 'ok', 'credited' => false]];
        }

        // Invoice yang dibuktikan DOKU harus tagihan ini juga (anti salah-pasang).
        if ($verified['invoice'] !== '' && ! hash_equals((string) $topup->order_id, $verified['invoice'])) {
            Log::error('Doku notification DITOLAK: invoice Check Status tidak cocok dengan DB.', [
                'db' => $topup->order_id,
                'verified' => $verified['invoice'],
            ]);
            return [400, ['status' => 'error', 'message' => 'Invoice mismatch']];
        }

        if (! $this->amountMatches((float) $topup->amount, $verified['amount'])) {
            Log::error('Doku amount TIDAK cocok dengan DB.', [
                'order_id' => $topup->order_id,
                'verified_amount' => $verified['amount'],
                'db' => (float) $topup->amount,
            ]);
            return [400, ['status' => 'error', 'message' => 'Amount mismatch']];
        }

        // e. Kredit saldo (idempotent & atomic).
        //    $verifiedFunds=true: status & nominal sudah dibuktikan server DOKU,
        //    sehingga pembayaran telat (status lokal 'expired') tetap dikredit.
        $trxId = $verified['trx_id'] !== '' ? $verified['trx_id'] : $invoiceNumber;
        $credited = $this->creditTopup($topup, $trxId, true, [
            'channel' => (string) ($verified['channel'] ?? ''),
            'acquirer' => (string) ($verified['acquirer'] ?? ''),
            'va_number' => (string) ($verified['va_number'] ?? ''),
        ]);

        return [200, ['status' => 'ok', 'credited' => $credited]];
    }

    /**
     * Jalur cadangan saat DOKU TIDAK mengirim notification.
     *
     * Masalah nyata (dibuktikan 2026-11-07): Checkout menerima pembayaran dan
     * menampilkan "Payment Successful", Check Status melaporkan SUCCESS, tetapi
     * DOKU tidak pernah POST ke endpoint notifikasi kita — dan
     * `additional_info.override_notification_url` ikut diabaikan. Tanpa jalur
     * cadangan, uang masuk ke DOKU sementara saldo siswa tidak bertambah.
     *
     * Jadi saat ortu kembali dari halaman bayar (atau membuka riwayat), kita
     * tanyakan sendiri ke Check Status untuk tagihan yang masih menunggu.
     *
     * AMAN untuk dijalankan berkali-kali dan berdampingan dengan notification:
     *  - Uang tetap hanya dikredit lewat creditTopup() yang mengunci baris
     *    (lockForUpdate) dan melewati tagihan yang sudah 'success'.
     *  - Invoice hasil Check Status wajib sama dengan order_id kita.
     *  - Nominal hasil Check Status wajib sama dengan nominal di DB.
     *  - Hanya menghubungi jaringan untuk tagihan yang memang belum dibayar.
     *
     * @return bool true bila tagihan ini (atau sebelumnya) sudah terkredit.
     */
    public function syncFromStatus(Topup $topup): bool
    {
        if ($topup->payment_method !== self::METHOD) {
            return false;
        }

        // Sudah lunas: tidak ada yang perlu ditanyakan.
        if ($topup->status === Topup::STATUS_SUCCESS) {
            return true;
        }

        if (! $this->available()) {
            return false;
        }

        // Hanya pending yang boleh dikredit. Status lain (failed/expired) tidak
        // disentuh di sini — pembayaran telat tetap ditangani notification.
        if ($topup->status !== Topup::STATUS_PENDING) {
            return false;
        }

        $verified = $this->verifyTransaction(
            (string) $topup->order_id,
            (string) ($topup->gateway_request_id ?? '')
        );

        if ($verified === null) {
            // 404 / gangguan API = belum ada pembayaran atau DOKU tak menjawab.
            // Bukan kegagalan: cukup tunggu, ortu bisa buka lagi nanti.
            return false;
        }

        if (! $verified['paid']) {
            return false;
        }

        // Anti salah-pasang: invoice dari DOKU harus tagihan ini juga.
        if ($verified['invoice'] !== '' && ! hash_equals((string) $topup->order_id, $verified['invoice'])) {
            Log::error('Doku sync DITOLAK: invoice Check Status tidak cocok dengan DB.', [
                'db' => $topup->order_id,
                'verified' => $verified['invoice'],
            ]);
            return false;
        }

        if (! $this->amountMatches((float) $topup->amount, $verified['amount'])) {
            Log::error('Doku sync DITOLAK: nominal Check Status tidak cocok dengan DB.', [
                'order_id' => $topup->order_id,
                'verified_amount' => $verified['amount'],
                'db' => (float) $topup->amount,
            ]);
            return false;
        }

        Log::info('Doku sync: pembayaran ditemukan lewat Check Status (notification tidak datang).', [
            'order_id' => $topup->order_id,
            'trx_id' => $verified['trx_id'],
            'amount' => $verified['amount'],
        ]);

        $trxId = $verified['trx_id'] !== '' ? $verified['trx_id'] : (string) $topup->order_id;

        return $this->creditTopup($topup, $trxId, true, [
            'channel' => (string) ($verified['channel'] ?? ''),
            'acquirer' => (string) ($verified['acquirer'] ?? ''),
            'va_number' => (string) ($verified['va_number'] ?? ''),
        ]);
    }

    /**
     * Verifikasi header Signature notifikasi DOKU.
     *
     * Dokumentasi DOKU tidak memerinci Request-Target untuk notifikasi, jadi
     * beberapa kandidat yang masuk akal diuji (semuanya harus cocok dengan
     * Client-Id + secret key kita, sehingga tetap tidak bisa dipalsukan tanpa
     * secret):
     *   1. path request yang benar-benar masuk (mis. /api/topup/doku/notification)
     *   2. path dengan prefix "/" dihilangkan
     *   3. dengan Digest dari body mentah, dan tanpa Digest
     *
     * @param  array<string,string>  $headers
     */
    public function verifyNotificationSignature(array $headers, string $rawBody): bool
    {
        $signature = trim((string) ($headers['signature'] ?? ''));
        $requestId = trim((string) ($headers['request-id'] ?? ''));
        $requestTimestamp = trim((string) ($headers['request-timestamp'] ?? ''));

        if ($signature === '' || $requestId === '' || $requestTimestamp === '') {
            return false;
        }

        $signature = preg_replace('/^HMACSHA256=/i', '', $signature) ?? $signature;

        $targets = array_values(array_unique(array_filter([
            trim((string) parse_url((string) config('kantin.doku.callback_url'), PHP_URL_PATH), '/') !== ''
                ? (string) parse_url((string) config('kantin.doku.callback_url'), PHP_URL_PATH)
                : null,
            '/' . ltrim((string) request()->path(), '/'),
        ])));

        $digests = [null];
        if ($rawBody !== '') {
            $digests[] = $this->digest($rawBody);
        }

        foreach ($targets as $target) {
            foreach ($digests as $digest) {
                $expected = $this->signature($requestId, $requestTimestamp, $target, $digest);
                $expected = preg_replace('/^HMACSHA256=/i', '', $expected) ?? $expected;

                if (hash_equals($expected, $signature)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Cek transaksi langsung ke DOKU: GET /orders/v1/status/{kunci}.
     *
     * DOKU menerima `order.invoice_number` ATAU `Request-Id` sebagai kunci.
     * Praktiknya invoice_number kita dibalas 404 `data_not_found`, sehingga
     * Request-Id (UUID yang kita kirim saat membuat tagihan) adalah kunci yang
     * benar-benar bekerja. Karena itu $invoiceNumber dicoba lebih dulu (agar
     * tagihan lama tetap terbaca bila DOKU mengindeksnya), lalu $requestId.
     *
     * Untuk GET, komponen Digest TIDAK disertakan (dokumentasi DOKU).
     *
     * @return array{status:string,paid:bool,amount:float,invoice:string,trx_id:string}|null
     *         null bila request gagal / tidak dapat dipercaya.
     */
    public function verifyTransaction(string $invoiceNumber, ?string $requestId = null): ?array
    {
        if (! $this->available()) {
            return null;
        }

        $invoiceNumber = trim($invoiceNumber);
        $requestId = trim((string) $requestId);

        $keys = array_values(array_filter([$invoiceNumber, $requestId], fn ($k) => $k !== ''));

        if ($keys === []) {
            return null;
        }

        $first = $this->queryStatus($keys[0]);

        // invoice_number tidak dikenal DOKU -> coba Request-Id sebelum menyerah.
        if ($first === null && count($keys) > 1) {
            $second = $this->queryStatus($keys[1]);

            if ($second !== null) {
                Log::info('Doku check status berhasil lewat Request-Id.', ['invoice' => $invoiceNumber]);
                return $second;
            }

            return null;
        }

        return $first;
    }

    /**
     * Satu panggilan Check Status untuk satu kunci.
     *
     * @return array{status:string,paid:bool,amount:float,invoice:string,trx_id:string}|null
     */
    private function queryStatus(string $key): ?array
    {
        $invoiceNumber = $key;
        $path = self::STATUS_PATH . rawurlencode($key);
        $requestId = (string) Str::uuid();
        $timestamp = $this->timestamp();

        $headers = [
            'Client-Id' => $this->clientId(),
            'Request-Id' => $requestId,
            'Request-Timestamp' => $timestamp,
            'Request-Target' => $path,
            'Signature' => $this->signature($requestId, $timestamp, $path, null),
            'Accept' => 'application/json',
        ];

        try {
            $response = Http::withHeaders($headers)
                ->timeout(30)
                ->get($this->baseUrl() . $path);
        } catch (\Throwable $e) {
            Log::error('Doku check status gagal: ' . $e->getMessage(), ['invoice' => $invoiceNumber]);
            return null;
        }

        $json = $response->json();

        if (! $response->successful() || ! is_array($json)) {
            Log::warning('Doku check status ditolak.', [
                'invoice' => $invoiceNumber,
                'http' => $response->status(),
                'message' => is_array($json) ? ($json['message'] ?? null) : null,
            ]);
            return null;
        }

        $status = strtoupper((string) ($json['transaction']['status'] ?? self::STATUS_PENDING));
        $amount = (float) ($json['order']['amount'] ?? 0);
        $invoice = trim((string) ($json['order']['invoice_number'] ?? ''));
        $trxId = trim((string) ($json['transaction']['original_request_id'] ?? ''));

        // Identitas channel pembayaran. DOKU mengirimkannya lengkap, tetapi
        // sebelumnya dibuang sehingga pertanyaan "siswa bayar lewat bank apa"
        // tidak bisa dijawab dari database. Disimpan mentah (tanpa pemetaan
        // lokal) supaya tidak ada tafsir yang bisa salah.
        $channel = trim((string) ($json['channel']['id'] ?? ''));
        $acquirer = trim((string) ($json['acquirer']['id'] ?? ($json['acquirer']['name'] ?? '')));
        $vaNumber = trim((string) ($json['virtual_account_info']['virtual_account_number'] ?? ''));

        return [
            'status' => $status,
            'paid' => $status === self::STATUS_SUCCESS,
            'amount' => $status === self::STATUS_SUCCESS ? $amount : 0.0,
            'invoice' => $invoice,
            'trx_id' => $trxId,
            'channel' => $channel,
            'acquirer' => $acquirer,
            'va_number' => $vaNumber,
        ];
    }

    // ------------------------------------------------------------------
    // 3. KREDIT SALDO
    // ------------------------------------------------------------------

    /**
     * Kredit saldo untuk topup yang pembayarannya SUDAH terbukti.
     *
     * $verifiedFunds = dana sudah dibuktikan server gateway. Hanya dengan itu
     * tagihan berstatus 'expired' (pembayaran telat) boleh tetap dikredit;
     * tanpa bukti, tagihan 'expired' ditolak (uang belum tentu ada).
     */
    public function creditTopup(
        Topup $topup,
        string $trxId = '',
        bool $verifiedFunds = false,
        array $channel = [],
    ): bool {
        return DB::transaction(function () use ($topup, $trxId, $verifiedFunds, $channel): bool {
            $locked = Topup::where('order_id', $topup->order_id)->lockForUpdate()->first();

            if (! $locked) {
                return false;
            }

            $lateExpired = $locked->status === Topup::STATUS_EXPIRED;

            if ($lateExpired && ! $verifiedFunds) {
                Log::error('Doku credit DITOLAK: tagihan kedaluwarsa tanpa bukti dana.', [
                    'order_id' => $locked->order_id,
                ]);
                return false;
            }

            // Guard status: hanya pending (atau expired dengan bukti dana) yang
            // boleh dikredit. Success/failed → idempotent skip.
            if ($locked->status !== Topup::STATUS_PENDING && ! $lateExpired) {
                Log::info('Doku credit dilewati: status bukan pending.', [
                    'order_id' => $locked->order_id,
                    'status' => $locked->status,
                    'trx_id' => $trxId,
                ]);
                return false;
            }

            // Anti-replay: satu transaksi DOKU hanya boleh mengkredit satu order.
            // Dicocokkan ke kolom khusus gateway_trx_id, bukan pola teks di
            // review_note (teks bebas bisa berubah kapan saja).
            if ($trxId !== '') {
                $used = Topup::where('payment_method', self::METHOD)
                    ->where('gateway_trx_id', $trxId)
                    ->where('id', '!=', $locked->id)
                    ->exists();

                if ($used) {
                    Log::error('Doku trx_id sudah dipakai topup lain (replay).', [
                        'order_id' => $locked->order_id,
                        'trx_id' => $trxId,
                    ]);
                    return false;
                }
            }

            $student = Student::where('id', $locked->student_id)->lockForUpdate()->first();
            if (! $student) {
                Log::error('Doku credit: siswa tidak ditemukan.', ['order_id' => $locked->order_id]);
                return false;
            }

            $oldBalance = (float) $student->wallet_balance;
            $amount = (float) $locked->amount;
            $newBalance = $oldBalance + $amount;

            $paidAt = now();

            $locked->status = Topup::STATUS_SUCCESS;
            $locked->paid_at = $paidAt;
            $locked->gateway_trx_id = $trxId !== '' ? $trxId : $locked->gateway_trx_id;

            // Jejak channel pembayaran. Hanya ditulis bila gateway benar-benar
            // menyebutkannya, dan tidak pernah menimpa nilai lama dengan kosong
            // (notification dan Check Status bisa datang dari sumber berbeda).
            if (! empty($channel['channel'])) {
                $locked->gateway_channel = $channel['channel'];
            }
            if (! empty($channel['acquirer'])) {
                $locked->gateway_acquirer = $channel['acquirer'];
            }
            if (! empty($channel['va_number'])) {
                $locked->gateway_va_number = $channel['va_number'];
            }

            $locked->reviewed_at = $paidAt;
            $locked->review_note = ($lateExpired ? 'Pembayaran TELAT setelah kedaluwarsa' : 'Pembayaran Doku terverifikasi')
                . ($trxId !== '' ? ' (trx:' . $trxId . ')' : '');
            $locked->save();

            if ($lateExpired) {
                Log::warning('Doku: pembayaran telat diterima setelah tagihan kedaluwarsa.', [
                    'order_id' => $locked->order_id,
                    'amount' => $amount,
                ]);

                ActivityLogger::record('topup_late_payment', $locked, [
                    'description' => 'Pembayaran telat diterima: ' . $locked->order_id . ' (doku)',
                    'amount' => $amount,
                    'payment_method' => self::METHOD,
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
                'description' => 'Topup Online via Doku (Order: ' . $locked->order_id . ')',
            ]);

            Log::info('Doku topup dikreditkan.', [
                'order_id' => $locked->order_id,
                'trx_id' => $trxId,
                'amount' => $amount,
                'new_balance' => $newBalance,
            ]);

            ActivityLogger::recordMoney('topup_gateway', $student, $amount, $oldBalance, $newBalance, [
                'description' => 'Top Up Online via Doku',
                'payment_method' => self::METHOD,
                'reference' => $locked->order_id,
            ]);

            return true;
        });
    }

    /** Apakah nominal terverifikasi sama dengan yang tercatat di DB? */
    private function amountMatches(float $dbAmount, float $verifiedAmount): bool
    {
        if ($verifiedAmount <= 0 || $dbAmount <= 0) {
            return false;
        }

        return abs($dbAmount - $verifiedAmount) <= self::AMOUNT_EPSILON;
    }

    // ------------------------------------------------------------------
    // HTTP helper
    // ------------------------------------------------------------------

    /**
     * POST JSON ke DOKU dengan signature non-SNAP lengkap.
     *
     * Body di-encode SEKALI; string hasilnya dipakai untuk Digest sekaligus
     * dikirim sebagai raw body, supaya Digest pasti cocok dengan yang diterima
     * server DOKU.
     *
     * @param  array<string,mixed>  $payload
     * @param  string|null  $requestId  Diisi (by-ref) dengan Request-Id yang dipakai
     *                                  agar pemanggil bisa menyimpannya untuk
     *                                  Check Status (DOKU menerima Request-Id).
     * @return array<string,mixed>|null Body JSON bila sukses.
     */
    private function postJson(string $path, array $payload, ?string &$requestId = null): ?array
    {
        $rawBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($rawBody === false) {
            Log::error('Doku: body request gagal di-encode.');
            return null;
        }

        $requestId = (string) Str::uuid();
        $timestamp = $this->timestamp();
        $digest = $this->digest($rawBody);

        $headers = [
            'Client-Id' => $this->clientId(),
            'Request-Id' => $requestId,
            'Request-Timestamp' => $timestamp,
            'Request-Target' => $path,
            'Digest' => $digest,
            'Signature' => $this->signature($requestId, $timestamp, $path, $digest),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        try {
            $response = Http::withHeaders($headers)
                ->timeout(30)
                ->withBody($rawBody, 'application/json')
                ->post($this->baseUrl() . $path);
        } catch (\Throwable $e) {
            Log::error('Doku request gagal: ' . $e->getMessage(), ['path' => $path]);
            return null;
        }

        $json = $response->json();

        if (! $response->successful() || ! is_array($json)) {
            Log::warning('Doku request ditolak.', [
                'path' => $path,
                'http' => $response->status(),
                'message' => is_array($json) ? ($json['message'] ?? null) : null,
            ]);
            return null;
        }

        return $json;
    }

    /**
     * Normalisasi header menjadi map huruf kecil. Laravel mengirim
     * `$request->headers->all()` sebagai array per key, sedangkan pemanggil
     * lain mungkin mengirim string — keduanya diterima.
     *
     * @param  array<string,mixed>  $headers
     * @return array<string,string>
     */
    private function normalizeHeaders(array $headers): array
    {
        $out = [];

        foreach ($headers as $key => $value) {
            $name = strtolower((string) $key);

            if (is_array($value)) {
                $value = $value[0] ?? '';
            }

            $out[$name] = is_scalar($value) ? (string) $value : '';
        }

        return $out;
    }
}
