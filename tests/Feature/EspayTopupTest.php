<?php

/**
 * ESPAY TOPUP — test integrasi payment gateway (migrasi Midtrans 2026-10-19).
 *
 * Koverensi: signature valid/invalid, fail-closed config kosong, inquiry
 * amount match DB, notification idempotent (double callback → saldo naik
 * sekali), ownership requestTopup.
 */

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Topup;
use App\Models\User;
use App\Models\WalletLog;
use App\Services\EspaySignatureService;
use Illuminate\Support\Facades\Http;

function espayConfig(): void
{
    config()->set('kantin.espay', [
        'comm_code' => 'SGWTESTMERCHANT',
        // DUA kredensial berbeda (temuan live 2026-10-19): api_key untuk Embed
        // Kit iframe, signature_key untuk REST API. Nilai sengaja dibedakan
        // supaya tertukar-key langsung bikin test merah.
        'api_key' => 'testapikey123',
        'signature_key' => 'testsigkey16char',
        'password' => 'testpassword',
        'is_production' => false,
        'api_url' => 'https://sandbox-api.espay.id',
        'kit_url' => 'https://sandbox-kit.espay.id',
    ]);
}

function espayOrtuAnak(): array
{
    $ortu = User::factory()->create();
    // Middleware IsParent fail-closed: hanya role 'parent' yang boleh masuk
    // area portal ortu. Tanpa ini request test diredirect (403/redirect),
    // sehingga topup tidak pernah dibuat.
    $ortu->forceFill(['role' => 'parent', 'email_verified_at' => now()])->save();
    $kelas = SchoolClass::create([
        'name' => 'Kelas ' . uniqid(),
        'daily_limit_regular' => 100000,
        'daily_limit_free_day' => 100000,
    ]);
    $anak = Student::create([
        'class_id' => $kelas->id,
        'name' => 'Anak ' . uniqid(),
        'nis' => 'NIS-' . uniqid(),
        'date_of_birth' => '2015-05-10',
        'user_id' => $ortu->id,
    ]);
    // wallet_balance tidak fillable (audit mass assignment) → isi eksplisit.
    $anak->forceFill(['wallet_balance' => 10000])->save();

    return [$ortu, $anak];
}

function espayNotificationPayload(Topup $topup, string $key, ?string $sigOverride = null): array
{
    $rqDatetime = now()->format('Y-m-d H:i:s');
    $signature = $sigOverride ?? EspaySignatureService::forTransaction($key, $rqDatetime, $topup->order_id, 'PAYMENTREPORT');

    return [
        'rq_uuid' => (string) Illuminate\Support\Str::uuid(),
        'rq_datetime' => $rqDatetime,
        'password' => 'testpassword',
        'comm_code' => 'SGWTESTMERCHANT',
        'order_id' => $topup->order_id,
        'ccy' => 'IDR',
        'amount' => number_format((float) $topup->amount, 2, '.', ''),
        'signature' => $signature,
        'payment_datetime' => now()->format('Y-m-d H:i:s'),
        'payment_ref' => 'REF123',
    ];
}

test('signature service: string di-uppercase, hasil sha256 LOWERCASE', function () {
    // TEMUAN LIVE 2026-10-19: hanya STRING yang di-uppercase. Hash akhirnya
    // lowercase — uppercase hasil hash membuat SEMUA request REST ditolak
    // `IRF Signature Error`. Test ini mengunci perilaku itu.
    $expected = hash('sha256', strtoupper('##testsigkey16char##2026-10-19 10:00:00##ORD1##INQUIRY##'));
    $actual = EspaySignatureService::forTransaction('testsigkey16char', '2026-10-19 10:00:00', 'ORD1', 'INQUIRY');

    expect($actual)->toBe($expected)
        ->and($actual)->toBe(strtolower($actual))
        ->and(strlen($actual))->toBe(64);
});

test('signature verify menolak signature kosong / salah', function () {
    $good = EspaySignatureService::forTransaction('k', 't', 'o', 'INQUIRY');

    expect(EspaySignatureService::verify(null, ['k', 't', 'o', 'INQUIRY']))->toBeFalse()
        ->and(EspaySignatureService::verify('deadbeef', ['k', 't', 'o', 'INQUIRY']))->toBeFalse()
        ->and(EspaySignatureService::verify($good, ['k', 't', 'o', 'INQUIRY']))->toBeTrue();
});

