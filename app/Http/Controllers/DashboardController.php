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

        // 1. STATISTIK UTAMA (CARDS)
        $todayIncome = Transaction::whereDate('created_at', $today)
            ->where('status', 'success')
            ->sum('total_amount');

        $todayTransactionCount = Transaction::whereDate('created_at', $today)
            ->where('status', 'success')
            ->count();

        // 2. LOGIC BAGI HASIL & KONSINYASI (TITIPIAN)
        // Kita ambil semua item yang terjual hari ini
        $todayItems = TransactionItem::whereHas('transaction', function ($query) use ($today) {
                $query->whereDate('created_at', $today)->where('status', 'success');
            })->with('product')->get();

        $totalToSupplier = 0;
        $schoolProfitFromConsignment = 0;
        $schoolOwnProductSales = 0;

        foreach ($todayItems as $item) {
            if ($item->product->type === 'consignment') {
                // 🔥 RUMUS BARU: Hitung pakai selisih Harga Jual & Harga Modal
                $supplierCut = $item->qty * $item->product->price_capital; 
                $itemTotal = $item->qty * $item->price_at_transaction; // Total uang dari siswa
                $schoolCut = $itemTotal - $supplierCut; // Selisihnya = Keuntungan Sekolah

                $totalToSupplier += $supplierCut;
                $schoolProfitFromConsignment += $schoolCut;
            } else {
                // Barang Milik Sendiri: Semua masuk omzet sekolah
                $schoolOwnProductSales += ($item->qty * $item->price_at_transaction);
            }
        }

        // Profit Bersih Sekolah Hari Ini = (Omzet Barang Sendiri) + (Komisi Titipan)
        $netSchoolProfit = $schoolOwnProductSales + $schoolProfitFromConsignment;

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
        $lowStockProducts = Product::where('stock', '<', 10) // Kita naikkan limit ke 10 biar lebih waspada
            ->orderBy('stock', 'asc')
            ->limit(5)
            ->get();

        $totalStudents = Student::count();
        $totalProducts = Product::count();

        // 5. DATA CHART (7 Hari Terakhir)
        $chartData = Transaction::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total_amount) as total')
            )
            ->where('status', 'success')
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('date')
            ->get();

        return view('dashboard', compact(
            'todayIncome',
            'todayTransactionCount',
            'totalToSupplier',
            'netSchoolProfit',
            'topProducts',
            'lowStockProducts',
            'totalStudents',
            'totalProducts',
            'chartData'
        ));
    }
}