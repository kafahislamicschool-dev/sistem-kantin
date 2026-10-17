<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    /**
     * 1. TAMPILKAN DAFTAR PRODUK (SPLIT VIEW & SEARCH)
     */
    public function index(Request $request)
    {
        // A. Ambil Keyword Pencarian dari URL
        $search = $request->input('search');

        // B. Siapkan Query Dasar (Eager Load Supplier biar ringan query-nya)
        $query = Product::with('supplier');

        // C. Filter Search (Jika ada ketikan di search bar)
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // D. Ambil Data Kiri: Milik Sendiri (Own Stock)
        // Pagination pake nama 'own_page' biar gak bentrok
        $ownProducts = (clone $query)->where('type', 'own_stock')
            ->latest()
            ->paginate(15, ['*'], 'own_page');

        // E. Ambil Data Kanan: Konsinyasi (Consignment)
        // Pagination pake nama 'consign_page'
        $consignmentProducts = (clone $query)->where('type', 'consignment')
            ->latest()
            ->paginate(15, ['*'], 'consign_page');

        // F. Kirim ke View
        return view('products.index', compact('ownProducts', 'consignmentProducts'));
    }

    /**
     * 2. FORM TAMBAH PRODUK
     */
    public function create()
    {
        $suppliers = Supplier::all(); // Data supplier buat dropdown
        return view('products.create', compact('suppliers'));
    }

    /**
     * 3. SIMPAN KE DATABASE
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|unique:products,sku', // Barcode unik
            'price_capital' => 'required|numeric|min:0',
            'price_sell' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'type' => 'required|in:own_stock,consignment',
            'supplier_id' => 'nullable|exists:suppliers,id',
            //'profit_share_percent' => 'nullable|integer|min:0|max:100', // Validasi persen (0-100)
        ]);

        Product::create($validated);

        return redirect()->route('products.index')->with('success', 'Produk Berhasil Ditambahkan!');
    }

    /**
     * 4. FORM EDIT
     */
    public function edit(Product $product)
    {
        $suppliers = Supplier::all();
        return view('products.edit', compact('product', 'suppliers'));
    }

    /**
     * 5. UPDATE DATA
     */
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|unique:products,sku,' . $product->id, // Kecualikan ID ini saat cek unik
            'price_capital' => 'required|numeric|min:0',
            'price_sell' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'type' => 'required|in:own_stock,consignment',
            'supplier_id' => 'nullable|exists:suppliers,id',
            //'profit_share_percent' => 'nullable|integer|min:0|max:100',
        ]);

        $product->update($validated);

        return redirect()->route('products.index')->with('success', 'Produk Berhasil Diupdate!');
    }

    /**
     * 6. HAPUS DATA
     */
    public function destroy(Product $product)
    {
        try {
            // Coba hapus produknya
            $product->delete();
            
            return redirect()->route('products.index')->with('success', 'Produk berhasil dihapus permanen!');
            
        } catch (\Illuminate\Database\QueryException $e) {
            // Kalau Satpam Database ngamuk (Error 23000: Foreign Key Constraint)
            if ($e->getCode() == "23000") {
                return redirect()->route('products.index')->with('error', 'GAGAL MENGHAPUS! Produk ini sudah ada di Riwayat Transaksi. Cukup ubah Stok menjadi 0 jika tidak dijual lagi.');
            }
            
            // Kalau ada error database lain
            // SEC (Tio, 2026-10-17 / MEDIUM-3): pesan exception tidak boleh
            // sampai ke browser (bocor skema DB / path server). Detail cukup di log.
            Log::error('ProductController::destroy gagal: ' . $e->getMessage(), ['product_id' => $product->id ?? null]);
            return redirect()->route('products.index')->with('error', 'Terjadi kesalahan sistem. Silakan coba lagi atau hubungi administrator.');
        }
    }
}