<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Product;
use App\Models\Student;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Hitung Omzet Hari Ini
        $todayIncome = Transaction::whereDate('created_at', Carbon::today())
            ->where('status', 'success')
            ->sum('total_amount');

        // 2. Hitung Total Transaksi Hari Ini
        $todayTransactionCount = Transaction::whereDate('created_at', Carbon::today())
            ->where('status', 'success')
            ->count();

        // 3. Cek Barang Stok Menipis (Kurang dari 5)
        $lowStockProducts = Product::where('stock', '<', 5)
            ->orderBy('stock', 'asc')
            ->limit(5)
            ->get();

        // 4. Total Siswa & Produk
        $totalStudents = Student::count();
        $totalProducts = Product::count();

        return view('dashboard', compact(
            'todayIncome', 
            'todayTransactionCount', 
            'lowStockProducts', 
            'totalStudents', 
            'totalProducts'
        ));
    }
}