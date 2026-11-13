<?php

namespace App\Services\Gateways;

use App\Models\Student;
use App\Models\Topup;
use App\Models\WalletLog;
use App\Services\ActivityLogger;
use App\Contracts\TopupGateway;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * DOKU SNAP Direct API (VA — DOKU Generated Payment Code).
 *
 * PROTOKOL SNAP (berbeda total dari DOKU Checkout non-SNAP):
 *  1. GET TOKEN B2B  — POST /authorization/v1/access-token/b2b
 *     X-SIGNATURE = base64(SHA256withRSA(clientId . "|" . X-TIMESTAMP))
 *     ditandatangani PRIVATE KEY RSA merchant (kita generate sendiri,
 *     public key-nya terdaftar di Dashboard DOKU → Merchant Public Key).
 *     Token hidup 900 detik → di-cache.
 *  2. TRANSAKSI      — signature SIMETRIS:
 *     stringToSign = HTTPMethod + ":" + EndpointUrl + ":" + AccessToken + ":"
 *                  + Lowercase(HexEncode(SHA256(minify(body)))) + ":" + Timestamp
 *     X-SIGNATURE = base64(HMAC_SHA512(secretKey, stringToSign))
 *  3. NOTIFIKASI     — DOKU memakai signature simetris yang sama; kita
 *     VERIFIKASI ulang dengan secret + access token kita sendiri.
 *  4. CHECK STATUS   — POST /orders/v1.0/transfer-va/status, tetap menjadi
 *     SATU-SATUNYA bukti uang. Body notifikasi tidak pernah dipercaya.
 *
 * KEAMANAN (sama seperti DokuTopupService, fail-closed):
 *  - Kredensial/keys kosong → available() false, semua operasi menolak.
 *  - Nominal notifikasi TIDAK dipercaya; selalu dibuktikan ke Check Status.
 *  - Kredit hanya lewat creditTopup() yang idempotent & terkunci.
 */
class DokuSnapGateway implements TopupGateway
{
    public const METHOD = 'doku';

    /** Path Get Token B2B (service code 73). */
    private const PATH_TOKEN = '/authorization/v1/access-token/b2b';

    /** Path Create VA SNAP (BCA). */
    private const PATH_CREATE_VA = '/virtual-accounts/bi-snap-va/v1.1/transfer-va/create-va';

    /** Path Check Status VA SNAP. */
    private const PATH_STATUS = '/orders/v1.0/transfer-va/status';

    /** Status SNAP yang berarti UANG SUDAH DITERIMA. */
    private const TRX_SUCCESS = '00';

    private const AMOUNT_EPSILON = 0.01;

    public static function method(): string
    {
        return self::METHOD;
    }

    // ------------------------------------------------------------------
    // KONFIGURASI (fail-closed)
    // ------------------------------------------------------------------

