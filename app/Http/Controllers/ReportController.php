<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Support\ReportMath;
use App\Support\SchoolProfit;
use App\Support\SupplierPayable;
use Carbon\Carbon;
use App\Models\Supplier;

class ReportController extends Controller
{
    public function profit(Request $request)
    {
        // 1. Filter Tanggal (Default: Bulan Ini)
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfMonth();

        // 2. Dua ember yang saling menutup sempurna:
        //    - SchoolProfit   : barang milik sekolah (100% hak kantin)
        //    - SupplierPayable: barang titipan supplier (hak supplier + margin kantin)
        //
        //    Sebelumnya keduanya dihitung ulang di method ini dan di method
        //    cetak, masing-masing dengan query sendiri, sehingga angka layar
        //    dan angka kertas bisa berbeda. Sekarang satu sumber untuk semua.
        $schoolData = SchoolProfit::summarize($startDate, $endDate);
        $supplierData = SupplierPayable::summarize($startDate, $endDate);

        // 3. Angka ringkasan. Semua diturunkan dari dua ember di atas —
        //    tidak ada query hitung ulang, jadi tidak mungkin beda.
        $totalHakSupplier = 0.0;   // uang milik supplier dari barang titipan
        $marginDariTitipan = 0.0;   // bagian kantin dari barang titipan
        $totalSudahDibayar = 0.0;   // hak supplier yang sudah disetor
        $totalBelumDibayar = 0.0;   // hak supplier yang masih kurang
        $omsetTitipan = 0.0;        // uang siswa yang masuk lewat barang titipan

        foreach ($supplierData as $sup) {
            $totalHakSupplier += $sup['total_setoran'];
            $marginDariTitipan += $sup['total_margin'];
            $totalSudahDibayar += $sup['paid'];
            $totalBelumDibayar += $sup['unpaid'];
            $omsetTitipan += $sup['total_omset'];
        }

        $totalOmset = ReportMath::money($schoolData['total_omset'] + $omsetTitipan);

        // Uang yang benar-benar jadi hak kantin: laba barang sendiri +
        // margin dari barang titipan. BUKAN "omset dikurangi semua modal",
        // karena modal barang titipan itu uang supplier, bukan uang kantin.
        //
        // Dipecah menjadi dua ember terpisah karena sekolah perlu tahu dari
        // mana untungnya datang: barang milik sendiri, atau bagi hasil titipan.
        // Penjumlahannya tetap ember yang sama, jadi totalnya tidak mungkin beda.
        $labaInternal = ReportMath::money($schoolData['total_laba']);
        $labaSupplier = ReportMath::money($marginDariTitipan);
        $labaKantin = ReportMath::money($labaInternal + $labaSupplier);

        $totalModalSekolah = ReportMath::money($schoolData['total_modal']);

        // Omset dipecah supaya kartu bisa menunjukkan asal uangnya tanpa
        // menghitung ulang di Blade. Keduanya ember yang sama dengan totalOmset.
        $omsetSekolah = ReportMath::money($schoolData['total_omset']);

        // 4. Lempar datanya ke Tampilan (View)
        return view('reports.profit', compact(
            'totalOmset',
            'labaKantin',
            'labaInternal',
            'labaSupplier',
            'schoolData',
            'supplierData',
            'totalHakSupplier',
            'marginDariTitipan',
            'totalSudahDibayar',
            'totalBelumDibayar',
            'totalModalSekolah',
            'omsetSekolah',
            'omsetTitipan',
            'startDate',
            'endDate'
        ));
    }

