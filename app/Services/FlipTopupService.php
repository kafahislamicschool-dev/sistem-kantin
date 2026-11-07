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
 * Integrasi Flip for Business — Accept Payment (Redirection v3) sebagai
 * SATU-SATUNYA payment gateway online kantin.
 *
 * Menggantikan Espay & iPaymu secara PERMANEN (keputusan 2026-10-26).
 * Metode topup yang tersedia sekarang:
 *   1. pending_manual → transfer bank / kasir, disetujui admin (ManualTopupService).
 *   2. flip           → redirect ke Flip Checkout (service ini).
 *
 * Alur:
 *  1. createPayment(topup) → POST /v3/pwf/bill → `link_url` + `link_id`;
 *     ortu di-redirect ke link_url (Flip Checkout).
 *  2. Setelah ortu bayar, Flip POST callback ke callback_url
 *     (/api/topup/flip/notification) berisi id, bill_link_id, status,
 *     reference_id, amount, dll.
 *  3. handleNotification():
 *       a. company_id harus milik kita,
 *       b. token header (`token` / `X-Callback-Token`) == validation_token (hash_equals),
 *       c. reference_id harus menunjuk tagihan flip yang masih pending,
 *       d. RE-VERIFIKASI ke Flip (GET /v3/pwf/{bill_id}/payment) — nominal,
 *          status, dan bill_link_id dibuktikan server Flip, bukan body callback,
 *       e. kredit saldo idempotent & atomic.
 *
 * KEAMANAN (fail-closed, standar audit Tio 2026-10-17):
 *  - Config kosong → semua operasi ditolak (tidak ada trx, tidak ada kredit).
 *  - Flip TIDAK menandatangani body callback. Karena itu token statis saja
 *    TIDAK cukup: kredit selalu menunggu hasil re-verifikasi ke API Flip.
 *    Bila token bocor, penyerang tetap tidak bisa mengkredit tanpa transaksi
 *    asli yang benar-benar sukses di sisi Flip.
 *  - Nominal WAJIB sama dengan record DB (anti manipulasi nominal).
 *  - bill_link_id callback harus cocok dengan yang tersimpan di DB, dan
 *    trx `id` (bigint 19 digit) unik — satu transaksi hanya mengkredit 1 order.
 *  - Kredit: DB::transaction + lockForUpdate Topup & Student + guard status
 *    (pending atau expired untuk pembayaran telat).
 *  - Detail exception tidak pernah dikirim ke klien (anti info disclosure).
 */
class FlipTopupService
{
    public const METHOD = 'flip';

    /**
     * Status bill Flip yang berarti UANG SUDAH DITERIMA.
     *
     * Dokumentasi Accept Payment v3: `status` pada bill/payment bernilai
     * "SUCCESSFUL" setelah pembayaran sukses; "PENDING" saat belum dibayar.
     */
    private const STATUS_SUCCESSFUL = 'SUCCESSFUL';
    private const STATUS_PENDING = 'PENDING';

    /** Perbandingan nominal: toleransi pembulatan rupiah penuh. */
    private const AMOUNT_EPSILON = 0.01;

    // ------------------------------------------------------------------
    // KONFIGURASI (fail-closed)
    // ------------------------------------------------------------------

    public function available(): bool
    {
        return $this->secretKey() !== '' && $this->validationToken() !== '';
    }

    private function secretKey(): string
    {
        return trim((string) config('kantin.flip.secret_key'));
    }

