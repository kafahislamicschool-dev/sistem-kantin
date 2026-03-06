<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TransactionItem;
use Carbon\Carbon;
use App\Models\Supplier;

class ReportController extends Controller
{
    public function profit(Request $request)
    {
        // 1. Filter Tanggal (Default: Bulan Ini)
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfMonth();

        // 2. Tarik Data Transaksi yang Sukses Saja
        $items = TransactionItem::with(['product.supplier', 'transaction'])
            ->whereHas('transaction', function($q) {
                $q->where('status', 'success');
            })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        // 3. Hitung-Hitungan Bos Kantin
        $totalOmset = 0; // Total uang masuk dari siswa (Kotor)
        $totalModal = 0; // Total uang modal (HPP)
        $labaKantin = 0; // Keuntungan bersih kantin
        
        $supplierData = []; // Buat nyimpen data tagihan supplier

        foreach ($items as $item) {
            // Hitung dari data yang tersimpan di nota (transaction_items)
            $omset = $item->qty * $item->price_at_transaction;
            $modal = $item->qty * $item->capital_at_transaction;
            $laba  = $omset - $modal;

            $totalOmset += $omset;
            $totalModal += $modal;
            $labaKantin += $laba;

            // 4. Hitung Setoran buat Supplier (Hanya Barang Titipan / Consignment)
            $product = $item->product;
            if ($product && $product->type == 'consignment' && $product->supplier_id) {
                $supId = $product->supplier_id;
                
                // Bikin wadah induk buat supplier kalau belum ada
                if (!isset($supplierData[$supId])) {
                    $supplierData[$supId] = [
                        'name' => $product->supplier->name ?? 'Tanpa Nama',
                        'total_qty' => 0,
                        'total_setoran' => 0,
                        'products' => [] // Wadah rincian per item/barang
                    ];
                }
                
                // Bikin wadah rincian per nama barang dari supplier tersebut
                $prodId = $product->id;
                if (!isset($supplierData[$supId]['products'][$prodId])) {
                    $supplierData[$supId]['products'][$prodId] = [
                        'name' => $product->name,
                        'qty' => 0,
                        'setoran' => 0
                    ];
                }

                // Tambahin ke Total Keseluruhan Supplier
                $supplierData[$supId]['total_qty'] += $item->qty;
                $supplierData[$supId]['total_setoran'] += $modal; // Hak supplier adalah Harga Modal

                // Tambahin ke Rincian Spesifik Barang
                $supplierData[$supId]['products'][$prodId]['qty'] += $item->qty;
                $supplierData[$supId]['products'][$prodId]['setoran'] += $modal;
            }
        }

        // 5. Lempar datanya ke Tampilan (View)
        return view('reports.profit', compact(
            'totalOmset', 'totalModal', 'labaKantin', 'supplierData', 'startDate', 'endDate'
        ));
    }

    // 🔥 FUNGSI CETAK STRUK SUPPLIER
    public function printSupplier(Request $request, $id)
    {
        $supplier = \App\Models\Supplier::findOrFail($id);
        
        // Ambil filter tanggal dari URL (biar struknya sesuai sama yang tampil di layar)
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfMonth();

        // Tarik data transaksi spesifik barang titipan si supplier ini doang
        $items = TransactionItem::with(['product', 'transaction'])
            ->whereHas('transaction', function($q) {
                $q->where('status', 'success');
            })
            ->whereHas('product', function($q) use ($id) {
                $q->where('supplier_id', $id)->where('type', 'consignment');
            })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $products = [];
        $totalSetoran = 0;
        $totalQty = 0;

        foreach ($items as $item) {
            $prodId = $item->product_id;
            $modal = $item->qty * $item->capital_at_transaction; // Hak supplier = Harga Modal

            if (!isset($products[$prodId])) {
                $products[$prodId] = [
                    'name' => $item->product->name,
                    'qty' => 0,
                    'setoran' => 0
                ];
            }

            $products[$prodId]['qty'] += $item->qty;
            $products[$prodId]['setoran'] += $modal;
            
            $totalQty += $item->qty;
            $totalSetoran += $modal;
        }

        return view('reports.print_supplier', compact(
            'supplier', 'products', 'totalQty', 'totalSetoran', 'startDate', 'endDate'
        ));
    }

    // 🔥 FUNGSI CETAK LAPORAN LABA (KEUNTUNGAN SEKOLAH) DARI SUPPLIER TERTENTU
    public function printSupplierProfit(Request $request, $id)
    {
        $supplier = \App\Models\Supplier::findOrFail($id);
        
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfMonth();

        $items = TransactionItem::with(['product', 'transaction'])
            ->whereHas('transaction', function($q) {
                $q->where('status', 'success');
            })
            ->whereHas('product', function($q) use ($id) {
                $q->where('supplier_id', $id)->where('type', 'consignment');
            })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $products = [];
        $totalQty = 0;
        $totalModal = 0; // Total uang yang disetor ke supplier
        $totalOmset = 0; // Total uang dari siswa
        $totalLaba = 0;  // Keuntungan bersih kantin

        foreach ($items as $item) {
            $prodId = $item->product_id;
            
            $hargaModal = $item->capital_at_transaction;
            $hargaJual = $item->price_at_transaction;
            
            $modalTotal = $item->qty * $hargaModal;
            $omsetTotal = $item->qty * $hargaJual;
            $labaTotal = $omsetTotal - $modalTotal;

            if (!isset($products[$prodId])) {
                $products[$prodId] = [
                    'name' => $item->product->name,
                    'qty' => 0,
                    'harga_modal' => $hargaModal,
                    'harga_jual' => $hargaJual,
                    'laba_per_item' => $hargaJual - $hargaModal,
                    'total_modal' => 0,
                    'total_omset' => 0,
                    'total_laba' => 0
                ];
            }

            $products[$prodId]['qty'] += $item->qty;
            $products[$prodId]['total_modal'] += $modalTotal;
            $products[$prodId]['total_omset'] += $omsetTotal;
            $products[$prodId]['total_laba'] += $labaTotal;
            
            $totalQty += $item->qty;
            $totalModal += $modalTotal;
            $totalOmset += $omsetTotal;
            $totalLaba += $labaTotal;
        }

        return view('reports.print_supplier_profit', compact(
            'supplier', 'products', 'totalQty', 'totalModal', 'totalOmset', 'totalLaba', 'startDate', 'endDate'
        ));
    }
}