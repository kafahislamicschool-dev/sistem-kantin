<?php

/**
 * IPAYMU TOPUP — test integrasi gateway ketiga (2026-10-19).
 *
 * Koverensi: signature callback valid/invalid, fail-closed config kosong,
 * amount mismatch, forged callback (status sukses tapi /transaction bilang
 * lain), idempotent (double callback → saldo naik sekali), expired → failed,
 * dan routing webhook (form-urlencoded maupun JSON).
 */

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Topup;
use App\Models\User;
use App\Services\IpaymuTopupService;
use Illuminate\Support\Facades\Http;

function ipaymuConfig(): void
{
    config()->set('kantin.ipaymu', [
        'va' => '0000007801177413',
        'api_key' => 'SANDBOXTESTKEY-0000-0000-0000-000000000000',
        'is_production' => false,
        'api_url' => 'https://sandbox.ipaymu.com/api/v2',
        'callback_url' => 'https://kantin.test/api/topup/ipaymu/notification',
        'return_url' => 'https://kantin.test/parent/topup/riwayat',
        'cancel_url' => 'https://kantin.test/parent/topup',
    ]);
}

function ipaymuOrtuAnak(): array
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
    $anak->forceFill(['wallet_balance' => 10000])->save();

    return [$ortu, $anak];
}

function ipaymuTopup(Student $anak, User $ortu, float $amount = 50000): Topup
{
    return Topup::create([
        'order_id' => 'PT-TEST-' . strtoupper(Illuminate\Support\Str::random(10)),
        'student_id' => $anak->id,
        'parent_id' => $ortu->id,
        'amount' => $amount,
        'payment_method' => IpaymuTopupService::METHOD,
        'status' => Topup::STATUS_PENDING,
    ]);
}

/**
 * Bangun payload callback + header resmi iPaymu.
 *
 * TEMUAN PRODUCTION 2026-10-19: signature dikirim di HEADER `X-Signature`,
 * BUKAN di body. Dan `sub_total` = nominal yang dibayar, sedangkan
 * `amount`/`total` sudah termasuk fee iPaymu.
 */
function ipaymuCallback(Topup $topup, array $overrides = [], ?string $signature = null): array
{
    $data = array_merge([
        'trx_id' => 'TRX' . rand(100000, 999999),
        'sid' => (string) Illuminate\Support\Str::uuid(),
        'reference_id' => $topup->order_id,
        'status' => 'berhasil',
        'status_code' => '1',
        'sub_total' => (string) (int) $topup->amount,
        'total' => (string) ((int) $topup->amount + 2300),
        'amount' => (string) ((int) $topup->amount + 2300),
        'fee' => '2300',
        'via' => 'qris',
    ], $overrides);

    if ($signature === null) {
        ksort($data);
        $signature = hash_hmac('sha256', json_encode($data), (string) config('kantin.ipaymu.va'));
    }

    return ['payload' => $data, 'headers' => ['X-Signature' => $signature]];
}

beforeEach(function () {
    ipaymuConfig();
});

it('fails closed when credentials are missing', function () {
    config()->set('kantin.ipaymu.va', '');
    config()->set('kantin.ipaymu.api_key', '');

    expect(app(IpaymuTopupService::class)->available())->toBeFalse();

    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu);

    Http::fake();

    expect(app(IpaymuTopupService::class)->createPayment($topup))->toBeNull();
    Http::assertNothingSent();
});

it('credits the wallet exactly once on a valid verified callback', function () {
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 50000);

    Http::fake([
        '*/transaction' => Http::response([
            'Status' => 200,
            'Success' => true,
            'Data' => ['Status' => 1, 'PaidStatus' => 'paid', 'SubTotal' => 50000, 'Amount' => 52300],
        ], 200),
    ]);

    $cb = ipaymuCallback($topup);
    [$status, $body] = app(IpaymuTopupService::class)->handleNotification($cb['payload'], $cb['headers']);

    expect($status)->toBe(200)
        ->and($body['credited'])->toBeTrue()
        ->and((float) $anak->fresh()->wallet_balance)->toBe(60000.0)
        ->and($topup->fresh()->status)->toBe(Topup::STATUS_SUCCESS);
});

it('is idempotent: repeated callbacks do not double-credit', function () {
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 25000);

    Http::fake([
        '*/transaction' => Http::response([
            'Status' => 200, 'Success' => true,
            'Data' => ['Status' => 1, 'PaidStatus' => 'paid', 'SubTotal' => 25000, 'Amount' => 27300],
        ], 200),
    ]);

    $payload = ipaymuCallback($topup);
    $svc = app(IpaymuTopupService::class);

    $svc->handleNotification($payload['payload'], $payload['headers']);
    [$status2, $body2] = $svc->handleNotification($payload['payload'], $payload['headers']);
    $svc->handleNotification($payload['payload'], $payload['headers']);

    expect($status2)->toBe(200)
        ->and($body2['message'])->toBe('already processed')
        ->and((float) $anak->fresh()->wallet_balance)->toBe(35000.0)
        ->and(App\Models\WalletLog::where('student_id', $anak->id)->count())->toBe(1);
});

