<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Product;
use App\Models\Student;
use App\Models\Topup;
use App\Support\ReportMath;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        // ====================================================================
        // 1. STATISTIK UMUM & KEUANGAN HARI INI
        // ====================================================================
        $todayIncome = Transaction::whereDate('created_at', $today)
            ->where('status', 'success')
            ->sum('total_amount');

        $todayTransactionCount = Transaction::whereDate('created_at', $today)
            ->where('status', 'success')
            ->count();

        // ====================================================================
        // 2. LOGIC SPLIT KEUANGAN (ZONA SEKOLAH VS ZONA SUPPLIER)
        // ====================================================================
        $todayItems = TransactionItem::whereHas('transaction', function ($query) use ($today) {
                $query->whereDate('created_at', $today)->where('status', 'success');
            })->with('product')->get();

        $schoolOwnProductSales = 0;
        $schoolOwnProductCapital = 0;
        
        $consignmentSales = 0;
        $totalToSupplier = 0;
        $schoolProfitFromConsignment = 0;

        foreach ($todayItems as $item) {
            // Semua angka baris dihitung lewat ReportMath supaya dashboard
            // memakai definisi omset/modal yang sama dengan laporan laba dan
            // laporan supplier (snapshot harga modal, bukan harga master).
            $itemTotal = ReportMath::lineTotal($item);
            $itemCapital = ReportMath::lineCapital($item);

            if ($item->product->type === 'consignment') {
                $supplierCut = ReportMath::supplierCut($item);
                $schoolCut = ReportMath::money($itemTotal - $supplierCut);

                $consignmentSales += $itemTotal;
                $totalToSupplier += $supplierCut;
                $schoolProfitFromConsignment += $schoolCut;
            } else {
                $schoolOwnProductSales += $itemTotal;
                $schoolOwnProductCapital += $itemCapital;
            }
        }

        $schoolOwnProductNetProfit = $schoolOwnProductSales - $schoolOwnProductCapital;
        $netSchoolProfit = $schoolOwnProductNetProfit + $schoolProfitFromConsignment;

        // ====================================================================
        // 3. PERINGATAN STOK & PRODUK TERLARIS
        // ====================================================================
        $topProducts = TransactionItem::select('product_id', DB::raw('SUM(qty) as total_qty'))
            ->whereHas('transaction', function ($query) use ($today) {
                $query->whereDate('created_at', $today)->where('status', 'success');
            })
            ->groupBy('product_id')
            ->orderBy('total_qty', 'desc')
            ->with('product')
            ->limit(5)
            ->get();

        $lowStockProducts = Product::where('stock', '<', 10)
            ->orderBy('stock', 'asc')
            ->limit(5)
            ->get();

        $totalStudents = Student::count();
        $totalProducts = Product::count();

        // ====================================================================
        // 4. DATA GRAFIK (CHART) DINAMIS - SIAP DISAJIKAN KE APEXCHARTS
        // ====================================================================
        
        // A. Data Mingguan (7 Hari Terakhir)
        $weeklyRaw = Transaction::select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(total_amount) as total'))
            ->where('status', 'success')->where('created_at', '>=', Carbon::today()->subDays(6))
            ->groupBy('date')->get();
        
        $weeklyLabels = [];
        $weeklyData = [];
        for ($i = 6; $i >= 0; $i--) {
            $dateStr = Carbon::today()->subDays($i)->format('Y-m-d');
            $weeklyLabels[] = Carbon::parse($dateStr)->translatedFormat('d M'); // Cth: 07 Mar
            $weeklyData[] = $weeklyRaw->where('date', $dateStr)->first()->total ?? 0;
        }

        // B. Data Tahunan (12 Bulan di Tahun Ini)
        $yearlyRaw = Transaction::select(DB::raw('MONTH(created_at) as month'), DB::raw('SUM(total_amount) as total'))
            ->where('status', 'success')->whereYear('created_at', Carbon::now()->year)
            ->groupBy('month')->get();
            
        $yearlyLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
        $yearlyData = [];
        for ($m = 1; $m <= 12; $m++) {
            $yearlyData[] = $yearlyRaw->where('month', $m)->first()->total ?? 0;
        }

        // Bungkus jadi JSON biar Front-End Javascript gampang bacanya
        $chartData = json_encode([
            'weekly' => ['labels' => $weeklyLabels, 'data' => $weeklyData],
            'yearly' => ['labels' => $yearlyLabels, 'data' => $yearlyData],
        ]);

        // ====================================================================
        // 5. TIMELINE LOG AKTIVITAS (INTEGRASI MULTI-TABLE)
        // ====================================================================
        $activities = collect();

        // Ambil 5 Transaksi Terakhir
        $latestTransactions = Transaction::with('cashier', 'student')->latest()->take(5)->get();
        foreach($latestTransactions as $trx) {
            $activities->push([
                'timestamp' => $trx->created_at,
                'type' => 'transaction',
                'title' => 'Transaksi Selesai',
                'desc' => "Kasir {$trx->cashier->name} melayani pembelian siswa {$trx->student->name} senilai Rp " . number_format($trx->total_amount, 0, ',', '.'),
                'time_human' => $trx->created_at->diffForHumans()
            ]);
        }

        // Ambil 5 Top-Up Terakhir
        $latestTopups = Topup::with('student')->where('status', 'success')->latest()->take(5)->get();
        foreach($latestTopups as $topup) {
            $activities->push([
                'timestamp' => $topup->created_at,
                'type' => 'topup',
                'title' => 'Dana Top-Up Masuk',
                'desc' => "Saldo sebesar Rp " . number_format($topup->amount, 0, ',', '.') . " berhasil ditambahkan ke akun {$topup->student->name}.",
                'time_human' => $topup->created_at->diffForHumans()
            ]);
        }

        // Ambil 5 Barang Baru Terakhir
        $latestProducts = Product::latest()->take(5)->get();
        foreach($latestProducts as $prod) {
            $activities->push([
                'timestamp' => $prod->created_at,
                'type' => 'product',
                'title' => 'Barang Baru Ditambahkan',
                'desc' => "Admin menambahkan item baru: {$prod->name} (" . ($prod->type == 'consignment' ? 'Titipan Supplier' : 'Milik Sekolah') . ").",
                'time_human' => $prod->created_at->diffForHumans()
            ]);
        }

        // Urutkan dari yang paling baru kejadiannya, lalu ambil 8 teratas saja buat ditampilin
        $recentActivities = $activities->sortByDesc('timestamp')->take(8)->values();


        return view('dashboard', compact(
            'todayIncome', 'todayTransactionCount', 
            'schoolOwnProductSales', 'schoolOwnProductCapital', 'schoolOwnProductNetProfit',
            'consignmentSales', 'totalToSupplier', 'schoolProfitFromConsignment',
            'netSchoolProfit',
            'topProducts', 'lowStockProducts', 'totalStudents', 'totalProducts',
            'chartData', 'recentActivities'
        ));
    }
}