    // CETAK STRUK SETORAN SUPPLIER
    public function printSupplier(Request $request, $id)
    {
        $supplier = Supplier::findOrFail($id);

        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfMonth();

        // Struk setoran memakai definisi tagihan yang sama dengan laporan,
        // jadi angkanya tidak mungkin berbeda dari layar. Rincian per barang
        // diambil dari rekap yang sama (SupplierPayable::summarize).
        $rekap = SupplierPayable::summarize($startDate, $endDate)[$supplier->id] ?? null;

        $products = [];
        $totalQty = 0;
        $totalSetoran = 0.0;
        $totalSudahDibayar = 0.0;
        $totalBelumDibayar = 0.0;

        if ($rekap) {
            $products = $rekap['products'];
            $totalQty = $rekap['total_qty'];
            $totalSetoran = ReportMath::money($rekap['total_setoran']);
            $totalSudahDibayar = ReportMath::money($rekap['paid']);
            $totalBelumDibayar = ReportMath::money($rekap['unpaid']);
        }

        // Riwayat pembayaran pada rentang ini, supaya struk bisa menunjukkan
        // mana yang sudah disetor beserta tanggal dan nomor buktinya.
        $settlements = $supplier->settlements()
            ->whereDate('period_start', '>=', $startDate->toDateString())
            ->whereDate('period_end', '<=', $endDate->toDateString())
            ->get();

        return view('reports.print_supplier', compact(
            'supplier', 'products', 'totalQty', 'totalSetoran',
            'totalSudahDibayar', 'totalBelumDibayar', 'settlements',
            'startDate', 'endDate'
        ));
    }

    // FUNGSI CETAK LAPORAN LABA (KEUNTUNGAN SEKOLAH) DARI SUPPLIER TERTENTU
    public function printSupplierProfit(Request $request, $id)
    {
        $supplier = Supplier::findOrFail($id);

        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfMonth();

        // Ambil rekap dari sumber tunggal yang sama dengan laporan layar.
        $rekap = SupplierPayable::summarize($startDate, $endDate)[$supplier->id] ?? null;

        $products = [];
        $totalQty = 0;
        $totalModal = 0.0;
        $totalOmset = 0.0;
        $totalLaba = 0.0;
        $totalPaid = 0.0;
        $totalUnpaid = 0.0;

        if ($rekap) {
            $products = $rekap['products'];
            $totalQty = $rekap['total_qty'];
            $totalModal = ReportMath::money($rekap['total_setoran']);
            $totalOmset = ReportMath::money($rekap['total_omset']);
            $totalLaba = ReportMath::money($rekap['total_margin']);
            $totalPaid = ReportMath::money($rekap['paid']);
            $totalUnpaid = ReportMath::money($rekap['unpaid']);
        }

        return view('reports.print_supplier_profit', compact(
            'supplier', 'products', 'totalQty', 'totalModal', 'totalOmset',
            'totalLaba', 'totalPaid', 'totalUnpaid', 'startDate', 'endDate'
        ));
    }

    // CETAK REKAP KEUNTUNGAN SEMUA SUPPLIER (LAPORAN SEKOLAH)
    //
    // Berbeda dari printSupplier/printSupplierProfit yang hanya memuat satu
    // mitra, method ini mencetak SATU lembar berisi semua mitra sekaligus
    // beserta sub-total keseluruhan, supaya sekolah punya laporan lengkap
    // tanpa harus mencetak satu per satu.
    //
    // Seluruh angka uang tetap berasal dari SupplierPayable::recap(), yang di
    // dalamnya memakai summarize() — sumber tunggal yang sama dengan layar.
    public function printSuppliers(Request $request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfMonth();

        $suppliers = SupplierPayable::recap($startDate, $endDate);
        $totals = SupplierPayable::recapTotals($suppliers);

        return view('reports.print_suppliers', compact(
            'suppliers', 'totals', 'startDate', 'endDate'
        ));
    }

    // CETAK LAPORAN LABA KHUSUS BARANG SEKOLAH
    public function printSchoolProfit(Request $request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfMonth();

        // Sumber tunggal yang sama dengan laporan layar.
        $schoolData = SchoolProfit::summarize($startDate, $endDate);

        return view('reports.print_school_profit', compact('schoolData', 'startDate', 'endDate'));
    }
}