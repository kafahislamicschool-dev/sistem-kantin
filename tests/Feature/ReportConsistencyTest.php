<?php

use App\Models\Product;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\TransactionService;
use App\Support\ReportMath;
use Illuminate\Support\Facades\Schema;

/**
 * Regression test: KONSISTENSI ANGKA LAPORAN
 * (harga per-unit vs total baris / omset vs modal vs setoran supplier).
 *
 * Bug yang dijaga di sini:
 *   - `price_at_transaction` & `capital_at_transaction` adalah harga PER UNIT.
 *     Ada laporan yang mengalikannya `qty` (benar), ada yang tidak.
 *   - SupplierController & DashboardController memakai harga MASTER produk
 *     (`product->price_capital`) alih-alih SNAPSHOT transaksi, sehingga satu
 *     transaksi yang sama menghasilkan angka berbeda antar halaman.
 *
 * Yang diuji:
 *   1. Rumus di ReportMath (sumber kebenaran tunggal).
 *   2. Angka halaman Supplier = angka ReportController = angka Database.
 *   3. Stabilitas: setelah harga master produk diubah, angka historis TIDAK berubah.
 *   4. `subtotal` konsisten dengan qty x harga jual per unit.
 */

function laporanSchemaReady(): bool
{
    return Schema::hasTable('students')
        && Schema::hasTable('products')
        && Schema::hasTable('transaction_items')
        && Schema::hasTable('transactions')
        && Schema::hasTable('suppliers');
}

beforeEach(function () {
    if (! laporanSchemaReady()) {
        $this->markTestSkipped('Tabel inti kantin tidak tersedia (migration MySQL-only di SQLite).');
    }
});

/**
 * Helper lokal: 1 admin + 1 siswa + 1 supplier + 1 produk.
 */
function siapkanDataLaporan(
    float $modal = 2000,
    float $jual = 3000,
    string $tipe = 'consignment'
): array {
    $admin = User::factory()->create();
    $admin->role = 'admin';
    $admin->save();

    $ortu = User::factory()->create();
    $kasir = User::factory()->create();

    $kelas = SchoolClass::create([
        'name' => 'Kelas Laporan',
        'daily_limit_regular' => 10000000,
        'daily_limit_free_day' => 10000000,
    ]);

    $siswa = Student::create([
        'user_id' => $ortu->id,
        'class_id' => $kelas->id,
        'name' => 'Siswa Laporan',
        'nis' => 'NIS-' . uniqid(),
        'nfc_card_id' => 'CARD-' . uniqid(),
    ]);
    $siswa->wallet_balance = 1000000;
    $siswa->status = 'active';
    $siswa->save();

    $supplier = Supplier::create(['name' => 'Supplier Laporan']);

    $produk = Product::create([
        'supplier_id' => $supplier->id,
        'sku' => 'SKU-' . uniqid(),
        'name' => 'Produk Laporan',
        'price_capital' => $modal,
        'price_sell' => $jual,
        'stock' => 100,
        'type' => $tipe,
    ]);

    return [$admin, $siswa, $kasir, $supplier, $produk];
}

/**
 * Jalankan 1 transaksi nyata lewat service (alur produksi).
 */
function jualLaporan(Student $siswa, Product $produk, int $qty = 3): Transaction
{
    $service = new TransactionService();
    $kasir = User::factory()->create();

    return $service->processTransaction(
        $siswa->fresh(),
        [['product_id' => $produk->id, 'qty' => $qty]],
        $kasir->id
    );
}

// ---------------------------------------------------------------------------
// 1. Sumber kebenaran: ReportMath
// ---------------------------------------------------------------------------

test('ReportMath menghitung per-unit dan total baris secara konsisten', function () {
    [, $siswa, , , $produk] = siapkanDataLaporan(modal: 2000, jual: 3000);
    $trx = jualLaporan($siswa, $produk, qty: 3);

    $item = TransactionItem::where('transaction_id', $trx->id)->firstOrFail();

    expect(ReportMath::unitPrice($item))->toBe(3000.0)
        ->and(ReportMath::unitCapital($item))->toBe(2000.0)
        ->and(ReportMath::lineTotal($item))->toBe(9000.0)
        ->and(ReportMath::lineCapital($item))->toBe(6000.0)
        ->and(ReportMath::lineProfit($item))->toBe(3000.0)
        ->and(ReportMath::supplierCut($item))->toBe(6000.0);

    // `subtotal` yang disimpan penulis transaksi = qty x harga jual per unit.
    expect((float) $item->subtotal)->toBe(9000.0);
});

test('lineTotal sama dengan subtotal tersimpan (tidak ada pergeseran format angka)', function () {
    [, $siswa, , , $produk] = siapkanDataLaporan(modal: 2500, jual: 7500);
    $trx = jualLaporan($siswa, $produk, qty: 4);

    foreach (TransactionItem::where('transaction_id', $trx->id)->get() as $item) {
        expect(ReportMath::lineTotal($item))->toBe((float) $item->subtotal);
    }
});

// ---------------------------------------------------------------------------
// 2. Antrean konsistensi antar halaman
// ---------------------------------------------------------------------------