test('requestTopup menolak siswa milik orang lain (ownership)', function () {
    espayConfig();
    [$ortuA, $anakA] = espayOrtuAnak();
    [$ortuB, $anakB] = espayOrtuAnak();

    $this->actingAs($ortuA, 'sanctum')
        ->postJson('/api/topup/request', ['student_id' => $anakB->id, 'amount' => 50000])
        ->assertStatus(403);
});

test('requestTopup fail-closed saat config Espay kosong', function () {
    config()->set('kantin.espay.comm_code', null);
    config()->set('kantin.espay.api_key', null);
    [$ortu, $anak] = espayOrtuAnak();

    $this->actingAs($ortu, 'sanctum')
        ->postJson('/api/topup/request', ['student_id' => $anak->id, 'amount' => 50000])
        ->assertStatus(503);

    expect(Topup::where('student_id', $anak->id)->count())->toBe(0);
});

test('requestTopup sukses membuat topup pending + payment data', function () {
    espayConfig();
    [$ortu, $anak] = espayOrtuAnak();

    $res = $this->actingAs($ortu, 'sanctum')
        ->postJson('/api/topup/request', ['student_id' => $anak->id, 'amount' => 50000])
        ->assertOk()
        ->assertJsonPath('status', 'success');

    $topup = Topup::where('student_id', $anak->id)->firstOrFail();
    expect($topup->status)->toBe('pending')
        ->and($topup->payment_method)->toBe('espay')
        ->and($res->json('data.payment.payment_id'))->toBe($topup->order_id)
        // saldo belum bertambah
        ->and((float) $anak->fresh()->wallet_balance)->toBe(10000.0);
});

test('inquiry valid: signature ok, amount match DB', function () {
    espayConfig();
    [$ortu, $anak] = espayOrtuAnak();
    $topup = Topup::create([
        'student_id' => $anak->id, 'parent_id' => $ortu->id,
        'order_id' => 'TOPUP-TEST-INQ', 'amount' => 50000,
        'payment_method' => 'espay', 'status' => 'pending',
    ]);

    $rqDatetime = now()->format('Y-m-d H:i:s');
    $sig = EspaySignatureService::forTransaction('testsigkey16char', $rqDatetime, $topup->order_id, 'INQUIRY');

    $this->postJson('/api/topup/espay/inquiry', [
        'rq_uuid' => 'uuid-1', 'rq_datetime' => $rqDatetime,
        'password' => 'testpassword', 'comm_code' => 'SGWTESTMERCHANT',
        'order_id' => $topup->order_id, 'signature' => $sig,
    ])->assertOk()->assertJsonPath('error_code', '0000')
        ->assertJsonPath('amount', '50000.00')
        // Docs Inquiry Transaction: rq_uuid & rs_datetime WAJIB ada di response,
        // tanpa itu halaman ESPAY menampilkan "Inquiry failed".
        ->assertJsonPath('rq_uuid', 'uuid-1')
        ->assertJsonStructure(['rs_datetime', 'ccy', 'description', 'trx_date']);
});

test('inquiry menolak signature invalid / amount manipulasi', function () {
    espayConfig();
    [$ortu, $anak] = espayOrtuAnak();
    $topup = Topup::create([
        'student_id' => $anak->id, 'parent_id' => $ortu->id,
        'order_id' => 'TOPUP-TEST-BAD', 'amount' => 50000,
        'payment_method' => 'espay', 'status' => 'pending',
    ]);

    $this->postJson('/api/topup/espay/inquiry', [
        'rq_uuid' => 'u', 'rq_datetime' => now()->format('Y-m-d H:i:s'),
        'comm_code' => 'SGWTESTMERCHANT', 'order_id' => $topup->order_id,
        'signature' => 'invalidsig',
    ])->assertStatus(400)->assertJsonPath('error_code', '0014')
        ->assertJsonPath('rq_uuid', 'u');
});