    public function available(): bool
    {
        return $this->clientId() !== ''
            && $this->secretKey() !== ''
            && $this->privateKey() !== null;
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

    /**
     * Private key RSA merchant (PKCS8 PEM). Dibaca dari path di config;
     * isi file tidak pernah dicetak ke log.
     */
    private function privateKey(): ?string
    {
        $path = trim((string) config('kantin.doku.snap.private_key_path'));

        if ($path === '' || ! is_readable($path)) {
            return null;
        }

        $content = (string) file_get_contents($path);

        return str_contains($content, 'PRIVATE KEY') ? $content : null;
    }

    /** Public key DOKU untuk keperluan verifikasi (belum dipakai VA notify simetris). */
    private function dokuPublicKey(): ?string
    {
        $path = trim((string) config('kantin.doku.snap.doku_public_key_path'));

        if ($path === '' || ! is_readable($path)) {
            return null;
        }

        return (string) file_get_contents($path);
    }

    private function verifySignatureEnabled(): bool
    {
        return (bool) config('kantin.doku.verify_signature', true);
    }

    /** Timestamp SNAP: ISO8601, contoh 2026-11-12T09:15:00Z (dokumen Get Token: UTC). */
    private function timestamp(): string
    {
        return now()->utc()->format('Y-m-d\TH:i:s\Z');
    }

    // ------------------------------------------------------------------
    // 0b. PETA CHANNEL (Merchant BIN per bank)
    // ------------------------------------------------------------------

    /** Channel VA SNAP aktif (env DOKU_SNAP_CHANNEL). */
    private function channel(): string
    {
        $channel = trim((string) config('kantin.doku.snap.channel', 'VIRTUAL_ACCOUNT_BCA'));

        return $channel !== '' ? $channel : 'VIRTUAL_ACCOUNT_BCA';
    }

    /**
     * Channel yang dipakai untuk tagihan INI.
     *
     * Urutan keputusan:
     *   1. topups.gateway_channel — pilihan ortu saat membuat tagihan.
     *   2. config doku.snap.channel — fallback (mis. tagihan lama).
     *
     * Nomor channel WAJIB disimpan per tagihan: satu akun merchant melayani
     * banyak bank, dan Check Status butuh channel yang sama dengan saat VA
     * dibuat. Menebak dari config akan salah begitu ortu memilih bank lain.
     */
    private function channelFor(?Topup $topup): string
    {
        $saved = trim((string) ($topup?->gateway_channel ?? ''));

        if ($saved !== '' && $this->isKnownChannel($saved)) {
            return $saved;
        }

        return $this->channel();
    }

    /** Apakah channel ini terdaftar di peta config? */
    private function isKnownChannel(string $channel): bool
    {
        return config("kantin.doku.snap.channels.{$channel}") !== null;
    }

    /**
     * Daftar channel yang boleh dipilih ortu: [kode => label].
     *
     * Hanya channel yang `enabled` DAN punya merchant_bin + prefix lengkap
     * yang dikembalikan — channel setengah jadi tidak boleh sampai ke layar,
     * karena ujungnya tagihan menggantung yang tidak bisa dibayar.
     *
     * @return array<string,string>
     */
    public static function selectableChannels(): array
    {
        $map = (array) config('kantin.doku.snap.channels', []);
        $result = [];

        foreach ($map as $code => $meta) {
            if (! is_array($meta) || empty($meta['enabled'])) {
                continue;
            }

            $bin = trim((string) ($meta['merchant_bin'] ?? ''));
            $prefix = trim((string) ($meta['prefix'] ?? ''));

            if ($bin === '' || $prefix === '') {
                continue;
            }

            $result[(string) $code] = (string) ($meta['label'] ?? $code);
        }

        return $result;
    }

    /**
     * Merchant BIN channel aktif, dari config kantin.doku.snap.channels.
     *
     * PENTING: yang dipakai sebagai partnerServiceId adalah MERCHANT BIN
     * (contoh BCA 190089), BUKAN "Partner Service ID" di dashboard (19008).
     * Memakai Partner Service ID menghasilkan 4032715.
     */
    private function channelMerchantBin(string $channel): string
    {
        $bin = (string) config("kantin.doku.snap.channels.{$channel}.merchant_bin", '');

        return trim($bin);
    }

    /** Prefix Customer channel aktif (digit pertama customerNo). */
    private function channelCustomerPrefix(string $channel): string
    {
        $prefix = (string) config("kantin.doku.snap.channels.{$channel}.prefix", '');

        return trim($prefix);
    }

    /**
     * customerNo = Prefix Customer + digit acak, panjang maksimum 9 digit.
     *
     * Batas 9 digit terbukti dari uji sandbox 2026-11-12: custLen 6-9 →
     * 2002700 Successful, custLen >= 10 → 4032715.
     */
    private function generateCustomerNo(string $prefix): string
    {
        $maxLength = 9;
        $prefix = substr($prefix, 0, $maxLength);
        $needed = max(0, $maxLength - strlen($prefix));
        $digits = '';

        for ($i = 0; $i < $needed; $i++) {
            $digits .= (string) random_int(0, 9);
        }

        return $prefix . $digits;
    }

    // ------------------------------------------------------------------
    // 0. SIGNATURE
    // ------------------------------------------------------------------

    /**
     * X-SIGNATURE Get Token B2B: SHA256withRSA atas clientId|timestamp.
     */
    public function asymmetricSignature(string $timestamp): ?string
    {
        $privateKey = $this->privateKey();

        if ($privateKey === null) {
            return null;
        }

        $pkey = openssl_pkey_get_private($privateKey);

        if ($pkey === false) {
            Log::error('SNAP: private key RSA tidak valid (openssl gagal membaca).');

            return null;
        }

        $ok = openssl_sign($this->clientId() . '|' . $timestamp, $signature, $pkey, OPENSSL_ALGO_SHA256);

        return $ok ? base64_encode($signature) : null;
    }

    /**
     * X-SIGNATURE transaksi/notifikasi: HMAC_SHA512(secretKey, stringToSign).
     *
     * @param  string|null  $accessToken  token B2B (null untuk notifikasi bila
     *                                    token belum tersedia — verifikasi
     *                                    notifikasi selalu mengambil token).
     */
    public function symmetricSignature(
        string $method,
        string $path,
        ?string $accessToken,
        string $minifiedBody,
        string $timestamp,
    ): string {
        $stringToSign = strtoupper($method) . ':' . $path . ':'
            . ($accessToken ?? '') . ':'
            . strtolower(hash('sha256', $minifiedBody)) . ':'
            . $timestamp;

        return base64_encode(hash_hmac('sha512', $stringToSign, $this->secretKey(), true));
    }

    /**
     * Ambil access token B2B (cache sampai mendekati kedaluwarsa).
     */
    public function accessToken(): ?string
    {
        return Cache::remember('doku_snap_b2b_token', 720, function () {
            $timestamp = $this->timestamp();
            $signature = $this->asymmetricSignature($timestamp);

            if ($signature === null) {
                return null;
            }

            $response = Http::asJson()
                ->timeout(15)
                ->withHeaders([
                    'X-CLIENT-KEY' => $this->clientId(),
                    'X-TIMESTAMP' => $timestamp,
                    'X-SIGNATURE' => $signature,
                ])
                ->post($this->baseUrl() . self::PATH_TOKEN, ['grantType' => 'client_credentials']);

            $body = $response->json() ?? [];

            if (! $response->successful() || ($body['responseCode'] ?? '') !== '2007300') {
                Log::error('SNAP Get Token B2B gagal.', [
                    'http' => $response->status(),
                    'responseCode' => $body['responseCode'] ?? null,
                    'responseMessage' => $body['responseMessage'] ?? null,
                ]);

                return null;
            }

            $token = (string) ($body['accessToken'] ?? '');

            return $token !== '' ? $token : null;
        });
    }

    /** Headers standar transaksi SNAP. */
    private function snapHeaders(string $method, string $path, string $bodyJson, string $token): array
    {
        $timestamp = $this->timestamp();

        return [
            'X-TIMESTAMP' => $timestamp,
            'X-SIGNATURE' => $this->symmetricSignature($method, $path, $token, $bodyJson, $timestamp),
            'X-PARTNER-ID' => $this->clientId(),
            'X-EXTERNAL-ID' => (string) Str::uuid(),
            'CHANNEL-ID' => 'H2H',
            'Authorization' => 'Bearer ' . $token,
        ];
    }

    // ------------------------------------------------------------------
    // 1. BUAT PEMBAYARAN (VA DGPC)
    // ------------------------------------------------------------------

    public function resumePayment(Topup $topup): ?array
    {
        // VA SNAP TIDAK BOLEH dibuat ulang. create-va dengan trxId yang sama
        // ditolak DOKU dengan "4042718 Inconsistent Request" (terbukti di
        // sandbox 2026-11-13), sehingga tombol "Lanjutkan Pembayaran" selalu
        // gagal bila memanggil createPayment() lagi. Nomor VA yang sudah
        // terbit tetap berlaku sampai expiredDate-nya, jadi cukup dikembalikan.
        $va = trim((string) ($topup->gateway_session_id ?? ''));

        if ($va === '') {
            // Belum pernah terbit sama sekali — baru di sini createPayment() sah.
            return $this->createPayment($topup);
        }

        return [
            'url' => (string) ($topup->payment_url ?? ''),
            'session_id' => $va,
            'request_id' => (string) $topup->order_id,
            // SNAP = gateway direct: aplikasi menampilkan nomor VA sendiri,
            // tidak melempar ortu ke halaman checkout pihak ketiga.
            'direct' => true,
            'va_number' => $va,
            'channel' => (string) ($topup->gateway_channel ?? ''),
        ];
    }

    /**
     * Register VA SNAP untuk tagihan pending; return va_number (bukan URL —
     * direct API, aplikasi ortu menampilkan nomor VA sendiri).
     *
     * @return array{url:null,session_id:string,request_id:string}|null
     */
    public function createPayment(Topup $topup): ?array
    {
        if (! $this->available()) {
            Log::error('SNAP createPayment DITOLAK: config/keys kosong (fail-closed).');

            return null;
        }

        $token = $this->accessToken();

        if ($token === null) {
            return null;
        }

        $amount = (int) round((float) $topup->amount);

        if ($amount < 10000 || $amount > 999999999999) {
            Log::error('SNAP createPayment DITOLAK: nominal di luar batas.', [
                'order_id' => $topup->order_id,
                'amount' => $amount,
            ]);

            return null;
        }

        $student = $topup->student;
        $dueMinutes = max(1, (int) config('kantin.doku.payment_due_minutes', 60));

        $channel = $this->channelFor($topup);
        $bin = $this->channelMerchantBin($channel);
        $prefix = $this->channelCustomerPrefix($channel);

        if ($bin === '' || $prefix === '') {
            Log::error('SNAP createPayment DITOLAK: channel belum terdaftar di peta channels.', [
                'order_id' => $topup->order_id,
                'channel' => $channel,
            ]);

            return null;
        }

        // Simpan channel per tagihan SEBELUM request: Check Status dan
        // notifikasi butuh channel yang sama, dan tagihan tidak boleh
        // menggantung tanpa jejak bank yang dipilih ortu.
        $topup->gateway_channel = $channel;

        // partnerServiceId = MERCHANT BIN (bukan Partner Service ID) — di-pad
        // SPASI di kiri sampai 8 karakter. customerNo = Prefix Customer + digit
        // acak, panjang maksimum 9 digit (VA total 16 digit). trxId = order_id
        // kita (idempotency key).
        $partnerServiceId = str_pad($bin, 8, ' ', STR_PAD_LEFT);
        $customerNo = $this->generateCustomerNo($prefix);

        $body = [
            'partnerServiceId' => $partnerServiceId,
            'customerNo' => $customerNo,
            'virtualAccountNo' => $partnerServiceId . $customerNo,
            'virtualAccountName' => mb_substr((string) ($student?->name ?? 'Wali Murid'), 0, 255),
            'virtualAccountEmail' => (string) ($student?->user?->email ?? 'kantin@kaffahislamicschool.sch.id'),
            'trxId' => (string) $topup->order_id,
            'virtualAccountTrxType' => 'C',
            'totalAmount' => [
                'value' => number_format($amount, 2, '.', ''),
                'currency' => 'IDR',
            ],
            'expiredDate' => now()->utc()->addMinutes($dueMinutes)->format('Y-m-d\TH:i:s\Z'),
            'additionalInfo' => [
                'channel' => $channel,
            ],
        ];

        $bodyJson = (string) json_encode($body, JSON_UNESCAPED_SLASHES);
        $headers = $this->snapHeaders('POST', self::PATH_CREATE_VA, $bodyJson, $token);

        $response = Http::asJson()->timeout(20)
            ->withHeaders($headers)
            ->post($this->baseUrl() . self::PATH_CREATE_VA, $body);

        $result = $response->json() ?? [];

        $va = (string) ($result['virtualAccountData']['virtualAccountNo'] ?? '');

        if (! $response->successful() || $va === '') {
            Log::error('SNAP Create VA gagal.', [
                'order_id' => $topup->order_id,
                'http' => $response->status(),
                'responseCode' => $result['responseCode'] ?? null,
                'responseMessage' => $result['responseMessage'] ?? null,
            ]);

            return null;
        }

        // SNAP TIDAK punya halaman checkout/redirect. Yang dikembalikan DOKU
        // adalah nomor VA + tautan "How to Pay" (instruksi bayar). Tautan itu
        // yang dipakai sebagai url supaya alur controller (redirect + tombol
        // "Lanjutkan Pembayaran") tetap bekerja tanpa perubahan.
        $howToPay = (string) ($result['virtualAccountData']['additionalInfo']['howToPayPage'] ?? '');

        return [
            'url' => str_starts_with($howToPay, 'https://') ? $howToPay : null,
            // session_id menyimpan nomor VA yang ditampilkan ke ortu.
            'session_id' => $va,
            // request_id = trxId kita (dipakai Check Status sebagai kunci).
            'request_id' => (string) $topup->order_id,
            // SNAP adalah gateway DIRECT: nomor VA ditampilkan aplikasi kita
            // sendiri, bukan dialihkan ke halaman checkout DOKU. Tanpa penanda
            // ini controller akan me-redirect ortu ke halaman "How to Pay"
            // pihak ketiga yang tidak punya jalan kembali ke aplikasi.
            'direct' => true,
            'va_number' => $va,
            'channel' => $channel,
        ];
    }

    // ------------------------------------------------------------------
    // 2. NOTIFIKASI
    // ------------------------------------------------------------------

    public function handleNotification(array $data, array $headers = [], string $rawBody = ''): array
    {
        if (! $this->available()) {
            Log::error('SNAP notification DITOLAK: config kosong (fail-closed).');

            return [503, ['responseCode' => '5005600', 'responseMessage' => 'Gateway not configured']];
        }

        $headers = $this->normalizeHeaders($headers);

        // X-PARTNER-ID harus milik kita.
        $partnerId = trim((string) ($headers['x-partner-id'] ?? ''));
        if ($partnerId !== '' && ! hash_equals($this->clientId(), $partnerId)) {
            Log::warning('SNAP notification DITOLAK: X-PARTNER-ID bukan milik merchant ini.', [
                'partner_id' => $partnerId,
                'ip' => request()?->ip(),
            ]);

            return [401, ['responseCode' => '4015600', 'responseMessage' => 'Invalid partner']];
        }

        if ($this->verifySignatureEnabled() && ! $this->verifyNotificationSignature($headers, $rawBody)) {
            Log::warning('SNAP notification DITOLAK: signature tidak cocok.', [
                'ip' => request()?->ip(),
                'external_id' => $headers['x-external-id'] ?? null,
            ]);

            return [401, ['responseCode' => '4015601', 'responseMessage' => 'Invalid signature']];
        }

        // Notif VA SNAP: originalPartnerReferenceNo = invoice kita.
        $invoiceNumber = trim((string) ($data['originalPartnerReferenceNo'] ?? $data['trxId'] ?? ''));
        $statusCode = trim((string) ($data['latestTransactionStatus'] ?? ''));

        if ($invoiceNumber === '') {
            Log::warning('SNAP notification tanpa invoice — diabaikan.');

            return [200, ['responseCode' => '2005600', 'responseMessage' => 'Ignored: missing invoice']];
        }

        $topup = Topup::where('order_id', $invoiceNumber)
            ->where('payment_method', self::METHOD)
            ->first();

        if (! $topup) {
            Log::warning('SNAP notification untuk order tak dikenal — diabaikan.', [
                'invoice_number' => $invoiceNumber,
            ]);

            return [200, ['responseCode' => '2005600', 'responseMessage' => 'Ignored: unknown invoice']];
        }

        if ($statusCode === '' || $statusCode === '03') {
            return [200, ['responseCode' => '2005600', 'responseMessage' => 'Pending']];
        }

        if ($statusCode !== self::TRX_SUCCESS) {
            Log::info('SNAP notification status non-sukses — tidak ada kredit.', [
                'order_id' => $topup->order_id,
                'status' => $statusCode,
            ]);

            return [200, ['responseCode' => '2005600', 'responseMessage' => 'Not credited']];
        }

        // Bukti uang tetap Check Status, bukan body notifikasi.
        $verified = $this->verifyTransaction($invoiceNumber, (string) ($topup->gateway_request_id ?? ''));

        if ($verified === null) {
            Log::error('SNAP notification: re-verifikasi gagal, minta retry.', [
                'order_id' => $topup->order_id,
            ]);

            return [503, ['responseCode' => '5025602', 'responseMessage' => 'Verification unavailable']];
        }

        if (! $verified['paid']) {
            Log::warning('SNAP: notif SUCCESS tetapi Check Status tidak.', [
                'order_id' => $topup->order_id,
                'verified_status' => $verified['status'],
            ]);

            return [200, ['responseCode' => '2005600', 'responseMessage' => 'Not credited']];
        }

        if ($verified['invoice'] !== '' && ! hash_equals((string) $topup->order_id, $verified['invoice'])) {
            Log::error('SNAP notification DITOLAK: invoice Check Status tidak cocok dengan DB.', [
                'db' => $topup->order_id,
                'verified' => $verified['invoice'],
            ]);

            return [400, ['responseCode' => '4005603', 'responseMessage' => 'Invoice mismatch']];
        }

        if (! $this->amountMatches((float) $topup->amount, $verified['amount'])) {
            Log::error('SNAP amount TIDAK cocok dengan DB.', [
                'order_id' => $topup->order_id,
                'verified_amount' => $verified['amount'],
                'db' => (float) $topup->amount,
            ]);

            return [400, ['responseCode' => '4005604', 'responseMessage' => 'Amount mismatch']];
        }

        $trxId = $verified['trx_id'] !== '' ? $verified['trx_id'] : $invoiceNumber;

        $credited = $this->creditTopup($topup, $trxId, true, [
            'channel' => (string) ($verified['channel'] ?? ''),
            'va_number' => (string) ($verified['va_number'] ?? ''),
        ]);

        return [200, ['responseCode' => '2005600', 'responseMessage' => 'Successful', 'credited' => $credited]];
    }

    /**
     * Verifikasi X-SIGNATURE notifikasi (simetris, HMAC-SHA512).
     * stringToSign memakai path notification kita + body mentah.
     */
    public function verifyNotificationSignature(array $headers, string $rawBody): bool
    {
        $signature = trim((string) ($headers['x-signature'] ?? ''));
        $timestamp = trim((string) ($headers['x-timestamp'] ?? ''));

        if ($signature === '' || $timestamp === '') {
            return false;
        }

        $path = '/' . ltrim((string) request()?->path(), '/');

        $expected = $this->symmetricSignature('POST', $path, $this->accessToken(), $rawBody, $timestamp);

        return $expected !== '' && hash_equals($expected, $signature);
    }

    // ------------------------------------------------------------------
    // 3. CHECK STATUS (SATU-SATUNYA BUKTI UANG)
    // ------------------------------------------------------------------

    public function verifyTransaction(string $invoiceNumber, ?string $requestId = null): ?array
    {
        if (! $this->available()) {
            return null;
        }

        $invoiceNumber = trim($invoiceNumber);
        $requestId = trim((string) $requestId);

        // Check Status SNAP VA memakai virtualAccountNo; VA tersimpan di
        // gateway_session_id (session_id hasil createPayment).
        $vaCandidates = [];

        $topup = Topup::where('order_id', $invoiceNumber)->first();

        if ($topup && (string) ($topup->gateway_session_id ?? '') !== '') {
            $vaCandidates[] = (string) $topup->gateway_session_id;
        }

        if ($requestId !== '' && $requestId !== $invoiceNumber) {
            $vaCandidates[] = $requestId;
        }

        foreach ($vaCandidates as $va) {
            $result = $this->queryStatus($va, $invoiceNumber);

            if ($result !== null) {
                return $result;
            }
        }

        return null;
    }

    /**
     * Satu panggilan Check Status SNAP untuk satu nomor VA.
     *
     * @return array{status:string,paid:bool,amount:float,invoice:string,trx_id:string,channel:string,va_number:string}|null
     */
    private function queryStatus(string $virtualAccountNo, string $invoiceNumber): ?array
    {
        $token = $this->accessToken();

        if ($token === null) {
            return null;
        }

        // DOKU MEWAJIBKAN partnerServiceId + customerNo pada Check Status
        // (tanpa keduanya: 4002602 "Invalid Mandatory Field"). Keduanya
        // diturunkan dari nomor VA: 8 karakter pertama = partnerServiceId
        // (left-pad spasi), sisanya = customerNo.
        if (strlen($virtualAccountNo) <= 8) {
            Log::error('SNAP Check Status DITOLAK: nomor VA tidak valid.', [
                'va' => $virtualAccountNo,
            ]);

            return null;
        }

        $partnerServiceId = substr($virtualAccountNo, 0, 8);
        $customerNo = substr($virtualAccountNo, 8);

        // inquiryRequestId SENGAJA tidak dikirim: menurut dokumen DOKU, bila
        // tidak dikirim maka DOKU mengembalikan transaksi berdasarkan
        // virtualAccountNo. Mengirimnya justru menghasilkan 4042601.
        $body = [
            'partnerServiceId' => $partnerServiceId,
            'customerNo' => $customerNo,
            'virtualAccountNo' => $virtualAccountNo,
        ];

        // additionalInfo SENGAJA tidak dikirim: opsional untuk Check Status,
        // dan mengirim channel yang salah membuat status VA channel lain
        // tidak ketemu.
        $bodyJson = (string) json_encode($body, JSON_UNESCAPED_SLASHES);
        $headers = $this->snapHeaders('POST', self::PATH_STATUS, $bodyJson, $token);

        $response = Http::asJson()->timeout(15)
            ->withHeaders($headers)
            ->post($this->baseUrl() . self::PATH_STATUS, $body);

        $result = $response->json() ?? [];

        if ($response->status() === 404) {
            // Belum pernah dibayar / VA belum ada — bukan gangguan.
            return null;
        }

        if (! $response->successful()) {
            Log::error('SNAP Check Status gagal.', [
                'va' => $virtualAccountNo,
                'http' => $response->status(),
                'responseCode' => $result['responseCode'] ?? null,
            ]);

            return null;
        }

        $vaData = $result['virtualAccountData'] ?? [];

        // BUKTI LUNAS. PENTING: paidAmount SUDAH terisi walau status masih
        // Pending (terbukti di sandbox 2026-11-12), jadi nominal TIDAK BISA
        // dipakai sebagai penanda lunas. Yang dipakai:
        //   1. paymentRequestId — menurut dokumen DOKU "Mandatory if Payment
        //      happened"; kosong = belum ada pembayaran.
        //   2. paymentFlagReason — "Pending"/"Belum Terbayar" = belum lunas.
        $paymentRequestId = trim((string) ($vaData['paymentRequestId'] ?? ''));
        $reasonEn = strtolower(trim((string) ($vaData['paymentFlagReason']['english'] ?? '')));
        $reasonId = strtolower(trim((string) ($vaData['paymentFlagReason']['indonesia'] ?? '')));

        $looksPending = $reasonEn === 'pending'
            || str_contains($reasonId, 'belum')
            || str_contains($reasonEn, 'pending');

        $paid = $paymentRequestId !== '' || ($reasonEn !== '' && ! $looksPending);

        $status = $paid ? 'SUCCESS' : 'PENDING';

        $amount = (float) ($vaData['paidAmount']['value'] ?? 0);

        return [
            'status' => $status !== '' ? $status : 'UNKNOWN',
            'paid' => $paid,
            'amount' => $amount,
            'invoice' => (string) ($vaData['trxId'] ?? $invoiceNumber),
            'trx_id' => (string) ($result['partnerReferenceNo'] ?? ($result['referenceNo'] ?? $invoiceNumber)),
            'channel' => $this->channelFromStatus($result, $vaData, $partnerServiceId, $invoiceNumber),
            'va_number' => (string) ($vaData['virtualAccountNo'] ?? $virtualAccountNo),
        ];
    }

    /**
     * Channel pemilik VA ini, untuk disimpan ke topups.gateway_channel.
     *
     * JANGAN memakai default 'VIRTUAL_ACCOUNT_BCA': Check Status sering tidak
     * mengembalikan additionalInfo.channel sama sekali, dan default BCA membuat
     * tagihan BRI/Mandiri tercatat sebagai BCA.
     *
     * URUTAN PENTING — partnerServiceId didahulukan, bukan nilai tersimpan:
     * Check Status BRI mengembalikan `additionalInfo.acquirer.id` ("BRI"),
     * BUKAN `additionalInfo.channel`. Nilai tersimpan juga bisa sudah terlanjur
     * salah dari kredit sebelumnya, sehingga mempercayainya lebih dulu akan
     * mempertahankan kesalahan itu selamanya. Merchant BIN adalah bagian dari
     * nomor VA itu sendiri, jadi paling tidak bisa salah.
     */
    private function channelFromStatus(array $result, array $vaData, string $partnerServiceId, string $invoiceNumber): string
    {
        // 1. Merchant BIN — intrinsik pada nomor VA.
        $bin = trim($partnerServiceId);

        if ($bin !== '') {
            foreach ((array) config('kantin.doku.snap.channels', []) as $code => $meta) {
                if (is_array($meta) && trim((string) ($meta['merchant_bin'] ?? '')) === $bin) {
                    return (string) $code;
                }
            }
        }

        // 2. additionalInfo.channel bila ada.
        $fromResponse = trim((string) ($result['additionalInfo']['channel'] ?? ''));

        if ($fromResponse !== '' && $this->isKnownChannel($fromResponse)) {
            return $fromResponse;
        }

        // 3. additionalInfo.acquirer.id — bentuk yang benar-benar dikirim BRI
        //    ("BRI"), bukan kode channel penuh.
        $acquirer = strtoupper(trim((string) ($result['additionalInfo']['acquirer']['id'] ?? '')));

        if ($acquirer !== '') {
            foreach ((array) config('kantin.doku.snap.channels', []) as $code => $meta) {
                if (! is_array($meta)) {
                    continue;
                }

                $label = strtoupper(trim((string) ($meta['label'] ?? '')));
                $short = str_replace(['VIRTUAL_ACCOUNT_BANK_', 'VIRTUAL_ACCOUNT_'], '', (string) $code);

                if ($label === $acquirer || $short === $acquirer) {
                    return (string) $code;
                }
            }
        }

        // 4. Nilai tersimpan — paling akhir, karena bisa sudah terkorupsi.
        $stored = trim((string) (Topup::where('order_id', $invoiceNumber)->value('gateway_channel') ?? ''));

        if ($stored !== '' && $this->isKnownChannel($stored)) {
            return $stored;
        }

        return '';
    }

    // ------------------------------------------------------------------
    // 4. SINKRONISASI & KREDIT
    // ------------------------------------------------------------------

    public function syncFromStatus(Topup $topup): bool
    {
        if ($topup->payment_method !== self::METHOD) {
            return false;
        }

        if ($topup->status === Topup::STATUS_SUCCESS) {
            return true;
        }

        if (! $this->available() || $topup->status !== Topup::STATUS_PENDING) {
            return false;
        }

        $verified = $this->verifyTransaction(
            (string) $topup->order_id,
            (string) ($topup->gateway_request_id ?? '')
        );

        if ($verified === null || ! $verified['paid']) {
            return false;
        }

        if ($verified['invoice'] !== '' && ! hash_equals((string) $topup->order_id, $verified['invoice'])) {
            Log::error('SNAP sync DITOLAK: invoice Check Status tidak cocok dengan DB.', [
                'db' => $topup->order_id,
                'verified' => $verified['invoice'],
            ]);

            return false;
        }

        if (! $this->amountMatches((float) $topup->amount, $verified['amount'])) {
            Log::error('SNAP sync DITOLAK: nominal Check Status tidak cocok dengan DB.', [
                'order_id' => $topup->order_id,
                'verified_amount' => $verified['amount'],
                'db' => (float) $topup->amount,
            ]);

            return false;
        }

        Log::info('SNAP sync: pembayaran ditemukan lewat Check Status.', [
            'order_id' => $topup->order_id,
            'va_number' => $verified['va_number'],
        ]);

        $trxId = $verified['trx_id'] !== '' ? $verified['trx_id'] : (string) $topup->order_id;

        return $this->creditTopup($topup, $trxId, true, [
            'channel' => (string) ($verified['channel'] ?? ''),
            'va_number' => (string) ($verified['va_number'] ?? ''),
        ]);
    }

    /**
     * Kredit saldo — SATU PINTU, idempotent, terkunci. Identik semantiknya
     * dengan DokuTopupService::creditTopup(); urutan channel mengikuti
     * kontrak (channel, acquirer, va_number).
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
                Log::error('SNAP credit DITOLAK: tagihan kedaluwarsa tanpa bukti dana.', [
                    'order_id' => $locked->order_id,
                ]);

                return false;
            }

            // Guard status: hanya pending (atau expired dengan bukti dana) yang
            // boleh dikredit. Success/failed → idempotent skip.
            if ($locked->status !== Topup::STATUS_PENDING && ! $lateExpired) {
                Log::info('SNAP credit dilewati: status bukan pending.', [
                    'order_id' => $locked->order_id,
                    'status' => $locked->status,
                    'trx_id' => $trxId,
                ]);

                return false;
            }

            // Anti-replay: satu transaksi SNAP hanya boleh mengkredit satu order.
            if ($trxId !== '') {
                $used = Topup::where('payment_method', self::METHOD)
                    ->where('gateway_trx_id', $trxId)
                    ->where('id', '!=', $locked->id)
                    ->exists();

                if ($used) {
                    Log::error('SNAP trx_id sudah dipakai topup lain (replay).', [
                        'order_id' => $locked->order_id,
                        'trx_id' => $trxId,
                    ]);

                    return false;
                }
            }

            $student = Student::where('id', $locked->student_id)->lockForUpdate()->first();

            if (! $student) {
                Log::error('SNAP credit: siswa tidak ditemukan.', ['order_id' => $locked->order_id]);

                return false;
            }

            $amount = (float) $locked->amount;
            $paidAt = now();

            $locked->status = Topup::STATUS_SUCCESS;
            $locked->paid_at = $paidAt;
            $locked->gateway_trx_id = $trxId !== '' ? $trxId : $locked->gateway_trx_id;

            if (! empty($channel['va_number'])) {
                $locked->gateway_va_number = (string) $channel['va_number'];
            }
            if (! empty($channel['channel'])) {
                $locked->gateway_channel = (string) $channel['channel'];
            }
            if (! empty($channel['acquirer'])) {
                $locked->gateway_acquirer = (string) $channel['acquirer'];
            }

            $locked->reviewed_at = $paidAt;
            $locked->review_note = ($lateExpired ? 'Pembayaran TELAT setelah kedaluwarsa' : 'Pembayaran DOKU SNAP terverifikasi')
                . ($trxId !== '' ? ' (trx:' . $trxId . ')' : '');
            $locked->save();

            if ($lateExpired) {
                Log::warning('SNAP: pembayaran telat diterima setelah tagihan kedaluwarsa.', [
                    'order_id' => $locked->order_id,
                    'amount' => $amount,
                ]);

                ActivityLogger::record('topup_late_payment', $locked, [
                    'description' => 'Pembayaran telat diterima: ' . $locked->order_id . ' (doku-snap)',
                    'amount' => $amount,
                    'payment_method' => self::METHOD,
                    'reference' => $locked->order_id,
                ]);
            }

            $oldBalance = (float) $student->wallet_balance;
            $newBalance = $oldBalance + $amount;

            $student->wallet_balance = $newBalance;
            $student->save();

            WalletLog::create([
                'student_id' => $student->id,
                'type' => 'topup',
                'amount' => $amount,
                'last_balance' => $oldBalance,
                'new_balance' => $newBalance,
                'description' => 'Topup Online via DOKU SNAP (Order: ' . $locked->order_id . ')',
            ]);

            Log::info('SNAP topup dikreditkan.', [
                'order_id' => $locked->order_id,
                'trx_id' => $trxId,
                'amount' => $amount,
                'new_balance' => $newBalance,
            ]);

            ActivityLogger::recordMoney('topup_gateway', $student, $amount, $oldBalance, $newBalance, [
                'description' => 'Top Up Online via DOKU SNAP',
                'payment_method' => self::METHOD,
                'reference' => $locked->order_id,
            ]);

            return true;
        });
    }

    // ------------------------------------------------------------------
    // UTIL
    // ------------------------------------------------------------------

    private function amountMatches(float $dbAmount, float $gatewayAmount): bool
    {
        return abs($dbAmount - $gatewayAmount) < self::AMOUNT_EPSILON;
    }

    /** @param array<string,mixed> $headers */
    private function normalizeHeaders(array $headers): array
    {
        $out = [];

        foreach ($headers as $name => $value) {
            $key = strtolower((string) $name);
            $out[$key] = is_array($value) ? (string) (array_key_first($value) !== null ? reset($value) : '') : (string) $value;
        }

        return $out;
    }
}
