<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Product;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        // 1. STATISTIK UMUM
        $todayIncome = Transaction::whereDate('created_at', $today)
            ->where('status', 'success')
            ->sum('total_amount'); // Total Uang Laci Fisik

        $todayTransactionCount = Transaction::whereDate('created_at', $today)
            ->where('status', 'success')
            ->count();

        // 2. LOGIC SPLIT KEUANGAN (SEKOLAH VS SUPPLIER)
        $todayItems = TransactionItem::whereHas('transaction', function ($query) use ($today) {
                $query->whereDate('created_at', $today)->where('status', 'success');
            })->with('product')->get();

        // Variabel Zona 1: Milik Sekolah
        $schoolOwnProductSales = 0;   // Omzet
        $schoolOwnProductCapital = 0; // Modal (HPP)
        
        // Variabel Zona 2: Konsinyasi
        $consignmentSales = 0;        // Uang siswa bayar barang titipan
        $totalToSupplier = 0;         // Hak Bapak Andi dkk (Modal)
        $schoolProfitFromConsignment = 0; // Komisi sekolah

        foreach ($todayItems as $item) {
            if ($item->product->type === 'consignment') {
                // LOGIC BARANG TITIPAN
                $itemTotal = $item->qty * $item->price_at_transaction; // Uang dari siswa
                $supplierCut = $item->qty * $item->product->price_capital; // Harga Modal/Hak Supplier
                $schoolCut = $itemTotal - $supplierCut; // Komisi Sekolah

                $consignmentSales += $itemTotal;
                $totalToSupplier += $supplierCut;
                $schoolProfitFromConsignment += $schoolCut;
            } else {
                // LOGIC BARANG SEKOLAH (BELI PUTUS)
                $itemTotal = $item->qty * $item->price_at_transaction; // Omzet
                $itemCapital = $item->qty * $item->product->price_capital; // Modal belanja

                $schoolOwnProductSales += $itemTotal;
                $schoolOwnProductCapital += $itemCapital;
            }
        }

        // Laba Bersih Barang Sendiri = Omzet - Modal Belanja
        $schoolOwnProductNetProfit = $schoolOwnProductSales - $schoolOwnProductCapital;
        
        // Grand Total Laba Bersih Hari Ini = Laba Barang Sendiri + Komisi Titipan
        $netSchoolProfit = $schoolOwnProductNetProfit + $schoolProfitFromConsignment;

        // 3. PRODUK TERLARIS (TOP 5)
        $topProducts = TransactionItem::select('product_id', DB::raw('SUM(qty) as total_qty'))
            ->whereHas('transaction', function ($query) use ($today) {
                $query->whereDate('created_at', $today)->where('status', 'success');
            })
            ->groupBy('product_id')
            ->orderBy('total_qty', 'desc')
            ->with('product')
            ->limit(5)
            ->get();

        // 4. STOK KRITIS & DATA UMUM
        $lowStockProducts = Product::where('stock', '<', 10)
            ->orderBy('stock', 'asc')
            ->limit(5)
            ->get();

        $totalStudents = Student::count();
        $totalProducts = Product::count();

        // 5. DATA CHART (Biarin aja buat nanti kalau mau dipakai)
        $chartData = Transaction::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total_amount) as total')
            )
            ->where('status', 'success')
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('date')
            ->get();

        return view('dashboard', compact(
            'todayIncome', 'todayTransactionCount', 
            'schoolOwnProductSales', 'schoolOwnProductCapital', 'schoolOwnProductNetProfit',
            'consignmentSales', 'totalToSupplier', 'schoolProfitFromConsignment',
            'netSchoolProfit',
            'topProducts', 'lowStockProducts', 'totalStudents', 'totalProducts'
        ));
    }
}