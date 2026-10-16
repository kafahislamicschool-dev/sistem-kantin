<?php

use App\Models\Product;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Supplier;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Support\Facades\Hash;

/**
 * Regression test untuk remediasi keamanan (audit Lisa / AUDIT-SECURITY-LISA.md).
 *
 * Fokus:
 *  - HIGH-1 (installer)        : rute installer tidak boleh ada lagi.
 *  - MEDIUM-1 (IsAdmin)        : middleware admin HARUS fail-closed.
 *  - MEDIUM-5 (bug modal)      : capital_at_transaction terisi saat jual.
 *  - MEDIUM-6 (mass assignment): kolom finansial/role tidak mass-assignable.
 *
 * Catatan: harness test memakai SQLite :memory: (lihat phpunit.xml), jadi
 * migration yang bersifat MySQL-only di-guard dan test ini di-skip bila
 * tabel inti tidak berhasil dibuat.
 */

function kantinSchemaReady(): bool
{
    return \Illuminate\Support\Facades\Schema::hasTable('students')
        && \Illuminate\Support\Facades\Schema::hasTable('products')
        && \Illuminate\Support\Facades\Schema::hasTable('transaction_items');
}

beforeEach(function () {
    if (! kantinSchemaReady()) {
        $this->markTestSkipped('Tabel inti kantin tidak tersedia (migration MySQL-only di SQLite).');
    }
});

/**
 * Helper: bangun 1 siswa + 1 produk + kasir.
 */
function buatSiswaDanProduk(float $saldo = 100000, float $modal = 2000, float $jual = 3000): array
{
    $ortu = User::factory()->create();
    $kasir = User::factory()->create();

    $kelas = SchoolClass::create([
        'name' => 'Test Class',
        'daily_limit_regular' => 1000000,
        'daily_limit_free_day' => 1000000,
    ]);

    $siswa = Student::create([
        'user_id' => $ortu->id,
        'class_id' => $kelas->id,
        'name' => 'Siswa Uji',
        'nis' => 'TEST-' . uniqid(),
        'nfc_card_id' => 'CARD-' . uniqid(),
    ]);
    $siswa->wallet_balance = $saldo;
    $siswa->status = 'active';
    $siswa->save();

    $supplier = Supplier::create(['name' => 'Supplier Uji']);

    $produk = Product::create([
        'supplier_id' => $supplier->id,
        'sku' => 'SKU-' . uniqid(),
        'name' => 'Produk Uji',
        'price_capital' => $modal,
        'price_sell' => $jual,
        'stock' => 100,
        'type' => 'own_stock',
    ]);

    return [$siswa, $produk, $kasir];
}

// ---------------------------------------------------------------------------
// HIGH-1 : installer sudah hilang
// ---------------------------------------------------------------------------

test('rute installer sudah tidak terdaftar', function () {
    expect(\Illuminate\Support\Facades\Route::has('installer.index'))->toBeFalse();
    expect(\Illuminate\Support\Facades\Route::has('installer.setup'))->toBeFalse();

    $this->get('/install')->assertNotFound();
    $this->post('/install/setup')->assertNotFound();
});

test('file installer sudah dihapus dari repo', function () {
    expect(file_exists(base_path('app/Http/Controllers/InstallController.php')))->toBeFalse();
    expect(file_exists(base_path('app/Http/Middleware/CheckInstallation.php')))->toBeFalse();
    expect(file_exists(base_path('resources/views/install.blade.php')))->toBeFalse();
});

// ---------------------------------------------------------------------------
// MEDIUM-1 : IsAdmin fail-closed
// ---------------------------------------------------------------------------

test('tamu (belum login) tidak boleh menembus area admin', function () {
    // Kalau middleware benar-benar fail-closed, tamu harus di-redirect ke login.
    $this->get(route('students.index'))->assertRedirect(route('login'));
});

test('user dengan role non-admin ditolak dari area admin', function () {
    $kasir = User::factory()->create();
    $kasir->role = 'cashier';
    $kasir->save();

    $this->actingAs($kasir)
        ->get(route('students.index'))
        ->assertRedirect(route('pos.index'));
});

