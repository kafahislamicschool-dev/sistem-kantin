<?php

use App\Models\Product;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Supplier;
use App\Models\SupplierSettlement;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\SupplierSettlementService;
use App\Services\TransactionService;
use App\Support\ReportMath;
use App\Support\SupplierPayable;
use Illuminate\Support\Facades\Schema;

/**
 * Regression test: PEMBAYARAN SUPPLIER.
 *
 * Bug yang dijaga di sini (semuanya nyata sebelum diperbaiki):
 *   1. `settle()` menandai LUNAS semua utang supplier dari SELAMANYA,
 *      tanpa batas tanggal. Admin yang melihat laporan 1-7 Nov ikut
 *      melunasi utang Oktober.
 *   2. Tidak ada catatan nominal: setelah tombol ditekan, tidak ada
 *      angka di mana pun yang bisa dipakai untuk membuktikan berapa
 *      yang sebenarnya diserahkan.
 *   3. Tombol tertekan dua kali tidak memberi jejak apa pun, dan tidak
 *      menolak — yang kedua tetap "berhasil" padahal tidak ada yang
 *      berubah.
 *
 * Yang diuji:
 *   1. Pembayaran hanya menyentuh periode yang disebut.
 *   2. Nominal yang dicatat = jumlah hak supplier baris yang dilunasi.
 *   3. `is_settled`/`settlement_id`/`settled_at`/`settled_by` selalu setara.
 *   4. Periode lain tetap belum dibayar.
 *   5. Pembayaran kedua untuk periode yang sama ditolak, bukan dihitung dua.
 *   6. Angka laporan (SupplierPayable) langsung berubah sesudah bayar.
 */

function pembayaranSchemaReady(): bool
{
    return Schema::hasTable('students')
        && Schema::hasTable('products')
        && Schema::hasTable('transaction_items')
        && Schema::hasTable('transactions')
        && Schema::hasTable('suppliers')
        && Schema::hasTable('supplier_settlements');
}

beforeEach(function () {
    if (! pembayaranSchemaReady()) {
        $this->markTestSkipped('Tabel inti kantin tidak tersedia (migration MySQL-only di SQLite).');
    }
});

/**
 * Siapkan 1 supplier + 1 produk titipan + 1 siswa siap jualan.
 */
function siapkanSupplier(float $modal = 2000, float $jual = 3000): array
{
    $admin = User::factory()->create();
    $admin->role = 'admin';
    $admin->save();

    $ortu = User::factory()->create();

    $kelas = SchoolClass::create([
        'name' => 'Kelas Supplier',
        'daily_limit_regular' => 10000000,
        'daily_limit_free_day' => 10000000,
    ]);

    $siswa = Student::create([
        'user_id' => $ortu->id,
        'class_id' => $kelas->id,
        'name' => 'Siswa Supplier',
        'nis' => 'NIS-' . uniqid(),
        'nfc_card_id' => 'CARD-' . uniqid(),
    ]);
    $siswa->wallet_balance = 1000000;
    $siswa->status = 'active';
    $siswa->save();

    $supplier = Supplier::create(['name' => 'Supplier Uji']);

    $produk = Product::create([
        'supplier_id' => $supplier->id,
        'sku' => 'SKU-' . uniqid(),
        'name' => 'Barang Titipan Uji',
        'price_capital' => $modal,
        'price_sell' => $jual,
        'stock' => 100,
        'type' => 'consignment',
    ]);

    return [$admin, $siswa, $supplier, $produk];
}

/** Jual barang lewat service produksi, lalu mundurkan tanggal notanya. */
function jualPada(Student $siswa, Product $produk, int $qty, string $tanggal): Transaction
{
    // `invoice_code` dibentuk dari `time()` (detik) + id siswa. Dua penjualan
    // ke siswa yang SAMA dalam satu detik akan bentrok dan gagal insert.
    // Untuk pengujian, tiap penjualan memakai siswa baru supaya kode nota
    // unik — yang diuji di sini pembayaran supplier, bukan penomoran nota.
    $kasir = User::factory()->create();

    $pembeli = Student::create([
        'user_id' => $siswa->user_id,
        'class_id' => $siswa->class_id,
        'name' => 'Pembeli ' . uniqid(),
        'nis' => 'NIS-' . uniqid(),
        'nfc_card_id' => 'CARD-' . uniqid(),
    ]);
    $pembeli->wallet_balance = 1000000;
    $pembeli->status = 'active';
    $pembeli->save();

    $trx = (new TransactionService())->processTransaction(
        $pembeli->fresh(),
        [['product_id' => $produk->id, 'qty' => $qty]],
        $kasir->id
    );

    // Tanggal nota digeser supaya bisa menguji pemisahan periode.
    $trx->created_at = $tanggal . ' 10:00:00';
    $trx->updated_at = $tanggal . ' 10:00:00';
    $trx->save();

    TransactionItem::where('transaction_id', $trx->id)->update([
        'created_at' => $tanggal . ' 10:00:00',
        'updated_at' => $tanggal . ' 10:00:00',
    ]);

    return $trx;
}

