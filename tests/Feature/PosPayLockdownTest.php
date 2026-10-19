<?php

use App\Http\Controllers\PosController;
use App\Models\Product;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/**
 * REGRESI — Tahap 1: kunci /pos/pay.
 *
 * Yang dijaga test ini:
 *  1. Kasir & admin BOLEH memanggil POST /pos/pay.
 *  2. Akun portal orang tua DITOLAK 403 (dulu: lolos, bisa memotong saldo).
 *  3. Brute-force kartu 4 digit kena 429 setelah 10 percobaan/menit/kartu.
 *  4. Anonim ditolak 401/redirect login.
 *  5. nfc_card_id wajib & dibatasi 32 karakter.
 *
 * Catatan harness: phpunit.xml memakai SQLite :memory:, jadi data tidak
 * pernah menyentuh DB produksi.
 */

beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('students')
        || ! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->markTestSkipped('Tabel inti kantin tidak tersedia di SQLite (migration MySQL-only).');
    }

    // Limiter disimpan di cache; pastikan tiap test mulai dari nol.
    cache()->flush();

    $this->ortu = User::factory()->create();
    $this->ortu->role = 'parent';
    $this->ortu->save();

    $this->kasir = User::factory()->create();
    $this->kasir->role = 'cashier';
    $this->kasir->save();

    $this->admin = User::factory()->create();
    $this->admin->role = 'admin';
    $this->admin->save();

    $kelas = SchoolClass::create([
        'name' => 'Kelas Uji POS',
        'daily_limit_regular' => 1000000,
        'daily_limit_free_day' => 1000000,
    ]);

    $this->siswa = Student::create([
        'user_id' => $this->ortu->id,
        'class_id' => $kelas->id,
        'name' => 'Siswa POS',
        'nis' => 'POS-' . uniqid(),
        'nfc_card_id' => '4321',
    ]);
    $this->siswa->wallet_balance = 100000;
    $this->siswa->save();

    $this->produk = Product::create([
        'sku' => 'POS-UJI-' . uniqid(),
        'name' => 'Roti Uji',
        'price_capital' => 2000,
        'price_sell' => 3000,
        'stock' => 100,
    ]);
});

/** Payload bayar standar untuk kartu & produk di atas. */
function payloadBayar(string $card = '4321', ?Product $produk = null): array
{
    $produk ??= Product::first();

    return [
        'nfc_card_id' => $card,
        'cart' => [['id' => $produk->id, 'qty' => 1]],
        'total_amount' => 3000,
    ];
}

it('mengizinkan kasir membayar lewat /pos/pay', function () {
    $res = $this->actingAs($this->kasir)
        ->postJson(route('pos.pay'), payloadBayar());

    $res->assertOk()->assertJson(['status' => 'success']);

    // Bukti saldo benar-benar terpotong oleh kasir yang sah.
    expect((float) $this->siswa->fresh()->wallet_balance)->toBe(97000.0);
});

it('mengizinkan admin membayar lewat /pos/pay', function () {
    $this->actingAs($this->admin)
        ->postJson(route('pos.pay'), payloadBayar())
        ->assertOk()
        ->assertJson(['status' => 'success']);
});

it('menolak akun orang tua dengan 403 dan tidak menyentuh saldo', function () {
    $this->actingAs($this->ortu)
        ->postJson(route('pos.pay'), payloadBayar())
        ->assertForbidden();

    expect((float) $this->siswa->fresh()->wallet_balance)->toBe(100000.0);
});

it('menolak halaman index POS untuk orang tua (bukan JSON → redirect)', function () {
    $this->actingAs($this->ortu)
        ->get('/pos')
        ->assertRedirect(route('parent.dashboard'));
});

it('menolak pengunjung anonim', function () {
    $this->postJson(route('pos.pay'), payloadBayar())->assertUnauthorized();
});

it('menolak brute-force kartu dengan 429 setelah 10 percobaan/menit', function () {
    $this->actingAs($this->kasir);

    // Brute-force = menebak KARTU YANG SAMA berulang kali (4 digit: 0000..9999).
    // 10 percobaan pertama tetap diproses (kartu tidak dikenal → 404) dan
    // WAJIB ikut dihitung walau gagal.
    for ($i = 1; $i <= PosController::MAX_ATTEMPTS_PER_CARD; $i++) {
        $this->postJson(route('pos.pay'), payloadBayar('0000'))
            ->assertStatus(404);
    }

    // Percobaan ke-11 untuk kartu yang sama → 429, brute-force mati.
    $res = $this->postJson(route('pos.pay'), payloadBayar('0000'));
    $res->assertStatus(429);
    expect($res->headers->get('Retry-After'))->not->toBeNull();

    expect((float) $this->siswa->fresh()->wallet_balance)->toBe(100000.0);
});

it('limiter per kartu tidak mengunci kartu lain', function () {
    $this->actingAs($this->kasir);

    // Habiskan kuota kartu '0000'.
    for ($i = 1; $i <= PosController::MAX_ATTEMPTS_PER_CARD; $i++) {
        $this->postJson(route('pos.pay'), payloadBayar('0000'))->assertStatus(404);
    }
    $this->postJson(route('pos.pay'), payloadBayar('0000'))->assertStatus(429);

    // Kartu sah lain tetap bisa dilayani (limiter harus per-kartu, bukan global).
    $this->postJson(route('pos.pay'), payloadBayar('4321'))
        ->assertOk()
        ->assertJson(['status' => 'success']);
});

it('validasi nfc_card_id: wajib dan maksimal 32 karakter', function () {
    $this->actingAs($this->kasir);

    $this->postJson(route('pos.pay'), [
        'cart' => [['id' => $this->produk->id, 'qty' => 1]],
        'total_amount' => 3000,
    ])->assertStatus(422);

    $this->postJson(route('pos.pay'), payloadBayar(str_repeat('9', 33)))
        ->assertStatus(422);
});
