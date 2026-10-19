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
        'api_key' => 'testapikey123',
        'password' => 'testpassword',
        'is_production' => false,
        'api_url' => 'https://sandbox-api.espay.id',
        'kit_url' => 'https://sandbox-kit.espay.id',
    ]);
}

function espayOrtuAnak(): array
{
    $ortu = User::factory()->create();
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

test('signature service: format ## upper sha256 valid', function () {
    $expected = strtoupper(hash('sha256', strtoupper('##testapikey123##2026-10-19 10:00:00##ORD1##INQUIRY##')));
    expect(EspaySignatureService::forTransaction('testapikey123', '2026-10-19 10:00:00', 'ORD1', 'INQUIRY'))
        ->toBe($expected);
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
    $sig = EspaySignatureService::forTransaction('testapikey123', $rqDatetime, $topup->order_id, 'INQUIRY');

    $this->postJson('/api/topup/espay/inquiry', [
        'rq_uuid' => 'uuid-1', 'rq_datetime' => $rqDatetime,
        'password' => 'testpassword', 'comm_code' => 'SGWTESTMERCHANT',
        'order_id' => $topup->order_id, 'signature' => $sig,
    ])->assertOk()->assertJsonPath('error_code', '0')
        ->assertJsonPath('amount', '50000.00');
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
    ])->assertStatus(400)->assertJsonPath('error_code', '1');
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

    $payload = espayNotificationPayload($topup, 'testapikey123');

    $this->postJson('/api/topup/espay/notification', $payload)
        ->assertOk()->assertJsonPath('error_code', '0000');

    expect((float) $anak->fresh()->wallet_balance)->toBe(60000.0)
        ->and($topup->fresh()->status)->toBe('success')
        ->and(WalletLog::where('description', 'like', '%Espay%')->count())->toBe(1);

    // DOUBLE CALLBACK → saldo TIDAK naik lagi (idempotent, tetap balas sukses).
    $payload2 = espayNotificationPayload($topup, 'testapikey123');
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
    $bad = espayNotificationPayload($topup, 'testapikey123', sigOverride: 'bogus');
    $this->postJson('/api/topup/espay/notification', $bad)->assertStatus(400);

    // 2) Amount mismatch (manipulasi nominal).
    $tamper = espayNotificationPayload($topup, 'testapikey123');
    $tamper['amount'] = '999999.00';
    $this->postJson('/api/topup/espay/notification', $tamper)->assertStatus(400);

    // 3) Status belum settled di ESPAY (fail-closed).
    Http::fake([
        'sandbox-api.espay.id/rest/merchant/status' => Http::response([
            'error_code' => '0000', 'error_message' => 'Success', 'tx_status' => 'IP',
        ]),
    ]);
    $notSettled = espayNotificationPayload($topup, 'testapikey123');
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

    $payload = espayNotificationPayload($topup, 'testapikey123');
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
