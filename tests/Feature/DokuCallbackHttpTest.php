<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Topup;
use App\Models\User;
use App\Services\DokuTopupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * GATEWAY DOKU — UJI LEWAT HTTP SUNGGUHAN.
 *
 * Menembak `POST /api/topup/doku/notification` seperti server Doku,
 * dan memakai Check Status (GET /orders/v1/status/{invoice}) sebagai
 * satu-satunya bukti uang.
 *
 * Yang dikunci di sini:
 *  1. Kredensial kosong        → 503 dan TIDAK ada kredit (fail-closed).
 *  2. Client-Id asing          → 401, tidak ada kredit.
 *  3. Signature salah          → 401, tidak ada kredit.
 *  4. Body callback PALSU      → tidak dikredit; keputusan dari Check Status.
 *  5. Callback BERULANG        → saldo hanya bertambah SEKALI (idempotent).
 *  6. Nominal Check Status ≠ DB→ ditolak.
 *  7. Invoice tak dikenal      → diabaikan (200), tidak ada kredit.
 *  8. Pembayaran telat (tagihan expired) tetap dikredit karena terbukti.
 *
 * TIDAK ADA jaringan keluar: semua HTTP di-fake dan stray request dilarang.
 */
class DokuCallbackHttpTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/topup/doku/notification';
    private const CLIENT_ID = 'MCH-0001-10791114622547';
    private const SECRET = 'dummy-doku-secret-key';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'kantin.doku.client_id' => self::CLIENT_ID,
            'kantin.doku.secret_key' => self::SECRET,
            'kantin.doku.base_url' => 'https://api-sandbox.doku.com',
        ]);

        Http::preventStrayRequests();
    }

    // ------------------------------------------------------------------
    // FIXTURES
    // ------------------------------------------------------------------

    private function siswa(): Student
    {
        $kelas = SchoolClass::create([
            'name' => 'Kelas ' . uniqid(),
            'daily_limit_regular' => 100000,
            'daily_limit_free_day' => 100000,
        ]);

        return Student::create([
            'class_id' => $kelas->id,
            'name' => 'Anak ' . uniqid(),
            'nis' => 'NIS-' . uniqid(),
            'date_of_birth' => '2015-05-10',
        ]);
    }

    private function tagihan(Student $siswa, float $nominal = 50000, string $status = Topup::STATUS_PENDING): Topup
    {
        return Topup::create([
            'order_id' => Topup::generateOrderId((int) $siswa->id),
            'student_id' => $siswa->id,
            'parent_id' => User::factory()->create()->id,
            'amount' => $nominal,
            'payment_method' => DokuTopupService::METHOD,
            'status' => $status,
        ]);
    }

    /** Body notification seperti yang dikirim Doku. */
    private function body(Topup $topup, string $status = 'SUCCESS'): array
    {
        return [
            'order' => [
                'invoice_number' => (string) $topup->order_id,
                'amount' => (int) round((float) $topup->amount),
            ],
            'transaction' => [
                'status' => $status,
                'original_request_id' => 'a7b6b92b-e553-4810-8b46-945270b732ea',
            ],
        ];
    }

    /**
     * Header signature yang SAH menurut service (supaya yang diuji adalah
     * logika notifikasinya, bukan cara tes menghitung HMAC).
     */
    private function signedHeaders(string $rawBody, ?string $clientId = null): array
    {
        $service = app(DokuTopupService::class);
        $requestId = '479b663f-5c9d-400d-8e80-3e548a8f7639';
        $timestamp = '2020-08-11T08:45:42Z';
        $target = '/api/topup/doku/notification';

        // Client-Id pada signature harus ikut clientId yang dipakai request,
        // jadi hitung dengan config sementara bila berbeda.
        $original = config('kantin.doku.client_id');
        if ($clientId !== null) {
            config(['kantin.doku.client_id' => $clientId]);
        }

        $signature = $service->signature($requestId, $timestamp, $target, $service->digest($rawBody));

        config(['kantin.doku.client_id' => $original]);

        return [
            'Client-Id' => $clientId ?? self::CLIENT_ID,
            'Request-Id' => $requestId,
            'Request-Timestamp' => $timestamp,
            'Signature' => $signature,
        ];
    }

    private function kirim(array $body, array $headers = [])
    {
        return $this->postJson(self::ENDPOINT, $body, $headers);
    }

    // ------------------------------------------------------------------
    // 1. FAIL-CLOSED
    // ------------------------------------------------------------------

    public function test_kredensial_kosong_menolak_callback_tanpa_kredit(): void
    {
        config(['kantin.doku.client_id' => '', 'kantin.doku.secret_key' => '']);

        $siswa = $this->siswa();
        $tagihan = $this->tagihan($siswa);
        $saldoAwal = (float) $siswa->fresh()->wallet_balance;

        $this->kirim($this->body($tagihan))->assertStatus(503);

        $this->assertSame($saldoAwal, (float) $siswa->fresh()->wallet_balance);
        $this->assertSame(Topup::STATUS_PENDING, $tagihan->fresh()->status);
    }

    // ------------------------------------------------------------------
    // 2. CLIENT-ID ASING
    // ------------------------------------------------------------------

    public function test_client_id_asing_ditolak(): void
    {
        $siswa = $this->siswa();
        $tagihan = $this->tagihan($siswa);
        $saldoAwal = (float) $siswa->fresh()->wallet_balance;

        $body = $this->body($tagihan);
        $raw = json_encode($body, JSON_UNESCAPED_SLASHES);

        // Signature sah untuk client_id PENYERANG, bukan merchant kita.
        $headers = $this->signedHeaders($raw, 'MCH-9999-PENYERANG');

        $this->postJson(self::ENDPOINT, $body, $headers)->assertStatus(401);

        $this->assertSame($saldoAwal, (float) $siswa->fresh()->wallet_balance);
        $this->assertSame(Topup::STATUS_PENDING, $tagihan->fresh()->status);
    }

    // ------------------------------------------------------------------
    // 3. SIGNATURE SALAH
    // ------------------------------------------------------------------

    public function test_signature_salah_ditolak_tanpa_kredit(): void
    {
        $siswa = $this->siswa();
        $tagihan = $this->tagihan($siswa);
        $saldoAwal = (float) $siswa->fresh()->wallet_balance;

        $this->kirim($this->body($tagihan), [
            'Client-Id' => self::CLIENT_ID,
            'Request-Id' => '479b663f-5c9d-400d-8e80-3e548a8f7639',
            'Request-Timestamp' => '2020-08-11T08:45:42Z',
            'Signature' => 'HMACSHA256=AAAAbbbbCCCCddddEEEEffffGGGGhhhhIIIIjjjj=',
        ])->assertStatus(401);

        $this->assertSame($saldoAwal, (float) $siswa->fresh()->wallet_balance);
        $this->assertSame(Topup::STATUS_PENDING, $tagihan->fresh()->status);
    }

    // ------------------------------------------------------------------
    // 4. CALLBACK PALSU — keputusan dari Check Status, bukan body
    // ------------------------------------------------------------------

    public function test_body_mengaku_success_tapi_doku_masih_pending_tidak_dikredit(): void
    {
        $siswa = $this->siswa();
        $tagihan = $this->tagihan($siswa);
        $saldoAwal = (float) $siswa->fresh()->wallet_balance;

        // Doku (Check Status) menjawab PENDING walaupun body bilang SUCCESS.
        Http::fake([
            'api-sandbox.doku.com/orders/v1/status/*' => Http::response([
                'order' => [
                    'invoice_number' => (string) $tagihan->order_id,
                    'amount' => (int) round((float) $tagihan->amount),
                ],
                'transaction' => ['status' => 'PENDING'],
            ], 200),
        ]);

        $body = $this->body($tagihan);
        $raw = json_encode($body, JSON_UNESCAPED_SLASHES);

        $this->postJson(self::ENDPOINT, $body, $this->signedHeaders($raw))
            ->assertStatus(200)
            ->assertJson(['credited' => false]);

        $this->assertSame($saldoAwal, (float) $siswa->fresh()->wallet_balance);
        $this->assertSame(Topup::STATUS_PENDING, $tagihan->fresh()->status);
    }

    // ------------------------------------------------------------------
    // 5. SUKSES + IDEMPOTENT
    // ------------------------------------------------------------------

    public function test_pembayaran_terbukti_mengkredit_saldo_dan_callback_berulang_tidak_menggandakan(): void
    {
        $siswa = $this->siswa();
        $tagihan = $this->tagihan($siswa, 50000);
        $saldoAwal = (float) $siswa->fresh()->wallet_balance;

        Http::fake([
            'api-sandbox.doku.com/orders/v1/status/*' => Http::response([
                'order' => [
                    'invoice_number' => (string) $tagihan->order_id,
                    'amount' => 50000,
                ],
                'transaction' => [
                    'status' => 'SUCCESS',
                    'original_request_id' => 'a7b6b92b-e553-4810-8b46-945270b732ea',
                ],
            ], 200),
        ]);

        $body = $this->body($tagihan);
        $raw = json_encode($body, JSON_UNESCAPED_SLASHES);
        $headers = $this->signedHeaders($raw);

        $this->postJson(self::ENDPOINT, $body, $headers)
            ->assertStatus(200)
            ->assertJson(['credited' => true]);

        $this->assertSame($saldoAwal + 50000, (float) $siswa->fresh()->wallet_balance);
        $this->assertSame(Topup::STATUS_SUCCESS, $tagihan->fresh()->status);

        // Doku mengirim ulang notification yang sama → TIDAK menambah saldo.
        $this->postJson(self::ENDPOINT, $body, $headers)
            ->assertStatus(200)
            ->assertJson(['credited' => false]);

        $this->assertSame($saldoAwal + 50000, (float) $siswa->fresh()->wallet_balance);
    }

    // ------------------------------------------------------------------
    // 6. NOMINAL TIDAK COCOK
    // ------------------------------------------------------------------

    public function test_nominal_check_status_berbeda_dengan_db_ditolak(): void
    {
        $siswa = $this->siswa();
        $tagihan = $this->tagihan($siswa, 50000);
        $saldoAwal = (float) $siswa->fresh()->wallet_balance;

        Http::fake([
            'api-sandbox.doku.com/orders/v1/status/*' => Http::response([
                'order' => [
                    'invoice_number' => (string) $tagihan->order_id,
                    'amount' => 1000, // Doku bilang cuma 1.000, DB 50.000
                ],
                'transaction' => ['status' => 'SUCCESS'],
            ], 200),
        ]);

        $body = $this->body($tagihan);
        $raw = json_encode($body, JSON_UNESCAPED_SLASHES);

        $this->postJson(self::ENDPOINT, $body, $this->signedHeaders($raw))
            ->assertStatus(400);

        $this->assertSame($saldoAwal, (float) $siswa->fresh()->wallet_balance);
        $this->assertSame(Topup::STATUS_PENDING, $tagihan->fresh()->status);
    }

    // ------------------------------------------------------------------
    // 7. INVOICE TAK DIKENAL
    // ------------------------------------------------------------------

    public function test_invoice_tak_dikenal_diabaikan_tanpa_memanggil_doku(): void
    {
        // Tidak ada fake: request keluar apa pun akan menggagalkan tes.
        Http::preventStrayRequests();

        $body = [
            'order' => ['invoice_number' => 'ORDER-YANG-TIDAK-ADA', 'amount' => 50000],
            'transaction' => ['status' => 'SUCCESS'],
        ];
        $raw = json_encode($body, JSON_UNESCAPED_SLASHES);

        $this->postJson(self::ENDPOINT, $body, $this->signedHeaders($raw))
            ->assertStatus(200)
            ->assertJson(['status' => 'ignored']);
    }

    // ------------------------------------------------------------------
    // 8. PEMBAYARAN TELAT
    // ------------------------------------------------------------------

    public function test_pembayaran_telat_setelah_tagihan_expired_tetap_dikredit(): void
    {
        $siswa = $this->siswa();
        $tagihan = $this->tagihan($siswa, 50000, Topup::STATUS_EXPIRED);
        $saldoAwal = (float) $siswa->fresh()->wallet_balance;

        Http::fake([
            'api-sandbox.doku.com/orders/v1/status/*' => Http::response([
                'order' => [
                    'invoice_number' => (string) $tagihan->order_id,
                    'amount' => 50000,
                ],
                'transaction' => [
                    'status' => 'SUCCESS',
                    'original_request_id' => 'late-trx-123',
                ],
            ], 200),
        ]);

        $body = $this->body($tagihan);
        $raw = json_encode($body, JSON_UNESCAPED_SLASHES);

        $this->postJson(self::ENDPOINT, $body, $this->signedHeaders($raw))
            ->assertStatus(200)
            ->assertJson(['credited' => true]);

        $this->assertSame($saldoAwal + 50000, (float) $siswa->fresh()->wallet_balance);
        $this->assertSame(Topup::STATUS_SUCCESS, $tagihan->fresh()->status);
    }

    // ------------------------------------------------------------------
    // 9. GANGGUAN CHECK STATUS → 503 supaya Doku mengirim ulang
    // ------------------------------------------------------------------

    public function test_check_status_gagal_minta_doku_retry_tanpa_kredit(): void
    {
        $siswa = $this->siswa();
        $tagihan = $this->tagihan($siswa);
        $saldoAwal = (float) $siswa->fresh()->wallet_balance;

        Http::fake([
            'api-sandbox.doku.com/orders/v1/status/*' => Http::response(['message' => 'error'], 500),
        ]);

        $body = $this->body($tagihan);
        $raw = json_encode($body, JSON_UNESCAPED_SLASHES);

        $this->postJson(self::ENDPOINT, $body, $this->signedHeaders($raw))
            ->assertStatus(503);

        $this->assertSame($saldoAwal, (float) $siswa->fresh()->wallet_balance);
        $this->assertSame(Topup::STATUS_PENDING, $tagihan->fresh()->status);
    }
}
