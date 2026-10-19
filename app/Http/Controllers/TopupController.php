<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Topup;
use App\Services\ManualTopupService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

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

        // PENTING: 'pending' pada topup manual dan gateway artinya BEDA.
        // Manual  = menunggu keputusan admin (butuh aksi).
        // Gateway = menunggu ortu membayar (tidak butuh aksi admin).
        // Mencampurnya membuat admin merasa ada antrean yang sebenarnya tidak ada.
        $pendingManual = (clone $query)
            ->where('status', 'pending')
            ->where('payment_method', Topup::MANUAL_METHOD)
            ->count();

        $pendingGateway = (clone $query)
            ->where('status', 'pending')
            ->whereIn('payment_method', Topup::GATEWAY_METHODS)
            ->count();

        return view('topups.index', compact(
            'topups',
            'totalDanaMasuk',
            'pendingManual',
            'pendingGateway',
            'startDate',
            'endDate',
            'search'
        ));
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

        // SEC (Tio, 2026-10-17): CSV injection defense — nilai yang diawali
        // karakter formula (=, +, -, @) diprefix dengan apostrof agar tidak
        // dieksekusi sebagai formula oleh Excel/LibreOffice saat dibuka.
        $safe = function ($value) {
            $v = (string) $value;
            return (str_starts_with($v, '=') || str_starts_with($v, '+')
                || str_starts_with($v, '-') || str_starts_with($v, '@')
                || str_starts_with($v, "\t")) ? "'" . $v : $v;
        };

        $callback = function() use($topups, $columns, $safe) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns); // Tulis Header
            
            foreach ($topups as $t) {
                // Tulis per baris
                fputcsv($file, [
                    $safe($t->created_at->format('d/m/Y H:i')),
                    $safe($t->order_id),
                    $safe($t->student->name ?? 'Siswa Telah Dihapus'),
                    $safe($t->amount),
                    strtoupper($t->status)
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // =====================================================================
    // TOPUP MANUAL — SETUJUI / TOLAK
    // =====================================================================

    /**
     * Setujui pengajuan topup manual (status pending → success).
     *
     * Keamanan: route dilindungi middleware IsAdmin + CSRF (POST).
     * Konsistensi: transaction + lockForUpdate + guard status di service.
     */
    public function approve(Request $request, Topup $topup, ManualTopupService $service)
    {
        try {
            $service->approve($topup, (int) $request->user()->id);
        } catch (ValidationException $e) {
            return $this->reviewResponse($request, $topup, 'error', $e->validator->errors()->first('topup'));
        }

        return $this->reviewResponse(
            $request,
            $topup,
            'success',
            'Topup ' . $topup->order_id . ' DISETUJUI. Saldo ' . ($topup->student->name ?? 'siswa')
                . ' bertambah Rp ' . number_format((float) $topup->amount, 0, ',', '.') . '.'
        );
    }

    /** Tolak pengajuan topup manual (status pending → failed). Saldo tidak berubah. */
    public function reject(Request $request, Topup $topup, ManualTopupService $service)
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $service->reject($topup, (int) $request->user()->id, $validated['note'] ?? null);
        } catch (ValidationException $e) {
            return $this->reviewResponse($request, $topup, 'error', $e->validator->errors()->first('topup'));
        }

        return $this->reviewResponse(
            $request,
            $topup,
            'success',
            'Topup ' . $topup->order_id . ' DITOLAK. Saldo siswa tidak berubah.'
        );
    }

    /**
     * Respons seragam: JSON untuk request AJAX, redirect kembali untuk form biasa.
     * Selalu kembali ke halaman /topups dengan filter yang sedang aktif.
     */
    private function reviewResponse(Request $request, Topup $topup, string $key, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'status' => $key === 'success' ? 'ok' : 'error',
                'message' => $message,
                'topup' => [
                    'order_id' => $topup->order_id,
                    'status' => $topup->fresh()->status,
                ],
            ], $key === 'success' ? 200 : 422);
        }

        return redirect()
            ->route('topups.index', $request->only(['start_date', 'end_date', 'search']))
            ->with($key, $message);
    }
}