// ---------------------------------------------------------------------------
// 1. Pembayaran hanya menyentuh periode yang disebut
// ---------------------------------------------------------------------------

test('bayar periode November tidak melunasi utang Oktober', function () {
    [$admin, $siswa, $supplier, $produk] = siapkanSupplier();

    jualPada($siswa, $produk, qty: 2, tanggal: '2026-10-15');
    jualPada($siswa, $produk, qty: 3, tanggal: '2026-11-03');

    $service = new SupplierSettlementService();

    $settlement = $service->settle(
        $supplier,
        \Carbon\Carbon::parse('2026-11-01')->startOfDay(),
        \Carbon\Carbon::parse('2026-11-30')->endOfDay(),
        'uji periode',
        $admin
    );

    // 3 unit x modal 2000 = 6000. Hanya November.
    expect((float) $settlement->amount)->toBe(6000.0)
        ->and($settlement->items_count)->toBe(1)
        ->and($settlement->units_count)->toBe(3);

    // Oktober HARUS tetap belum dibayar.
    $oktober = SupplierPayable::unpaidQuery($supplier->id)->get()
        ->filter(fn ($i) => $i->transaction->created_at->month === 10);

    expect($oktober)->toHaveCount(1)
        ->and(ReportMath::supplierCut($oktober->first()))->toBe(4000.0);

    // Sisa utang keseluruhan = 4000, bukan 0.
    expect(SupplierPayable::unpaidTotal($supplier->id))->toBe(4000.0);
});

// ---------------------------------------------------------------------------
// 2. Nominal tercatat = hak supplier dari baris yang dilunasi
// ---------------------------------------------------------------------------

test('nominal pembayaran sama dengan jumlah hak supplier baris yang dilunasi', function () {
    [$admin, $siswa, $supplier, $produk] = siapkanSupplier(modal: 2500, jual: 4000);

    jualPada($siswa, $produk, qty: 4, tanggal: '2026-11-02');

    $service = new SupplierSettlementService();
    $settlement = $service->settle(
        $supplier,
        \Carbon\Carbon::parse('2026-11-01')->startOfDay(),
        \Carbon\Carbon::parse('2026-11-30')->endOfDay(),
        null,
        $admin
    );

    // 4 x 2500 = 10000
    expect((float) $settlement->amount)->toBe(10000.0);

    // Jumlah hak dari baris yang menunjuk settlement ini harus sama persis.
    $totalBaris = SupplierSettlement::find($settlement->id)
        ->items()
        ->get()
        ->sum(fn ($i) => ReportMath::supplierCut($i));

    expect((float) $totalBaris)->toBe((float) $settlement->amount);
});

// ---------------------------------------------------------------------------
// 3. Empat kolom penanda lunas selalu setara
// ---------------------------------------------------------------------------

test('is_settled, settlement_id, settled_at, settled_by selalu terisi bersamaan', function () {
    [$admin, $siswa, $supplier, $produk] = siapkanSupplier();

    jualPada($siswa, $produk, qty: 2, tanggal: '2026-11-04');

    $service = new SupplierSettlementService();
    $settlement = $service->settle(
        $supplier,
        \Carbon\Carbon::parse('2026-11-01')->startOfDay(),
        \Carbon\Carbon::parse('2026-11-30')->endOfDay(),
        null,
        $admin
    );

    $items = TransactionItem::where('settlement_id', $settlement->id)->get();

    expect($items)->not->toBeEmpty();

    foreach ($items as $item) {
        expect((bool) $item->is_settled)->toBeTrue()
            ->and((int) $item->settlement_id)->toBe((int) $settlement->id)
            ->and($item->settled_at)->not->toBeNull()
            ->and((int) $item->settled_by)->toBe((int) $admin->id);
    }

    // Kebalikannya: tidak boleh ada baris lunas tanpa settlement_id.
    $lunasTanpaBukti = TransactionItem::where('is_settled', true)
        ->whereNull('settlement_id')
        ->count();

    expect($lunasTanpaBukti)->toBe(0);
});

