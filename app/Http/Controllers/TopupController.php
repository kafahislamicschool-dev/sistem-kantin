<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Topup;
use Carbon\Carbon;

class TopupController extends Controller
{
    public function index(Request $request)
    {
        // 1. Ambil Filter Tanggal (Default Bulan Ini)
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfMonth();
        $search = $request->search;

        // 2. Siapin Query Dasar
        $query = Topup::with('student')->whereBetween('created_at', [$startDate, $endDate]);

        // 3. Kalau Bos Admin nge-pencarian (Cari Nama atau Order ID)
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('order_id', 'like', "%{$search}%")
                  ->orWhereHas('student', function($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // 4. Tarik datanya (Paginasi) dan bawa parameter ke URL
        $topups = $query->latest()->paginate(15)->appends(request()->query());

        // 5. Hitung Total BERDASARKAN FILTER TANGGAL
        $totalDanaMasuk = (clone $query)->where('status', 'success')->sum('amount');
        $totalPending = (clone $query)->where('status', 'pending')->count();

        return view('topups.index', compact('topups', 'totalDanaMasuk', 'totalPending', 'startDate', 'endDate', 'search'));
    }

    // 🔥 FUNGSI EXPORT EXCEL (CSV)
    public function exportCsv(Request $request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfMonth();
        $search = $request->search;

        $query = Topup::with('student')->whereBetween('created_at', [$startDate, $endDate]);

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('order_id', 'like', "%{$search}%")
                  ->orWhereHas('student', function($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $topups = $query->latest()->get();

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=Laporan_TopUp_Siswa_" . date('Ymd') . ".csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['Tanggal TopUp', 'Order ID', 'Nama Siswa', 'Nominal (Rp)', 'Status'];

        $callback = function() use($topups, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns); // Tulis Header
            
            foreach ($topups as $t) {
                // Tulis per baris
                fputcsv($file, [
                    $t->created_at->format('d/m/Y H:i'),
                    $t->order_id,
                    $t->student->name ?? 'Siswa Telah Dihapus',
                    $t->amount,
                    strtoupper($t->status)
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}