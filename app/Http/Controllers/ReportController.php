<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TransactionItem;
use App\Support\ReportMath;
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

        // 🔥 Wadah baru buat nyimpen rincian Barang Milik Sekolah
        $schoolData = [
            'total_qty' => 0,
            'total_modal' => 0,
            'total_omset' => 0,
            'total_laba' => 0,
            'products' => []
        ];

        foreach ($items as $item) {
            // Hitung dari data yang tersimpan di nota (transaction_items).
            // Rumusnya dipusatkan di ReportMath supaya sama dengan
            // dashboard, laporan supplier, dan struk setoran.
            $omset = ReportMath::lineTotal($item);
            $modal = ReportMath::lineCapital($item);
            $laba  = ReportMath::lineProfit($item);

            $totalOmset += $omset;
            $totalModal += $modal;
            $labaKantin += $laba;

            $product = $item->product;

            // 4A. Hitung Setoran buat Supplier (Hanya Barang Titipan / Consignment)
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
            // 🔥 4B. Hitung Rincian Barang Milik Sekolah (Milik Sendiri)
            else {
                $prodId = $product ? $product->id : 'deleted_'.$item->product_id;
                
                if (!isset($schoolData['products'][$prodId])) {
                    $schoolData['products'][$prodId] = [
                        'name' => $product ? $product->name : 'Produk Telah Dihapus',
                        'qty' => 0,
                        'modal' => 0,
                        'omset' => 0,
                        'laba' => 0
                    ];
                }

                $schoolData['products'][$prodId]['qty'] += $item->qty;
                $schoolData['products'][$prodId]['modal'] += $modal;
                $schoolData['products'][$prodId]['omset'] += $omset;
                $schoolData['products'][$prodId]['laba'] += $laba;

                $schoolData['total_qty'] += $item->qty;
                $schoolData['total_modal'] += $modal;
                $schoolData['total_omset'] += $omset;
                $schoolData['total_laba'] += $laba;
            }
        }

        // 5. Lempar datanya ke Tampilan (View)
        return view('reports.profit', compact(
            'totalOmset', 'totalModal', 'labaKantin', 'supplierData', 'schoolData', 'startDate', 'endDate'
        ));
    }

    // FUNGSI CETAK STRUK SUPPLIER
    public function printSupplier(Request $request, $id)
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
        $totalSetoran = 0;
        $totalQty = 0;

        foreach ($items as $item) {
            $prodId = $item->product_id;
            $modal = ReportMath::lineCapital($item);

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

    // FUNGSI CETAK LAPORAN LABA (KEUNTUNGAN SEKOLAH) DARI SUPPLIER TERTENTU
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
        $totalModal = 0; 
        $totalOmset = 0; 
        $totalLaba = 0;  

        foreach ($items as $item) {
            $prodId = $item->product_id;
            
            $hargaModal = ReportMath::unitCapital($item);
            $hargaJual  = ReportMath::unitPrice($item);

            $modalTotal = ReportMath::lineCapital($item);
            $omsetTotal = ReportMath::lineTotal($item);
            $labaTotal  = ReportMath::lineProfit($item);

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

    // 🔥 FUNGSI BARU: CETAK LAPORAN LABA KHUSUS BARANG SEKOLAH
    public function printSchoolProfit(Request $request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfMonth();

        // Tarik data HANYA untuk barang milik sekolah
        $items = TransactionItem::with(['product', 'transaction'])
            ->whereHas('transaction', function($q) {
                $q->where('status', 'success');
            })
            ->whereHas('product', function($q) {
                // Yang bukan consignment ATAU yang supplier_id nya kosong
                $q->where('type', '!=', 'consignment')->orWhereNull('supplier_id');
            })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $schoolData = [
            'total_qty' => 0,
            'total_modal' => 0,
            'total_omset' => 0,
            'total_laba' => 0,
            'products' => []
        ];

        foreach ($items as $item) {
            $product = $item->product;
            $prodId = $product ? $product->id : 'deleted_'.$item->product_id;

            $omset = ReportMath::lineTotal($item);
            $modal = ReportMath::lineCapital($item);
            $laba  = ReportMath::lineProfit($item);

            if (!isset($schoolData['products'][$prodId])) {
                $schoolData['products'][$prodId] = [
                    'name' => $product ? $product->name : 'Produk Telah Dihapus',
                    'qty' => 0,
                    'modal_per_item' => ReportMath::unitCapital($item),
                    'jual_per_item' => ReportMath::unitPrice($item),
                    'laba_per_item' => ReportMath::unitPrice($item) - ReportMath::unitCapital($item),
                    'total_laba' => 0
                ];
            }

            $schoolData['products'][$prodId]['qty'] += $item->qty;
            $schoolData['products'][$prodId]['total_laba'] += $laba;

            $schoolData['total_qty'] += $item->qty;
            $schoolData['total_modal'] += $modal;
            $schoolData['total_omset'] += $omset;
            $schoolData['total_laba'] += $laba;
        }

        return view('reports.print_school_profit', compact('schoolData', 'startDate', 'endDate'));
    }
}