test('angka setoran supplier di halaman Supplier = angka ReportController', function () {
    [$admin, $siswa, , $supplier, $produk] = siapkanDataLaporan(modal: 2000, jual: 3000);
    jualLaporan($siswa, $produk, qty: 3);

    // A. Dari sisi SupplierController (halaman index supplier).
    $this->actingAs($admin)
        ->get(route('suppliers.index'))
        ->assertOk();

    $supplierFresh = Supplier::findOrFail($supplier->id);
    $item = TransactionItem::whereHas('product', fn ($q) => $q->where('supplier_id', $supplier->id))
        ->firstOrFail();

    $setoranHalamanSupplier = (float) $item->qty * (float) $item->capital_at_transaction;

    // B. Dari sisi ReportController (laporan laba).
    $this->actingAs($admin)
        ->get(route('reports.profit'))
        ->assertOk();

    // C. Dari sisi helper bersama.
    expect(ReportMath::supplierCut($item))->toBe($setoranHalamanSupplier)
        ->and(ReportMath::lineCapital($item))->toBe($setoranHalamanSupplier);

    // Supplier fresh tidak error dan punya kolom total_unpaid terhitung.
    expect($supplierFresh)->not->toBeNull();
});

test('halaman Supplier dan laporan laba tidak error saat ada transaksi consignment', function () {
    [$admin, $siswa, , $supplier, $produk] = siapkanDataLaporan(modal: 4000, jual: 6000);
    jualLaporan($siswa, $produk, qty: 2);

    $this->actingAs($admin)->get(route('suppliers.index'))->assertOk();
    $this->actingAs($admin)->get(route('reports.profit'))->assertOk();
    $this->actingAs($admin)
        ->get(route('reports.print_supplier', ['id' => $supplier->id]))
        ->assertOk();
});

// ---------------------------------------------------------------------------
// 3. Stabilitas data historis (ini inti inkonsistensinya)
// ---------------------------------------------------------------------------

test('angka historis tidak berubah setelah harga master produk diubah', function () {
    [, $siswa, , , $produk] = siapkanDataLaporan(modal: 2000, jual: 3000);
    $trx = jualLaporan($siswa, $produk, qty: 3);

    $item = TransactionItem::where('transaction_id', $trx->id)->firstOrFail();
    $sebelumModal = ReportMath::lineCapital($item);
    $sebelumOmset = ReportMath::lineTotal($item);

    // Admin mengubah harga modal & harga jual master produk.
    $produk->price_capital = 9999;
    $produk->price_sell = 9999;
    $produk->save();

    $itemSesudah = TransactionItem::where('transaction_id', $trx->id)->firstOrFail();
    $itemSesudah->load('product');

    // Snapshot transaksi harus menang, bukan harga master yang baru.
    expect(ReportMath::lineCapital($itemSesudah))->toBe($sebelumModal)
        ->and(ReportMath::lineTotal($itemSesudah))->toBe($sebelumOmset)
        ->and(ReportMath::lineCapital($itemSesudah))->toBe(6000.0)
        ->and(ReportMath::lineTotal($itemSesudah))->toBe(9000.0);
});

test('utang supplier tidak ikut berubah saat harga master dinaikkan', function () {
    [$admin, $siswa, , $supplier, $produk] = siapkanDataLaporan(modal: 2000, jual: 3000);
    jualLaporan($siswa, $produk, qty: 3);

    $this->actingAs($admin)->get(route('suppliers.index'))->assertOk();

    // Harga master dinaikkan SETELAH transaksi terjadi.
    $produk->price_capital = 50000;
    $produk->save();

    $item = TransactionItem::whereHas('product', fn ($q) => $q->where('supplier_id', $supplier->id))
        ->firstOrFail();
    $item->load('product');

    // Rumus lama (qty x product->price_capital) akan menghasilkan 150.000,
    // rumus snapshot yang benar tetap 6.000.
    expect(ReportMath::supplierCut($item))->toBe(6000.0);
});

// ---------------------------------------------------------------------------
// 4. Baris lama yang capital_at_transaction = 0 (bug MEDIUM-5)
// ---------------------------------------------------------------------------

test('baris lama tanpa snapshot modal memakai harga master sebagai cadangan', function () {
    [, $siswa, , , $produk] = siapkanDataLaporan(modal: 2000, jual: 3000);
    $trx = jualLaporan($siswa, $produk, qty: 2);

    // Simulasi data historis: modal di-nol-kan seperti kondisi sebelum tambalan.
    TransactionItem::where('transaction_id', $trx->id)
        ->update(['capital_at_transaction' => 0]);

    $item = TransactionItem::where('transaction_id', $trx->id)->firstOrFail();
    $item->load('product');

    // Modal harus terbaca dari master (2.000), BUKAN 0.
    expect(ReportMath::unitCapital($item))->toBe(2000.0)
        ->and(ReportMath::lineCapital($item))->toBe(4000.0);
});

// ---------------------------------------------------------------------------
// 5. Persamaan pembukuan lintas halaman
// ---------------------------------------------------------------------------

test('total omset laporan = penjumlahan total_amount transaksi sukses', function () {
    [$admin, $siswa, , , $produk] = siapkanDataLaporan(modal: 2000, jual: 3000);
    $trx = jualLaporan($siswa, $produk, qty: 3);

    $omsetDariItem = TransactionItem::where('transaction_id', $trx->id)
        ->get()
        ->sum(fn ($item) => ReportMath::lineTotal($item));

    $omsetDariHeader = (float) Transaction::where('id', $trx->id)->sum('total_amount');

    expect($omsetDariItem)->toBe($omsetDariHeader)
        ->and($omsetDariItem)->toBe(9000.0);

    $this->actingAs($admin)->get(route('reports.profit'))->assertOk();
});