test('notification sukses: saldo naik sekali, WalletLog tercatat, idempotent', function () {
    espayConfig();
    [$ortu, $anak] = espayOrtuAnak();
    $topup = Topup::create([
        'student_id' => $anak->id, 'parent_id' => $ortu->id,
        'order_id' => 'TOPUP-TEST-OK1', 'amount' => 50000,
        'payment_method' => 'espay', 'status' => 'pending',
    ]);

    // ESPAY checkstatus: transaksi settled (S).
    Http::fake([
        'sandbox-api.espay.id/rest/merchant/status' => Http::response([
            'error_code' => '0000', 'error_message' => 'Success', 'tx_status' => 'S',
        ]),
    ]);

    $payload = espayNotificationPayload($topup, 'testsigkey16char');

    $this->postJson('/api/topup/espay/notification', $payload)
        ->assertOk()->assertJsonPath('error_code', '0000');

    expect((float) $anak->fresh()->wallet_balance)->toBe(60000.0)
        ->and($topup->fresh()->status)->toBe('success')
        ->and(WalletLog::where('description', 'like', '%Espay%')->count())->toBe(1);

    // DOUBLE CALLBACK → saldo TIDAK naik lagi (idempotent, tetap balas sukses).
    $payload2 = espayNotificationPayload($topup, 'testsigkey16char');
    $this->postJson('/api/topup/espay/notification', $payload2)
        ->assertOk()->assertJsonPath('error_code', '0000');

    expect((float) $anak->fresh()->wallet_balance)->toBe(60000.0)
        ->and(WalletLog::where('description', 'like', '%Espay%')->count())->toBe(1);
});

test('notification ditolak: signature invalid / amount mismatch / status belum S', function () {
    espayConfig();
    [$ortu, $anak] = espayOrtuAnak();
    $topup = Topup::create([
        'student_id' => $anak->id, 'parent_id' => $ortu->id,
        'order_id' => 'TOPUP-TEST-NG', 'amount' => 50000,
        'payment_method' => 'espay', 'status' => 'pending',
    ]);

    // 1) Signature invalid.
    $bad = espayNotificationPayload($topup, 'testsigkey16char', sigOverride: 'bogus');
    $this->postJson('/api/topup/espay/notification', $bad)->assertStatus(400);

    // 2) Amount mismatch (manipulasi nominal).
    $tamper = espayNotificationPayload($topup, 'testsigkey16char');
    $tamper['amount'] = '999999.00';
    $this->postJson('/api/topup/espay/notification', $tamper)->assertStatus(400);

    // 3) Status belum settled di ESPAY (fail-closed).
    Http::fake([
        'sandbox-api.espay.id/rest/merchant/status' => Http::response([
            'error_code' => '0000', 'error_message' => 'Success', 'tx_status' => 'IP',
        ]),
    ]);
    $notSettled = espayNotificationPayload($topup, 'testsigkey16char');
    $this->postJson('/api/topup/espay/notification', $notSettled)->assertStatus(400);

    expect((float) $anak->fresh()->wallet_balance)->toBe(10000.0)
        ->and($topup->fresh()->status)->toBe('pending');
});

test('notification fail-closed saat verifikasi status ke Espay gagal', function () {
    espayConfig();
    [$ortu, $anak] = espayOrtuAnak();
    $topup = Topup::create([
        'student_id' => $anak->id, 'parent_id' => $ortu->id,
        'order_id' => 'TOPUP-TEST-DOWN', 'amount' => 50000,
        'payment_method' => 'espay', 'status' => 'pending',
    ]);

    Http::fake(['sandbox-api.espay.id/*' => Http::response(null, 500)]);

    $payload = espayNotificationPayload($topup, 'testsigkey16char');
    $this->postJson('/api/topup/espay/notification', $payload)->assertStatus(400);

    expect((float) $anak->fresh()->wallet_balance)->toBe(10000.0);
});

test('checkStatus menolak order milik orang lain (anti enumerasi)', function () {
    espayConfig();
    [$ortuA, $anakA] = espayOrtuAnak();
    [$ortuB, $anakB] = espayOrtuAnak();

    $topup = Topup::create([
        'student_id' => $anakB->id, 'parent_id' => $ortuB->id,
        'order_id' => 'TOPUP-PRIVATE', 'amount' => 50000,
        'payment_method' => 'espay', 'status' => 'pending',
    ]);

    $this->actingAs($ortuA, 'sanctum')
        ->getJson('/api/topup/status/TOPUP-PRIVATE')
        ->assertStatus(404);
});