// ---------------------------------------------------------------------------
// 4. Bayar dua kali untuk periode sama ditolak
// ---------------------------------------------------------------------------

test('pembayaran kedua untuk periode yang sama ditolak, bukan dihitung dua', function () {
    [$admin, $siswa, $supplier, $produk] = siapkanSupplier();

    jualPada($siswa, $produk, qty: 2, tanggal: '2026-11-05');

    $service = new SupplierSettlementService();
    $start = \Carbon\Carbon::parse('2026-11-01')->startOfDay();
    $end = \Carbon\Carbon::parse('2026-11-30')->endOfDay();

    $service->settle($supplier, $start, $end, null, $admin);

    // Percobaan kedua harus gagal terang-terangan.
    expect(fn () => $service->settle($supplier, $start, $end, null, $admin))
        ->toThrow(\RuntimeException::class);

    // Dan tidak boleh ada dua catatan pembayaran.
    expect(SupplierSettlement::where('supplier_id', $supplier->id)->count())->toBe(1);
});

// ---------------------------------------------------------------------------
// 5. Angka laporan langsung berubah sesudah bayar
// ---------------------------------------------------------------------------

test('rekap laporan memindahkan nominal dari belum dibayar ke sudah dibayar', function () {
    [$admin, $siswa, $supplier, $produk] = siapkanSupplier();

    jualPada($siswa, $produk, qty: 3, tanggal: '2026-11-06');

    $start = \Carbon\Carbon::parse('2026-11-01')->startOfDay();
    $end = \Carbon\Carbon::parse('2026-11-30')->endOfDay();

    // Sebelum bayar.
    $sebelum = SupplierPayable::summarize($start, $end)[$supplier->id];
    expect($sebelum['total_setoran'])->toBe(6000.0)
        ->and($sebelum['paid'])->toBe(0.0)
        ->and($sebelum['unpaid'])->toBe(6000.0);

    (new SupplierSettlementService())->settle($supplier, $start, $end, null, $admin);

    // Sesudah bayar: total tidak berubah, hanya pindah ember.
    $sesudah = SupplierPayable::summarize($start, $end)[$supplier->id];
    expect($sesudah['total_setoran'])->toBe(6000.0)
        ->and($sesudah['paid'])->toBe(6000.0)
        ->and($sesudah['unpaid'])->toBe(0.0);

    // Margin sekolah tidak terpengaruh pembayaran.
    expect($sesudah['total_margin'])->toBe($sebelum['total_margin']);
});

// ---------------------------------------------------------------------------
// 6. Barang milik sekolah tidak pernah jadi utang supplier
// ---------------------------------------------------------------------------

test('barang own_stock tidak masuk tagihan supplier', function () {
    [$admin, $siswa, $supplier, $produk] = siapkanSupplier();

    // Produk milik sekolah sendiri.
    $milikSekolah = Product::create([
        'supplier_id' => null,
        'sku' => 'SKU-OWN-' . uniqid(),
        'name' => 'Barang Sekolah',
        'price_capital' => 1000,
        'price_sell' => 2000,
        'stock' => 100,
        'type' => 'own_stock',
    ]);

    jualPada($siswa, $milikSekolah, qty: 5, tanggal: '2026-11-06');

    $rekap = SupplierPayable::summarize(
        \Carbon\Carbon::parse('2026-11-01')->startOfDay(),
        \Carbon\Carbon::parse('2026-11-30')->endOfDay()
    );

    // Tidak ada supplier sama sekali yang patut ditagih.
    expect($rekap)->toBe([]);
    expect(SupplierPayable::unpaidTotal())->toBe(0.0);
});

// ---------------------------------------------------------------------------
// 7. Pembayaran dengan nilai nol ditolak
// ---------------------------------------------------------------------------

test('tidak ada yang bisa dibayar kalau tagihan nol', function () {
    [$admin, , $supplier] = siapkanSupplier();

    expect(fn () => (new SupplierSettlementService())->settle(
        $supplier,
        \Carbon\Carbon::parse('2026-11-01')->startOfDay(),
        \Carbon\Carbon::parse('2026-11-30')->endOfDay(),
        null,
        $admin
    ))->toThrow(\RuntimeException::class);

    expect(SupplierSettlement::count())->toBe(0);
});