it('rejects an invalid callback signature without crediting', function () {
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 40000);

    Http::fake();

    $cb = ipaymuCallback($topup, ['status_code' => '1'], str_repeat('a', 64));
    [$status] = app(IpaymuTopupService::class)->handleNotification($cb['payload'], $cb['headers']);

    expect($status)->toBe(401)
        ->and((float) $anak->fresh()->wallet_balance)->toBe(10000.0)
        ->and($topup->fresh()->status)->toBe(Topup::STATUS_PENDING);
    Http::assertNothingSent();
});

it('rejects a tampered payload (signature no longer matches)', function () {
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 40000);

    Http::fake();

    $payload = ipaymuCallback($topup);
    $payload['payload']['sub_total'] = '999999'; // manipulasi nominal setelah signature dibuat

    [$status] = app(IpaymuTopupService::class)->handleNotification($payload['payload'], $payload['headers']);

    expect($status)->toBe(401)
        ->and((float) $anak->fresh()->wallet_balance)->toBe(10000.0);
});

it('rejects when callback amount does not match the DB record', function () {
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 40000);

    Http::fake();

    $cb = ipaymuCallback($topup, ['sub_total' => '1000', 'amount' => '3300']);
    [$status] = app(IpaymuTopupService::class)->handleNotification($cb['payload'], $cb['headers']);

    expect($status)->toBe(400)
        ->and((float) $anak->fresh()->wallet_balance)->toBe(10000.0);
});

it('credits when /transaction reports Status 7 (escrow) as paid — production QRIS case', function () {
    // REGRESI PRODUCTION 2026-10-19: pembayaran QRIS Rp 50.000 lunas dilaporkan
    // sebagai Status 7 ("Escrow") + PaidStatus paid, BUKAN Status 1. Kode lama
    // hanya menerima 1 sehingga uang ortu tidak pernah masuk saldo.
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 50000);

    Http::fake([
        '*/transaction' => Http::response([
            'Status' => 200, 'Success' => true,
            'Data' => [
                'Status' => 7, 'StatusDesc' => 'Escrow', 'PaidStatus' => 'paid',
                'SubTotal' => 50000, 'Amount' => 50900, 'Fee' => 1150, 'PaymentChannel' => 'QRIS',
            ],
        ], 200),
    ]);

    $cb = ipaymuCallback($topup, ['sub_total' => '50000', 'total' => '50900', 'amount' => '50900']);
    [$status, $body] = app(IpaymuTopupService::class)->handleNotification($cb['payload'], $cb['headers']);

    expect($status)->toBe(200)
        ->and($body['credited'])->toBeTrue()
        ->and((float) $anak->fresh()->wallet_balance)->toBe(60000.0)
        ->and($topup->fresh()->status)->toBe(Topup::STATUS_SUCCESS);
});

it('still rejects escrow status when PaidStatus is not paid', function () {
    // Status 7 saja tidak boleh cukup: tanpa PaidStatus=paid, jangan kredit.
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 50000);

    Http::fake([
        '*/transaction' => Http::response([
            'Status' => 200, 'Success' => true,
            'Data' => ['Status' => 7, 'PaidStatus' => 'unpaid', 'SubTotal' => 50000, 'Amount' => 50900],
        ], 200),
    ]);

    $cb = ipaymuCallback($topup);
    [$status] = app(IpaymuTopupService::class)->handleNotification($cb['payload'], $cb['headers']);

    expect($status)->toBe(400)
        ->and((float) $anak->fresh()->wallet_balance)->toBe(10000.0)
        ->and($topup->fresh()->status)->toBe(Topup::STATUS_PENDING);
});

it('accepts a callback signature computed over the raw form-urlencoded body', function () {
    // Traffic nyata mengirim form-urlencoded; signature bisa dihitung dari body
    // mentah, bukan hanya dari array hasil parse.
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 20000);

    Http::fake([
        '*/transaction' => Http::response([
            'Status' => 200, 'Success' => true,
            'Data' => ['Status' => 7, 'PaidStatus' => 'paid', 'SubTotal' => 20000, 'Amount' => 22300],
        ], 200),
    ]);

    $data = [
        'trx_id' => 'TRXRAW001', 'sid' => 'sid-raw', 'reference_id' => $topup->order_id,
        'status' => 'berhasil', 'status_code' => '1', 'sub_total' => '20000',
        'total' => '22300', 'amount' => '22300', 'fee' => '2300', 'via' => 'qris',
    ];
    $raw = http_build_query($data);
    $sig = hash_hmac('sha256', $raw, (string) config('kantin.ipaymu.va'));

    [$status] = app(IpaymuTopupService::class)
        ->handleNotification($data, ['X-Signature' => $sig], $raw);

    expect($status)->toBe(200)
        ->and((float) $anak->fresh()->wallet_balance)->toBe(30000.0);
});