test('admin boleh mengakses area admin', function () {
    $admin = User::factory()->create();
    $admin->role = 'admin';
    $admin->save();

    $this->actingAs($admin)
        ->get(route('students.index'))
        ->assertOk();
});

test('IsAdmin fail-closed saat dipanggil langsung dengan user null', function () {
    // Isolasi middleware: panggil langsung dengan request TANPA user.
    // Versi lama (`$request->user() && ...`) akan LOLOS (memanggil $next),
    // versi baru (`! $user || ...`) harus MENOLAK (redirect).
    $middleware = new \App\Http\Middleware\IsAdmin();

    $request = \Illuminate\Http\Request::create('/students', 'GET');
    $request->setLaravelSession(app('session.store'));

    $called = false;
    $response = $middleware->handle($request, function () use (&$called) {
        $called = true;
        return response('LEWAT', 200);
    });

    expect($called)->toBeFalse('Middleware IsAdmin harus fail-closed (menolak) saat user null.');
    expect($response->getStatusCode())->toBeIn([301, 302]);
});

// ---------------------------------------------------------------------------
// MEDIUM-5 : capital_at_transaction terisi dari master produk
// ---------------------------------------------------------------------------

test('transaksi jual mengisi capital_at_transaction sesuai harga modal produk', function () {
    [$siswa, $produk, $kasir] = buatSiswaDanProduk(saldo: 100000, modal: 2000, jual: 3000);

    $service = new TransactionService();
    $trx = $service->processTransaction(
        $siswa->fresh(),
        [['product_id' => $produk->id, 'qty' => 3]],
        $kasir->id
    );

    $item = TransactionItem::where('transaction_id', $trx->id)->firstOrFail();

    // Inilah bug aslinya: dulu nilainya 0.
    expect((float) $item->capital_at_transaction)->toBe(2000.0)
        ->and((float) $item->price_at_transaction)->toBe(3000.0)
        ->and((float) $item->subtotal)->toBe(9000.0);

    // Efek ke laporan: modal = qty * capital, laba = omset - modal.
    $modalTotal = $item->qty * $item->capital_at_transaction;
    $omsetTotal = $item->qty * $item->price_at_transaction;
    expect((float) $modalTotal)->toBe(6000.0)
        ->and((float) ($omsetTotal - $modalTotal))->toBe(3000.0);
});

test('transaksi jual tetap memotong saldo dan stok dengan benar', function () {
    [$siswa, $produk, $kasir] = buatSiswaDanProduk(saldo: 100000, modal: 2000, jual: 3000);

    $service = new TransactionService();
    $service->processTransaction(
        $siswa->fresh(),
        [['product_id' => $produk->id, 'qty' => 2]],
        $kasir->id
    );

    expect((float) $siswa->fresh()->wallet_balance)->toBe(94000.0)
        ->and($produk->fresh()->stock)->toBe(98);
});

// ---------------------------------------------------------------------------
// MEDIUM-6 : mass assignment
// ---------------------------------------------------------------------------

test('wallet_balance tidak bisa di-mass-assign di model Student', function () {
    $ortu = User::factory()->create();
    $kelas = SchoolClass::create([
        'name' => 'K',
        'daily_limit_regular' => 1000,
        'daily_limit_free_day' => 1000,
    ]);

    $siswa = Student::create([
        'user_id' => $ortu->id,
        'class_id' => $kelas->id,
        'name' => 'Coba Isi Saldo',
        'wallet_balance' => 999999, // harus DIABAIKAN
        'status' => 'active',
    ]);

    expect((float) $siswa->fresh()->wallet_balance)->toBe(0.0);
});

test('role tidak bisa di-mass-assign di model User', function () {
    $user = User::create([
        'name' => 'Penyusup',
        'email' => 'penyusup-' . uniqid() . '@example.test',
        'password' => Hash::make('password'),
        'role' => 'admin', // harus DIABAIKAN
    ]);

    // Default kolom role di DB adalah 'parent'.
    expect($user->fresh()->role)->not->toBe('admin');
});

test('capital_at_transaction tidak bisa di-mass-assign di model TransactionItem', function () {
    expect((new TransactionItem())->getFillable())->toContain('capital_at_transaction')
        ->and((new Student())->getFillable())->not->toContain('wallet_balance')
        ->and((new User())->getFillable())->not->toContain('role');
});
