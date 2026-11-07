<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Services\SupplierSettlementService;
use App\Support\SupplierPayable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::withCount('products')->latest()->paginate(10);

        $suppliers->getCollection()->transform(function ($supplier) {
            // Angka utang sekarang datang dari SATU definisi (SupplierPayable),
            // bukan query lokal. Sebelumnya halaman ini punya query sendiri,
            // jadi angka "wajib disetor" di sini bisa beda dari laporan.
            $supplier->total_unpaid = SupplierPayable::unpaidTotal((int) $supplier->id);

            // Periode nyata dari utang yang tersisa. Tanpa ini, tombol bayar
            // tidak bisa menyebutkan "periode apa" yang sedang dilunasi, dan
            // form hanya mengirim ID sehingga server menebak sendiri.
            $supplier->unpaid_period = $supplier->total_unpaid > 0
                ? SupplierPayable::unpaidPeriod((int) $supplier->id)
                : null;

            return $supplier;
        });

        return view('suppliers.index', compact('suppliers'));
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);
        Supplier::create(['name' => $request->name]);
        return back()->with('success', 'Supplier Baru Berhasil Ditambahkan!');
    }

    public function update(Request $request, Supplier $supplier)
    {
        $request->validate(['name' => 'required|string|max:255']);
        $supplier->update(['name' => $request->name]);
        return back()->with('success', 'Data Supplier Berhasil Diupdate!');
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->products()->count() > 0) {
            return back()->with('error', 'Gagal! Supplier ini masih memiliki produk di Kantin.');
        }
        $supplier->delete();
        return back()->with('success', 'Supplier Berhasil Dihapus!');
    }

    /**
     * BAYAR SUPPLIER.
     *
     * Dulu method ini menandai LUNAS semua barang titipan supplier dari
     * SELAMANYA, tanpa batas tanggal dan tanpa mencatat nominal/pelaku.
     *
     * Sekarang seluruh proses diserahkan ke SupplierSettlementService, yang
     * membatasi diri pada barang yang belum dibayar untuk supplier itu, lalu
     * menulis satu baris riwayat pembayaran (nominal, periode, pelaku) plus
     * jejak di activity_logs.
     *
     * Periode diambil dari data yang benar-benar menjadi utang supplier itu.
     * Kalau admin sedang melihat laporan dengan rentang tertentu, rentang itu
     * yang dipakai — supaya yang dibayar sama dengan yang tertulis di layar.
     */
    public function settle(Request $request, Supplier $supplier, SupplierSettlementService $service)
    {
        // Rentang dari layar laporan (kalau ada). Kalau tidak dikirim,
        // pakai rentang nota tertua..terbaru dari utang supplier ini.
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start = \Carbon\Carbon::parse($request->input('start_date'))->startOfDay();
            $end = \Carbon\Carbon::parse($request->input('end_date'))->endOfDay();
        } else {
            $period = SupplierPayable::unpaidPeriod((int) $supplier->id);

            if ($period === null) {
                return back()->with('success', 'Tidak ada tagihan tersisa untuk ' . $supplier->name . '.');
            }

            [$start, $end] = $period;
        }

        try {
            $settlement = $service->settle(
                $supplier,
                $start,
                $end,
                $request->input('note')
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            'Setoran ke ' . $supplier->name . ' sebesar Rp '
            . number_format((float) $settlement->amount, 0, ',', '.')
            . ' berhasil dicatat (' . $settlement->items_count . ' baris, '
            . $settlement->units_count . ' unit).'
        );
    }
}