it('does not credit when /transaction refutes the success status (forged callback)', function () {
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 75000);

    Http::fake([
        '*/transaction' => Http::response([
            'Status' => 200, 'Success' => true,
            'Data' => ['Status' => 0, 'PaidStatus' => 'unpaid', 'SubTotal' => 75000, 'Amount' => 77300],
        ], 200),
    ]);

    $cb = ipaymuCallback($topup);
    [$status] = app(IpaymuTopupService::class)->handleNotification($cb['payload'], $cb['headers']);

    expect($status)->toBe(400)
        ->and((float) $anak->fresh()->wallet_balance)->toBe(10000.0)
        ->and($topup->fresh()->status)->toBe(Topup::STATUS_PENDING);
});

it('returns 503 (retry) and holds credit when /transaction is unreachable', function () {
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 75000);

    Http::fake(['*/transaction' => Http::response(['Status' => 401], 401)]);

    $cb = ipaymuCallback($topup);
    [$status] = app(IpaymuTopupService::class)->handleNotification($cb['payload'], $cb['headers']);

    expect($status)->toBe(503)
        ->and((float) $anak->fresh()->wallet_balance)->toBe(10000.0);
});

it('marks the topup failed on expired callback', function () {
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 30000);

    Http::fake();

    $cb = ipaymuCallback($topup, ['status' => 'expired', 'status_code' => '-2']);
    [$status] = app(IpaymuTopupService::class)->handleNotification($cb['payload'], $cb['headers']);

    expect($status)->toBe(200)
        ->and($topup->fresh()->status)->toBe(Topup::STATUS_FAILED)
        ->and((float) $anak->fresh()->wallet_balance)->toBe(10000.0);
});

it('ignores (200) callbacks for unknown orders', function () {
    Http::fake();

    $cb = ipaymuCallback(new Topup(['order_id' => 'UNKNOWN-XYZ', 'amount' => 10000]));
    [$status, $body] = app(IpaymuTopupService::class)->handleNotification($cb['payload'], $cb['headers']);

    expect($status)->toBe(200)->and($body['status'])->toBe('ignored');
});

it('accepts the webhook over HTTP as form-urlencoded', function () {
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 20000);

    Http::fake([
        '*/transaction' => Http::response([
            'Status' => 200, 'Success' => true,
            'Data' => ['Status' => 1, 'PaidStatus' => 'paid', 'SubTotal' => 20000, 'Amount' => 22300],
        ], 200),
    ]);

    $cb = ipaymuCallback($topup);
    $this->post('/api/topup/ipaymu/notification', $cb['payload'], $cb['headers'])
        ->assertOk();

    expect((float) $anak->fresh()->wallet_balance)->toBe(30000.0);
});

it('accepts the webhook over HTTP as JSON', function () {
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 15000);

    Http::fake([
        '*/transaction' => Http::response([
            'Status' => 200, 'Success' => true,
            'Data' => ['Status' => 1, 'PaidStatus' => 'paid', 'SubTotal' => 15000, 'Amount' => 17300],
        ], 200),
    ]);

    $cb = ipaymuCallback($topup);
    $this->postJson('/api/topup/ipaymu/notification', $cb['payload'], $cb['headers'])
        ->assertOk();

    expect((float) $anak->fresh()->wallet_balance)->toBe(25000.0);
});

it('sends a correctly signed request to iPaymu /payment', function () {
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 12000);

    Http::fake([
        '*/payment' => Http::response([
            'Status' => 200, 'Success' => true,
            'Data' => ['SessionID' => 'sess-1', 'Url' => 'https://sandbox-payment.ipaymu.com/#/sess-1'],
        ], 200),
    ]);

    $result = app(IpaymuTopupService::class)->createPayment($topup);

    expect($result)->not->toBeNull()
        ->and($result['url'])->toStartWith('https://sandbox-payment.ipaymu.com/');

    Http::assertSent(function ($request) use ($topup) {
        $body = $request->body();
        $expected = App\Services\IpaymuSignatureService::sign(
            'POST',
            (string) config('kantin.ipaymu.va'),
            $body,
            (string) config('kantin.ipaymu.api_key')
        );

        return $request->url() === 'https://sandbox.ipaymu.com/api/v2/payment'
            && $request->method() === 'POST'
            && $request->header('signature')[0] === $expected
            && str_contains($body, $topup->order_id);
    });
});

it('rejects a non-https URL returned by /payment', function () {
    [$ortu, $anak] = ipaymuOrtuAnak();
    $topup = ipaymuTopup($anak, $ortu, 12000);

    Http::fake([
        '*/payment' => Http::response([
            'Status' => 200, 'Success' => true,
            'Data' => ['Url' => 'http://evil.example/phish'],
        ], 200),
    ]);

    expect(app(IpaymuTopupService::class)->createPayment($topup))->toBeNull();
});