    public function validationToken(): string
    {
        return trim((string) config('kantin.flip.validation_token'));
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('kantin.flip.base_url', 'https://bigflip.id/big_api'), '/');
    }

    /**
     * URL halaman checkout Flip (BUKAN API). Memakai link_url dari response
     * bila ada; kalau tidak, susun dari link_id.
     *
     * Staging Flip memakai domain staging yang berbeda dari production —
     * karena itu domain TIDAK di-hardcode di sini, melainkan diturunkan dari
     * `base_url` yang diberikan PIC Flip. Fallback: bigflip.id.
     */
    public function checkoutBaseUrl(): string
    {
        $host = parse_url($this->baseUrl(), PHP_URL_HOST) ?: 'bigflip.id';

        // big_sandbox_api/big_api → big_sandbox_link/big_link (production: big_link).
        $linkHost = preg_replace('/^(big)(_sandbox)?_api$/', '$1$2_link', $host);

        return 'https://' . $linkHost;
    }

    // ------------------------------------------------------------------
    // 1. BUAT PEMBAYARAN (redirect)
    // ------------------------------------------------------------------

    /**
     * Ambil URL checkout untuk tagihan yang SUDAH ada (tombol "Lanjutkan
     * Pembayaran" di riwayat).
     *
     * Kenapa bukan sekadar mengembalikan payment_url tersimpan: tagihan yang
     * dibuat sebelum kolom payment_url terisi tidak punya tautan. Karena itu
     * kita minta Flip membuatkan sesi bayar untuk reference_id yang SAMA
     * (order_id). reference_id tetap sama → callback, anti-replay, dan
     * rekonsiliasi mengenali tagihan ini sebagai tagihan yang sama, sehingga
     * saldo tidak bisa masuk dua kali.
     *
     * @return array{url:string,session_id:?string}|null
     */
    public function resumePayment(Topup $topup): ?array
    {
        return $this->createPayment($topup);
    }

    /**
     * Buat bill link di Flip & kembalikan URL checkout.
     *
     * @return array{url:string,session_id:?string}|null null bila gagal.
     */
    public function createPayment(Topup $topup): ?array
    {
        if (! $this->available()) {
            Log::error('Flip createPayment DITOLAK: config kosong (fail-closed).');
            return null;
        }

        $amount = (int) round((float) $topup->amount);

        // Ketiga syarat Flip: minimum Rp 10.000 dan amount wajib ada pada step
        // checkout_seamless. Nilai di bawah minimum akan ditolak API.
        if ($amount < 10000) {
            Log::error('Flip createPayment DITOLAK: nominal di bawah minimum Flip.', [
                'order_id' => $topup->order_id,
                'amount' => $amount,
            ]);
            return null;
        }

        $student = $topup->student;
        $parent = $topup->parentUser;

        $payload = [
            // checkout_seamless: ortu TIDAK perlu mengisi data lagi di Flip,
            // langsung memilih metode bayar. Paling sedikit friksi untuk ortu.
            'step' => 'checkout_seamless',
            'title' => (string) config('kantin.flip.title', 'Top Up Saldo Kantin'),
            'type' => 'SINGLE',
            'amount' => $amount,
            // Flip membatasi reference_id 64 karakter; order_id kita <= 20.
            'reference_id' => (string) $topup->order_id,
            'redirect_url' => (string) config('kantin.flip.redirect_url'),
            'expired_date' => $this->expiryDate(),
            'sender_name' => (string) config('kantin.flip.sender_name', 'Kantin Kaffah'),
            'sender_email' => $this->senderEmail($parent),
        ];

        if ($student) {
            $payload['item_details'] = [[
                'id' => (string) $topup->order_id,
                'name' => 'Top Up Saldo Kantin - ' . mb_substr((string) $student->name, 0, 50),
                'qty' => 1,
                'price' => $amount,
                'url' => (string) config('kantin.flip.redirect_url'),
            ]];
        }

        $result = $this->request('POST', '/v3/pwf/bill', $payload);

        if ($result === null) {
            return null;
        }

        // link_id WAJIB string: per 10 Apr 2026 menjadi 19 digit dan akan
        // terpotong/terbulatkan bila diperlakukan sebagai angka.
        $linkId = $this->idToString($result['link_id'] ?? null);
        $linkUrl = $result['link_url'] ?? null;

        if ($linkId === null) {
            Log::error('Flip createPayment: link_id tidak ada pada response.', [
                'order_id' => $topup->order_id,
            ]);
            return null;
        }

        if (! is_string($linkUrl) || ! str_starts_with($linkUrl, 'https://')) {
            // Flip kadang hanya mengembalikan link_id. Bangun URL checkout
            // dari domain yang memang dipakai environment ini.
            $linkUrl = $this->checkoutBaseUrl() . '/' . rawurlencode($linkId);
        }

        return [
            'url' => $linkUrl,
            'session_id' => $linkId,
        ];
    }

    /**
     * Batas waktu bayar dalam format Flip: `YYYY-MM-DD HH:mm` (WIB).
     *
     * Disamakan dengan masa berlaku internal (topup_expiry_minutes, default
     * 24 jam) supaya tagihan tidak bisa dibayar setelah sistem menutupnya —
     * kalau tetap terjadi, itu tercatat sebagai pembayaran telat.
     */
    private function expiryDate(): string
    {
        $minutes = max(5, (int) config('kantin.parent_portal.topup_expiry_minutes', 1440));

        return now()->addMinutes($minutes)->format('Y-m-d H:i');
    }

    /**
     * Email pengirim wajib menurut Flip, tetapi akun portal orang tua tidak
     * punya email (users.email = NULL). Jangan kirim string kosong.
     */
    private function senderEmail($parent): string
    {
        $email = is_object($parent) ? trim((string) ($parent->email ?? '')) : '';

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }

        // Alamat milik sekolah, bukan email palsu acak — aman untuk audit.
        $host = parse_url((string) config('app.url', 'https://kantin.kaffahislamicschool.sch.id'), PHP_URL_HOST)
            ?: 'kantin.kaffahislamicschool.sch.id';

        return 'noreply@' . $host;
    }

    // ------------------------------------------------------------------
    // 2. CALLBACK / WEBHOOK
    // ------------------------------------------------------------------

    /**
     * Proses callback dari Flip. Return [httpStatus, payloadResponse].
     *
     * Flip mengirim ulang bila response bukan 2xx, jadi semua jalur yang sudah
     * diproses (sukses maupun diabaikan karena tidak relevan) menjawab 200
     * dengan jelas. Yang menjawab non-2xx hanya kegagalan yang MEMANG layak
     * di-retry (config kosong / gangguan koneksi ke API Flip).
     */
    public function handleNotification(array $data, array $headers = [], string $rawBody = ''): array
    {
        if (! $this->available()) {
            Log::error('Flip callback DITOLAK: config kosong (fail-closed).');
            return [503, ['status' => 'error', 'message' => 'Gateway not configured']];
        }

        // a. Token callback (fail-closed). Flip mengirim token statis di header;
        //    nama header berbeda antar versi dokumentasi — terima keduanya.
        $provided = '';
        foreach (['token', 'x-callback-token', 'x-flip-token', 'x-verification-token', 'validation_token'] as $name) {
            if (! empty($headers[$name])) {
                $provided = (string) $headers[$name];
                break;
            }
        }

        // Sebagian integrasi mengirim token di body. Terima sebagai cadangan,
        // TETAP dengan perbandingan konstan-waktu.
        if ($provided === '' && ! empty($data['token'])) {
            $provided = (string) $data['token'];
        }

        if (! $this->verifyCallbackToken($provided)) {
            Log::warning('Flip callback DITOLAK: token tidak valid.', [
                'ip' => request()->ip(),
                'has_token' => $provided !== '',
            ]);
            return [401, ['status' => 'error', 'message' => 'Invalid token']];
        }

        // b. company_id harus milik kita (bila dikirim Flip DAN kita tahu milik kita).
        //
        // Tiga keadaan, sengaja dibedakan supaya guard ini tidak pernah "diam":
        //   1. Flip mengirim company_id + kita punya patokan  → WAJIB cocok (401).
        //   2. Flip mengirim company_id + patokan KOSONG      → tidak bisa diperiksa;
        //      dicatat ERROR supaya konfigurasi yang belum lengkap TERLIHAT
        //      (bukan lolos diam-diam seperti sebelumnya).
        //   3. Flip tidak mengirim company_id                 → bukan pelanggaran;
        //      callback v3 memang tidak selalu menyertakannya.
        // Token callback + re-verifikasi ke API Flip tetap jadi pertahanan utama.
        $companyId = $this->idToString($data['company_id'] ?? null);
        $expectedCompany = trim((string) config('kantin.flip.company_id', ''));

        if ($companyId !== null) {
            if ($expectedCompany === '') {
                Log::error('Flip callback: company_id dikirim tetapi FLIP_COMPANY_ID belum diisi — tidak dapat diverifikasi.', [
                    'company_id' => $companyId,
                ]);
            } elseif (! hash_equals($expectedCompany, $companyId)) {
                Log::warning('Flip callback DITOLAK: company_id bukan milik merchant ini.', [
                    'company_id' => $companyId,
                ]);
                return [401, ['status' => 'error', 'message' => 'Invalid company']];
            }
        }

        $status = strtoupper((string) ($data['status'] ?? ''));
        $referenceId = trim((string) ($data['reference_id'] ?? ''));
        $billLinkId = $this->idToString($data['bill_link_id'] ?? null);

        if ($referenceId === '') {
            Log::warning('Flip callback tanpa reference_id — diabaikan.');
            return [200, ['status' => 'ignored', 'message' => 'Missing reference_id']];
        }

        $topup = Topup::where('order_id', $referenceId)
            ->where('payment_method', self::METHOD)
            ->first();

        if (! $topup) {
            // Order tak dikenal: jangan retry, cukup catat.
            Log::warning('Flip callback untuk order tak dikenal — diabaikan.', [
                'reference_id' => $referenceId,
                'status' => $status,
            ]);
            return [200, ['status' => 'ignored', 'message' => 'Unknown reference']];
        }

        // c. Belum dibayar → tidak ada aksi (Flip akan mengirim lagi nanti).
        if ($status === self::STATUS_PENDING || $status === '') {
            return [200, ['status' => 'pending']];
        }

        if ($status !== self::STATUS_SUCCESSFUL) {
            Log::info('Flip callback status non-sukses — tidak ada kredit.', [
                'order_id' => $topup->order_id,
                'status' => $status,
            ]);
            return [200, ['status' => 'ok', 'credited' => false]];
        }

        // d. bill_link_id wajib cocok dengan yang tersimpan (anti salah-pasang).
        $storedLinkId = trim((string) $topup->gateway_session_id);
        if ($storedLinkId !== '' && $billLinkId !== null && ! hash_equals($storedLinkId, $billLinkId)) {
            Log::error('Flip callback DITOLAK: bill_link_id tidak cocok dengan DB.', [
                'order_id' => $topup->order_id,
                'callback' => $billLinkId,
                'db' => $storedLinkId,
            ]);
            return [400, ['status' => 'error', 'message' => 'Bill mismatch']];
        }

        // e. RE-VERIFIKASI ke Flip. Ini bukti sebenarnya — body callback tidak
        //    pernah dipercaya untuk soal uang.
        $verified = $this->verifyTransaction($billLinkId ?? $storedLinkId);

        if ($verified === null) {
            // Gangguan API / verifikasi gagal → minta Flip kirim ulang nanti.
            Log::error('Flip callback: re-verifikasi gagal, minta retry.', [
                'order_id' => $topup->order_id,
            ]);
            return [503, ['status' => 'error', 'message' => 'Verification unavailable']];
        }

        if (! $verified['paid']) {
            Log::warning('Flip: callback menyatakan sukses tetapi API Flip tidak.', [
                'order_id' => $topup->order_id,
                'verified_status' => $verified['status'],
            ]);
            return [200, ['status' => 'ok', 'credited' => false]];
        }

        if (! $this->amountMatches((float) $topup->amount, $verified['amount'])) {
            Log::error('Flip amount TIDAK cocok dengan DB.', [
                'order_id' => $topup->order_id,
                'verified_amount' => $verified['amount'],
                'db' => (float) $topup->amount,
            ]);
            return [400, ['status' => 'error', 'message' => 'Amount mismatch']];
        }

        // f. Kredit saldo (idempotent & atomic).
        //    $verifiedFunds=true: status & nominal sudah dibuktikan server Flip,
        //    sehingga pembayaran telat (status lokal 'expired') tetap dikredit.
        $trxId = $verified['trx_id'] !== '' ? $verified['trx_id'] : (string) ($data['id'] ?? '');
        $credited = $this->creditTopup($topup, $trxId, true);

        return [200, ['status' => 'ok', 'credited' => $credited]];
    }

    /**
     * Bandingkan token callback dengan validation_token (konstan-waktu).
     */
    public function verifyCallbackToken(string $provided): bool
    {
        $expected = $this->validationToken();
        $provided = trim($provided);

        if ($expected === '' || $provided === '') {
            return false;
        }

        return hash_equals($expected, $provided);
    }

    /**
     * Cek transaksi langsung ke Flip: GET /v3/pwf/{bill_id}/payment.
     *
     * @return array{status:string,paid:bool,amount:float,trx_id:string}|null
     *         null bila request gagal / tidak dapat dipercaya.
     */
    public function verifyTransaction(string $billId): ?array
    {
        if (! $this->available() || $billId === '') {
            return null;
        }

        $result = $this->request('GET', '/v3/pwf/' . rawurlencode($billId) . '/payment');

        if ($result === null) {
            return null;
        }

        // Response berupa array transaksi; ambil transaksi SUCCESSFUL terbaru.
        $rows = $this->normalizePaymentRows($result);

        if ($rows === []) {
            return ['status' => self::STATUS_PENDING, 'paid' => false, 'amount' => 0.0, 'trx_id' => ''];
        }

        $paidRows = array_values(array_filter($rows, function ($row) {
            return strtoupper((string) ($row['status'] ?? '')) === self::STATUS_SUCCESSFUL;
        }));

        if ($paidRows === []) {
            return [
                'status' => strtoupper((string) ($rows[0]['status'] ?? self::STATUS_PENDING)),
                'paid' => false,
                'amount' => 0.0,
                'trx_id' => '',
            ];
        }

        usort($paidRows, function ($a, $b) {
            return $this->idToString($b['id'] ?? null) <=> $this->idToString($a['id'] ?? null);
        });

        $row = $paidRows[count($paidRows) - 1];

        return [
            'status' => self::STATUS_SUCCESSFUL,
            'paid' => true,
            'amount' => (float) ($row['amount'] ?? 0),
            'trx_id' => (string) $this->idToString($row['id'] ?? null),
        ];
    }

    /**
     * Bentuk response GET payment bisa berupa list langsung, atau dibungkus
     * key (data/payments/transactions). Semua varian dinormalkan.
     *
     * @return array<int,array<string,mixed>>
     */
    private function normalizePaymentRows(array $result): array
    {
        // List langsung: [ {...}, {...} ]
        if (array_is_list($result) && isset($result[0]) && is_array($result[0])) {
            return $result;
        }

        foreach (['data', 'payments', 'transactions', 'items'] as $key) {
            if (isset($result[$key]) && is_array($result[$key])) {
                $inner = $result[$key];

                if (array_is_list($inner) && isset($inner[0]) && is_array($inner[0])) {
                    return $inner;
                }

                // Bungkus berlapis: data → list.
                if (isset($inner[0])) {
                    return array_values(array_filter($inner, 'is_array'));
                }

                // Satu objek tunggal.
                return [$inner];
            }
        }

        // Objek tunggal (mis. hanya satu transaksi).
        if (isset($result['id']) || isset($result['status'])) {
            return [$result];
        }

        return [];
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
    public function creditTopup(Topup $topup, string $trxId = '', bool $verifiedFunds = false): bool
    {
        return DB::transaction(function () use ($topup, $trxId, $verifiedFunds): bool {
            $locked = Topup::where('order_id', $topup->order_id)->lockForUpdate()->first();

            if (! $locked) {
                return false;
            }

            $lateExpired = $locked->status === Topup::STATUS_EXPIRED;

            if ($lateExpired && ! $verifiedFunds) {
                Log::error('Flip credit DITOLAK: tagihan kedaluwarsa tanpa bukti dana.', [
                    'order_id' => $locked->order_id,
                ]);
                return false;
            }

            // Guard status: hanya pending (atau expired dengan bukti dana) yang
            // boleh dikredit. Success/failed → idempotent skip.
            if ($locked->status !== Topup::STATUS_PENDING && ! $lateExpired) {
                Log::info('Flip credit dilewati: status bukan pending.', [
                    'order_id' => $locked->order_id,
                    'status' => $locked->status,
                    'trx_id' => $trxId,
                ]);
                return false;
            }

            // Anti-replay: satu transaksi Flip hanya boleh mengkredit satu order.
            // Dicocokkan ke kolom khusus gateway_trx_id, bukan pola teks di
            // review_note (teks bebas bisa berubah kapan saja).
            if ($trxId !== '') {
                $used = Topup::where('payment_method', self::METHOD)
                    ->where('gateway_trx_id', $trxId)
                    ->where('id', '!=', $locked->id)
                    ->exists();

                if ($used) {
                    Log::error('Flip trx_id sudah dipakai topup lain (replay).', [
                        'order_id' => $locked->order_id,
                        'trx_id' => $trxId,
                    ]);
                    return false;
                }
            }

            $student = Student::where('id', $locked->student_id)->lockForUpdate()->first();
            if (! $student) {
                Log::error('Flip credit: siswa tidak ditemukan.', ['order_id' => $locked->order_id]);
                return false;
            }

            $oldBalance = (float) $student->wallet_balance;
            $amount = (float) $locked->amount;
            $newBalance = $oldBalance + $amount;

            $paidAt = now();

            $locked->status = Topup::STATUS_SUCCESS;
            $locked->paid_at = $paidAt;
            $locked->gateway_trx_id = $trxId !== '' ? $trxId : $locked->gateway_trx_id;
            $locked->reviewed_at = $paidAt;
            $locked->review_note = ($lateExpired ? 'Pembayaran TELAT setelah kedaluwarsa' : 'Pembayaran Flip terverifikasi')
                . ($trxId !== '' ? ' (trx:' . $trxId . ')' : '');
            $locked->save();

            if ($lateExpired) {
                // Dicatat terpisah agar admin melihatnya di tabel activity_logs,
                // bukan hanya di file log.
                Log::warning('Flip: pembayaran telat diterima setelah tagihan kedaluwarsa.', [
                    'order_id' => $locked->order_id,
                    'amount' => $amount,
                ]);

                ActivityLogger::record('topup_late_payment', $locked, [
                    'description' => 'Pembayaran telat diterima: ' . $locked->order_id . ' (flip)',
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
                'description' => 'Topup Online via Flip (Order: ' . $locked->order_id . ')',
            ]);

            Log::info('Flip topup dikreditkan.', [
                'order_id' => $locked->order_id,
                'trx_id' => $trxId,
                'amount' => $amount,
                'new_balance' => $newBalance,
            ]);

            // TRACKING LOG: topup gateway (bukti lengkap ada di dashboard Flip).
            ActivityLogger::recordMoney('topup_gateway', $student, $amount, $oldBalance, $newBalance, [
                'description' => 'Top Up Online via Flip',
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
     * Kirim request ke Flip API (Basic auth dari secret key).
     *
     * Flip memakai `Authorization: Basic base64(secret_key . ':')` — bukan
     * signature per-request. Konsekuensinya tidak ada proteksi replay di level
     * HTTP; semua anti-replay dilakukan di creditTopup (trx_id unik).
     *
     * @param  array<string,mixed>|null  $payload
     * @return array<string,mixed>|null Body JSON bila sukses.
     */
    private function request(string $method, string $path, ?array $payload = null): ?array
    {
        $headers = [
            'Authorization' => 'Basic ' . base64_encode($this->secretKey() . ':'),
            'Accept' => 'application/json',
        ];

        // Form-urlencoded sesuai dokumentasi Flip (`Content-Type:
        // application/x-www-form-urlencoded`). Array bersarang dikirim sebagai
        // JSON string supaya `item_details` sampai utuh.
        $options = [];
        if ($payload !== null) {
            $form = [];
            foreach ($payload as $key => $value) {
                $form[$key] = is_array($value) ? json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : $value;
            }
            $headers['Content-Type'] = 'application/x-www-form-urlencoded';
            $options['form_params'] = $form;
        }

        try {
            $response = Http::withHeaders($headers)
                ->timeout(30)
                ->send($method, $this->baseUrl() . $path, $options);
        } catch (\Throwable $e) {
            Log::error('Flip request gagal: ' . $e->getMessage(), ['path' => $path]);
            return null;
        }

        $json = $response->json();

        if (! $response->successful() || ! is_array($json)) {
            Log::warning('Flip request ditolak.', [
                'path' => $path,
                'http' => $response->status(),
                'message' => is_array($json) ? ($json['message'] ?? $json['errors'] ?? null) : null,
            ]);
            return null;
        }

        return $json;
    }

    /**
     * ID Flip (link_id, bill_link_id, id) bisa berupa angka 19 digit.
     * Cast float dari json_decode akan merusak angka besar, jadi integer
     * diubah ke string APA ADANYA dan float ditolak.
     */
    private function idToString($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            return trim($value) === '' ? null : trim($value);
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            // Sudah kehilangan presisi → jangan dipakai.
            Log::error('Flip: ID diterima sebagai float (presisi hilang).', ['value' => $value]);
            return null;
        }

        return null;
    }
}
