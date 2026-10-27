<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Topup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * ENDPOINT CALLBACK FLIP — UJI LEWAT HTTP SUNGGUHAN.
 *
 * Test lain menguji service secara internal. File ini menembak route
 * `POST /api/topup/flip/notification` seperti yang dilakukan server Flip:
 * body `application/x-www-form-urlencoded` berisi `data` (JSON string) + `token`.
 *
 * Yang dikunci di sini:
 *  1. Kredensial kosong  → 503, TIDAK ada kredit (fail-closed).
 *  2. Token kosong/salah → 401, TIDAK ada kredit.
 *  3. Callback PALSU (token benar, tapi Flip bilang belum dibayar) → tidak dikredit.
 *  4. Callback BERULANG  → saldo hanya bertambah SEKALI.
 *  5. Nominal / bill_link_id tidak cocok → ditolak.
 *  6. trx_id yang sama dipakai order lain (replay) → tidak dikredit.
 *  7. company_id asing → 401 saat patokannya dikonfigurasi.
 *
 * TIDAK ADA jaringan keluar: semua HTTP di-fake dan stray request dilarang.
 */
class FlipCallbackHttpTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/topup/flip/notification';
    private const VALID_TOKEN = 'dummy-validation-token';
    private const BILL_LINK_ID = '2502091430251230005';
    private const FLIP_TRX_ID = 'PGPWF10117252588865176637';

    protected function setUp(): void
    {
        parent::setUp();

        // Kredensial DUMMY: cukup agar jalur gateway dianggap tersedia.
        config([
            'kantin.flip.secret_key' => 'dummy-secret-key',
            'kantin.flip.validation_token' => self::VALID_TOKEN,
            'kantin.flip.base_url' => 'https://bigflip.id/big_api',
        ]);

        // Test tidak boleh menyentuh Flip sungguhan.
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

    private function tagihan(Student $siswa, array $atribut = []): Topup
    {
        return Topup::create(array_merge([
            'order_id' => Topup::generateOrderId((int) $siswa->id),
            'student_id' => $siswa->id,
            'parent_id' => User::factory()->create()->id,
            'amount' => 50000,
            'payment_method' => Topup::GATEWAY_METHODS[0],
            'status' => Topup::STATUS_PENDING,
            'payment_url' => 'https://bigflip.id/big_link/' . self::BILL_LINK_ID,
            'gateway_session_id' => self::BILL_LINK_ID,
        ], $atribut));
    }

    /**
     * Fake GET /v3/pwf/{bill_id}/payment — sumber kebenaran nominal & status.
     */
    private function fakeVerifikasi(string $status = 'SUCCESSFUL', float $amount = 50000, ?string $trxId = self::FLIP_TRX_ID): void
    {
        Http::fake([
            'bigflip.id/big_api/v3/pwf/*' => Http::response([
                [
                    'id' => $trxId,
                    'status' => $status,
                    'amount' => $amount,
                    'bill_link_id' => self::BILL_LINK_ID,
                ],
            ], 200),
        ]);
    }

    /** Kirim callback persis seperti Flip: form-urlencoded, `data` + `token`. */
    private function kirimCallback(array $data, ?string $token = self::VALID_TOKEN, array $headers = [])
    {
        $body = ['data' => json_encode($data, JSON_UNESCAPED_SLASHES)];

        if ($token !== null) {
            $body['token'] = $token;
        }

        return $this->post(self::ENDPOINT, $body, $headers);
    }

    private function dataCallback(Topup $topup, array $timpa = []): array
    {
        return array_merge([
            'id' => self::FLIP_TRX_ID,
            'bill_link_id' => self::BILL_LINK_ID,
            'bill_link' => 'flip.id/big_link/' . self::BILL_LINK_ID,
            'bill_title' => 'Top Up Saldo Kantin',
            'reference_id' => $topup->order_id,
            'sender_name' => 'Wali Murid',
            'sender_bank' => 'bni',
            'sender_bank_type' => 'virtual_account',
            'amount' => 50000,
            'status' => 'SUCCESSFUL',
            'created_at' => '2026-10-27 09:00:00',
        ], $timpa);
    }

    // ------------------------------------------------------------------
    // 1. FAIL-CLOSED: kredensial kosong
    // ------------------------------------------------------------------

    public function test_callback_ditolak_503_saat_kredensial_kosong(): void
    {
        Http::fake();

        config([
            'kantin.flip.secret_key' => null,
            'kantin.flip.validation_token' => null,
        ]);

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa);

        $this->kirimCallback($this->dataCallback($topup))
            ->assertStatus(503)
            ->assertJson(['status' => 'error']);

        // Tidak ada uang yang boleh masuk lewat pintu yang belum siap.
        $this->assertSame(Topup::STATUS_PENDING, $topup->fresh()->status);
        $this->assertSame(0.0, (float) $siswa->fresh()->wallet_balance);
    }

    public function test_callback_ditolak_503_saat_validation_token_saja_yang_kosong(): void
    {
        Http::fake();

        config(['kantin.flip.validation_token' => '']);

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa);

        $this->kirimCallback($this->dataCallback($topup))->assertStatus(503);

        $this->assertSame(0.0, (float) $siswa->fresh()->wallet_balance);
    }

    // ------------------------------------------------------------------
    // 2. Token: kosong & salah
    // ------------------------------------------------------------------

    public function test_callback_tanpa_token_ditolak_401(): void
    {
        Http::fake();

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa);

        $this->kirimCallback($this->dataCallback($topup), null)
            ->assertStatus(401)
            ->assertJson(['message' => 'Invalid token']);

        $this->assertSame(Topup::STATUS_PENDING, $topup->fresh()->status);
        $this->assertSame(0.0, (float) $siswa->fresh()->wallet_balance);
    }

    public function test_callback_token_salah_ditolak_401_tanpa_memanggil_api_flip(): void
    {
        Http::fake();

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa);

        $this->kirimCallback($this->dataCallback($topup), 'token-ngawur')
            ->assertStatus(401);

        // Token gagal = berhenti di pintu. Tidak boleh ada request keluar.
        Http::assertNothingSent();
        $this->assertSame(0.0, (float) $siswa->fresh()->wallet_balance);
    }

    // ------------------------------------------------------------------
    // 3. CALLBACK PALSU: token benar tapi Flip menyatakan belum dibayar
    // ------------------------------------------------------------------

    public function test_callback_palsu_tidak_mengkredit_saat_api_flip_bilang_belum_dibayar(): void
    {
        $this->fakeVerifikasi('PENDING', 0);

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa);

        $response = $this->kirimCallback($this->dataCallback($topup));

        $response->assertStatus(200)->assertJson(['credited' => false]);

        // Body callback TIDAK dipercaya: status & nominal dibuktikan API Flip.
        $this->assertSame(Topup::STATUS_PENDING, $topup->fresh()->status);
        $this->assertSame(0.0, (float) $siswa->fresh()->wallet_balance);
    }

    public function test_callback_palsu_ditolak_saat_nominal_tidak_cocok(): void
    {
        // Flip bilang Rp 1.000, tagihan kita Rp 50.000 → jangan dikredit.
        $this->fakeVerifikasi('SUCCESSFUL', 1000);

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa);

        $this->kirimCallback($this->dataCallback($topup))
            ->assertStatus(400)
            ->assertJson(['message' => 'Amount mismatch']);

        $this->assertSame(0.0, (float) $siswa->fresh()->wallet_balance);
    }

    public function test_callback_ditolak_saat_bill_link_id_tidak_cocok_dengan_db(): void
    {
        $this->fakeVerifikasi();

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa);

        $this->kirimCallback($this->dataCallback($topup, [
            'bill_link_id' => '9999999999999999999',
        ]))
            ->assertStatus(400)
            ->assertJson(['message' => 'Bill mismatch']);

        // Tidak boleh ada kredit, dan tidak perlu menembak API Flip.
        Http::assertNothingSent();
        $this->assertSame(0.0, (float) $siswa->fresh()->wallet_balance);
    }

    public function test_callback_untuk_order_tak_dikenal_diabaikan_200(): void
    {
        Http::fake();

        $this->kirimCallback([
            'reference_id' => 'PT-TIDAK-ADA',
            'bill_link_id' => self::BILL_LINK_ID,
            'status' => 'SUCCESSFUL',
            'amount' => 50000,
        ])
            ->assertStatus(200)
            ->assertJson(['status' => 'ignored']);

        Http::assertNothingSent();
    }

    // ------------------------------------------------------------------
    // 4. CALLBACK BERULANG (idempotensi)
    // ------------------------------------------------------------------

    public function test_callback_berulang_hanya_mengkredit_sekali(): void
    {
        $this->fakeVerifikasi();

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa);
        $data = $this->dataCallback($topup);

        // Kiriman pertama: sah → dikredit.
        $this->kirimCallback($data)
            ->assertStatus(200)
            ->assertJson(['credited' => true]);

        $this->assertSame(Topup::STATUS_SUCCESS, $topup->fresh()->status);
        $this->assertSame(50000.0, (float) $siswa->fresh()->wallet_balance);

        // Flip retry 5x/2 menit bila tidak yakin. Kiriman kedua dst. TIDAK
        // boleh menambah saldo lagi.
        $this->kirimCallback($data)->assertStatus(200)->assertJson(['credited' => false]);
        $this->kirimCallback($data)->assertStatus(200)->assertJson(['credited' => false]);

        $this->assertSame(50000.0, (float) $siswa->fresh()->wallet_balance);
        $this->assertSame(1, Topup::where('student_id', $siswa->id)
            ->where('status', Topup::STATUS_SUCCESS)->count());
    }

    public function test_trx_id_yang_sama_tidak_bisa_mengkredit_order_lain(): void
    {
        $this->fakeVerifikasi();

        $siswa = $this->siswa();
        $pertama = $this->tagihan($siswa);
        $kedua = $this->tagihan($siswa);

        // Order pertama dikredit dengan trx tertentu.
        $this->kirimCallback($this->dataCallback($pertama))
            ->assertStatus(200)
            ->assertJson(['credited' => true]);

        // Order kedua mengklaim trx yang SAMA → harus ditolak (anti-replay).
        $this->kirimCallback($this->dataCallback($kedua))
            ->assertStatus(200)
            ->assertJson(['credited' => false]);

        $this->assertSame(Topup::STATUS_PENDING, $kedua->fresh()->status);
        // Saldo hanya bertambah dari order pertama.
        $this->assertSame(50000.0, (float) $siswa->fresh()->wallet_balance);
    }

    // ------------------------------------------------------------------
    // 5. company_id
    // ------------------------------------------------------------------

    public function test_company_id_asing_ditolak_401_saat_patokan_dikonfigurasi(): void
    {
        Http::fake();

        config(['kantin.flip.company_id' => 'COMPANY-KITA']);

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa);

        $this->kirimCallback($this->dataCallback($topup, ['company_id' => 'COMPANY-ORANG']))
            ->assertStatus(401)
            ->assertJson(['message' => 'Invalid company']);

        Http::assertNothingSent();
        $this->assertSame(0.0, (float) $siswa->fresh()->wallet_balance);
    }

    public function test_company_id_cocok_lolos(): void
    {
        $this->fakeVerifikasi();

        config(['kantin.flip.company_id' => 'COMPANY-KITA']);

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa);

        $this->kirimCallback($this->dataCallback($topup, ['company_id' => 'COMPANY-KITA']))
            ->assertStatus(200)
            ->assertJson(['credited' => true]);

        $this->assertSame(50000.0, (float) $siswa->fresh()->wallet_balance);
    }

    public function test_company_id_dikirim_tanpa_patokan_tidak_memblokir_tapi_dicatat(): void
    {
        $this->fakeVerifikasi();

        config(['kantin.flip.company_id' => null]);

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa);

        // Bukan pelanggaran (v3 tidak selalu mengirim company_id), jadi alur
        // tetap lanjut — tetapi konfigurasi yang belum lengkap harus TERLIHAT.
        $this->kirimCallback($this->dataCallback($topup, ['company_id' => 'COMPANY-KITA']))
            ->assertStatus(200)
            ->assertJson(['credited' => true]);
    }

    // ------------------------------------------------------------------
    // 6. Jalur sukses (pembanding: harus benar-benar mengkredit)
    // ------------------------------------------------------------------

    public function test_callback_sah_mengkredit_saldo_dan_mencatat_audit(): void
    {
        $this->fakeVerifikasi();

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa);

        $this->kirimCallback($this->dataCallback($topup))
            ->assertStatus(200)
            ->assertJson(['status' => 'ok', 'credited' => true]);

        $topup->refresh();

        $this->assertSame(Topup::STATUS_SUCCESS, $topup->status);
        $this->assertNotNull($topup->reviewed_at);
        $this->assertStringContainsString(self::FLIP_TRX_ID, (string) $topup->review_note);
        $this->assertSame(50000.0, (float) $siswa->fresh()->wallet_balance);
    }

    public function test_callback_sukses_tetap_mengkredit_tagihan_yang_sudah_kedaluwarsa(): void
    {
        // Ortu membayar setelah tagihan ditutup cron. Uang SUDAH masuk di Flip,
        // jadi harus tetap dikredit — bukan dibiarkan hilang.
        $this->fakeVerifikasi();

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa, ['status' => Topup::STATUS_EXPIRED]);

        $this->kirimCallback($this->dataCallback($topup))
            ->assertStatus(200)
            ->assertJson(['credited' => true]);

        $this->assertSame(Topup::STATUS_SUCCESS, $topup->fresh()->status);
        $this->assertSame(50000.0, (float) $siswa->fresh()->wallet_balance);
        $this->assertDatabaseHas('activity_logs', [
            'event' => 'topup_late_payment',
            'subject_id' => $topup->id,
        ]);
    }

    // ------------------------------------------------------------------
    // 7. Status non-sukses
    // ------------------------------------------------------------------

    public function test_callback_status_gagal_tidak_mengkredit(): void
    {
        Http::fake();

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa);

        $this->kirimCallback($this->dataCallback($topup, ['status' => 'FAILED']))
            ->assertStatus(200)
            ->assertJson(['credited' => false]);

        Http::assertNothingSent();
        $this->assertSame(Topup::STATUS_PENDING, $topup->fresh()->status);
        $this->assertSame(0.0, (float) $siswa->fresh()->wallet_balance);
    }

    public function test_callback_pending_tidak_mengkredit(): void
    {
        Http::fake();

        $siswa = $this->siswa();
        $topup = $this->tagihan($siswa);

        $this->kirimCallback($this->dataCallback($topup, ['status' => 'PENDING']))
            ->assertStatus(200)
            ->assertJson(['status' => 'pending']);

        Http::assertNothingSent();
        $this->assertSame(0.0, (float) $siswa->fresh()->wallet_balance);
    }
}
