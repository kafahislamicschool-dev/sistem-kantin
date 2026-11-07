<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Exports\TransactionExport;
use Maatwebsite\Excel\Facades\Excel;

class TransactionController extends Controller
{
    // 1. HALAMAN LAPORAN (LIST & FILTER)
    public function index(Request $request)
    {
        // Default tanggal: Hari ini
        $startDate = $request->input('start_date', Carbon::today()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::today()->format('Y-m-d'));

        // Query Transaksi berdasarkan tanggal & Status Success
        $transactions = Transaction::with(['student', 'cashier'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->where('status', 'success')
            ->latest()
            ->paginate(10);

        // Hitung Total Pemasukan di range tanggal tersebut
        $totalOmzet = Transaction::whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->where('status', 'success')
            ->sum('total_amount');

        return view('transactions.index', compact('transactions', 'startDate', 'endDate', 'totalOmzet'));
    }

    // 2. DETAIL TRANSAKSI (INVOICE)
    public function show(Transaction $transaction)
    {
        // Load relasi item produk biar detail belanjaan muncul
        $transaction->load(['items.product', 'student', 'cashier']);
        
        return view('transactions.show', compact('transaction'));
    }

    // METHOD BARU: EXPORT
    /**
     * EXPORT RINCIAN PEMBELIAN (XLSX / CSV).
     *
     * Isinya sengaja disamakan dengan tabel di layar: satu baris per NOTA,
     * dengan kolom Subtotal Pembelian = total_amount nota (uang kotor), dan
     * baris TOTAL PEMASUKAN KOTOR di paling bawah.
     *
     * Rincian per barang / modal / laba / setoran supplier TIDAK diambil di
     * sini karena sudah punya halaman sendiri (Laporan Laba Rugi).
     */
    public function export(Request $request)
    {
        $startDate = $request->input('start_date', now()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        $format = strtolower((string) $request->input('format', 'xlsx'));

        $transactions = Transaction::with(['student.schoolClass', 'cashier'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->where('status', 'success')
            ->orderBy('created_at')
            ->get();

        $periodLabel = Carbon::parse($startDate)->format('d-m-Y')
            . ' s/d '
            . Carbon::parse($endDate)->format('d-m-Y');

        $fileName = 'Rincian-Pembelian-' . Carbon::parse($startDate)->format('Y-m-d')
            . '-sd-' . Carbon::parse($endDate)->format('Y-m-d');

        $export = new TransactionExport($transactions, $periodLabel);

        if ($format === 'csv') {
            return Excel::download(
                new TransactionExport($transactions, $periodLabel, true),
                $fileName . '.csv',
                \Maatwebsite\Excel\Excel::CSV
            );
        }

        return Excel::download($export, $fileName . '.xlsx', \Maatwebsite\Excel\Excel::XLSX);
    }
}