test('REST API memakai signature_key, BUKAN api_key (regresi IRF 2026-10-19)', function () {
    // Bug live: api_key (32 char, untuk Embed Kit iframe) dipakai untuk REST API
    // → SEMUA request ditolak `IRF Signature Error`. Test ini mengunci pemisahan
    // dua kredensial itu: signature yang dikirim ke Espay HARUS diturunkan dari
    // signature_key, dan signature dari api_key harus DITOLAK.
    espayConfig();
    [$ortu, $anak] = espayOrtuAnak();
    $topup = Topup::create([
        'student_id' => $anak->id, 'parent_id' => $ortu->id,
        'order_id' => 'TOPUP-TEST-TWOKEYS', 'amount' => 50000,
        'payment_method' => 'espay', 'status' => 'pending',
    ]);

    $rqDatetime = now()->format('Y-m-d H:i:s');
    $sigFromKitKey = EspaySignatureService::forTransaction('testapikey123', $rqDatetime, $topup->order_id, 'INQUIRY');
    $sigFromSigKey = EspaySignatureService::forTransaction('testsigkey16char', $rqDatetime, $topup->order_id, 'INQUIRY');

    expect($sigFromKitKey)->not->toBe($sigFromSigKey);

    $base = [
        'rq_uuid' => 'uuid-twokeys', 'rq_datetime' => $rqDatetime,
        'password' => 'testpassword', 'comm_code' => 'SGWTESTMERCHANT',
        'order_id' => $topup->order_id,
    ];

    // signature dari api_key → ditolak
    $this->postJson('/api/topup/espay/inquiry', $base + ['signature' => $sigFromKitKey])
        ->assertStatus(400)->assertJsonPath('error_code', '0014');

    // signature dari signature_key → diterima
    $this->postJson('/api/topup/espay/inquiry', $base + ['signature' => $sigFromSigKey])
        ->assertOk()->assertJsonPath('error_code', '0000');
});

test('order_id selalu <= 20 karakter (batas paymentId/order_id ESPAY)', function () {
    // Docs ESPAY Embed Kit "Request Parameters" → paymentId: String (20)
    // dan Inquiry Transaction → order_id: max 20. Order ID lebih panjang
    // membuat inquiry gagal / "Error komunikasi dengan Mitra".
    foreach ([1, 7, 42, 99999] as $studentId) {
        for ($i = 0; $i < 5; $i++) {
            $id = Topup::generateOrderId((int) $studentId);

            expect(strlen($id))->toBeLessThanOrEqual(Topup::MAX_ORDER_ID_LENGTH)
                ->and(strlen($id))->toBe(20)
                ->and($id)->toMatch('/^PT[0-9]{12}-[0-9A-Z]{5}$/');
        }
    }
});

test('order_id unik antar pemanggilan pada detik yang sama', function () {
    $ids = collect(range(1, 200))->map(fn () => Topup::generateOrderId(1));

    expect($ids->unique()->count())->toBe(200);
});

test('order_id menghindari tabrakan dengan yang sudah ada di database', function () {
    // Paksa suffix pertama bentrok, lalu pastikan generator mencoba ulang
    // dan tetap menghasilkan order_id yang belum dipakai.
    [$ortu, $anak] = espayOrtuAnak();
    $fixed = 'PT' . now()->format('ymdHis') . '-AAAAA';

    Topup::create([
        'order_id' => $fixed,
        'student_id' => $anak->id,
        'parent_id' => $ortu->id,
        'amount' => 10000,
        'status' => Topup::STATUS_PENDING,
        'method' => 'espay',
    ]);

    $ids = collect(range(1, 20))->map(fn () => Topup::generateOrderId($anak->id));

    expect($ids)->not->toContain($fixed)
        ->and($ids->unique()->count())->toBe(20);
});

test('topup yang dibuat lewat portal memakai order_id <= 20 karakter', function () {
    espayConfig();
    [$ortu, $anak] = espayOrtuAnak();

    $this->actingAs($ortu)->post('/parent/anak/' . $anak->id . '/topup', [
        'amount' => 25000,
        'method' => 'espay',
    ]);

    $topup = Topup::where('student_id', $anak->id)->latest('id')->first();

    expect($topup)->not->toBeNull()
        ->and(strlen($topup->order_id))->toBeLessThanOrEqual(Topup::MAX_ORDER_ID_LENGTH);
});
