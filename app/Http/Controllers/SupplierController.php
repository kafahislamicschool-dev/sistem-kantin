<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\TransactionItem;
use App\Support\ReportMath;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::withCount('products')->latest()->paginate(10);

        $suppliers->getCollection()->transform(function($supplier) {
            
            $unsettledItems = \App\Models\TransactionItem::with('product')
                ->whereHas('product', function($q) use ($supplier) {
                $q->where('supplier_id', $supplier->id)->where('type', 'consignment');
            })
            ->whereHas('transaction', function($q) {
                $q->where('status', 'success');
            })
            ->where('is_settled', false)
            ->get();

            $totalUtang = 0;
            
            // Rumus setoran supplier = qty x SNAPSHOT harga modal saat transaksi
            // (ReportMath::supplierCut). Sebelumnya di sini dipakai
            // `product->price_capital` yang bisa berubah kapan saja, sehingga
            // utang supplier dari satu transaksi lama ikut berubah saat harga
            // master produk diedit dan angkanya beda dari laporan laba.
            foreach($unsettledItems as $item) {
                $totalUtang += ReportMath::supplierCut($item);
            }

            $supplier->total_unpaid = $totalUtang;
            return $supplier;
        });

        return view('suppliers.index', compact('suppliers'));
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);
        Supplier::create(['name' => $request->name]);
        return back()->with('success', 'Supplier Baru Berhasil Ditambahkan!');
    }

    public function update(Request $request, Supplier $supplier)
    {
        $request->validate(['name' => 'required|string|max:255']);
        $supplier->update(['name' => $request->name]);
        return back()->with('success', 'Data Supplier Berhasil Diupdate!');
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->products()->count() > 0) {
            return back()->with('error', 'Gagal! Supplier ini masih memiliki produk di Kantin.');
        }
        $supplier->delete();
        return back()->with('success', 'Supplier Berhasil Dihapus!');
    }

    // 🔥 FUNGSI BARU: BAYAR SUPPLIER
    public function settle(Supplier $supplier)
    {
        // Ubah semua barang laku milik dia jadi "LUNAS" (is_settled = true)
        $items = TransactionItem::whereHas('product', function($q) use ($supplier) {
            $q->where('supplier_id', $supplier->id)->where('type', 'consignment');
        })
        ->where('is_settled', false)
        ->update(['is_settled' => true]);

        return back()->with('success', 'Dana Berhasil Disetorkan ke Supplier!');
    }
}