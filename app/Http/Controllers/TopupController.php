<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Topup;

class TopupController extends Controller
{
    public function index()
    {
        // Ambil semua data topup beserta nama siswanya, urutkan dari yang paling baru
        $topups = Topup::with('student')->latest()->paginate(15);

        // Hitung total uang yang udah BENERAN MASUK (status = success)
        $totalDanaMasuk = Topup::where('status', 'success')->sum('amount');
        
        // Hitung total transaksi yang masih nyangkut belum dibayar ortu
        $totalPending = Topup::where('status', 'pending')->count();

        return view('topups.index', compact('topups', 'totalDanaMasuk', 'totalPending'));
    }
}