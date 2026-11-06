<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Billing\KoprasiInvoice;
use App\Models\Billing\KoprasiRefund;
use App\Models\Student;
use Illuminate\Http\Request;

/**
 * Portal orang tua: TAGIHAN SEKOLAH (katering & antar jemput).
 *
 * Datanya milik aplikasi KOPERASI dan dibaca lewat koneksi `koprasi_db`
 * yang READ-ONLY. Kantin tidak pernah menulis ke sana: perubahan harga,
 * pembayaran, dan refund tetap dilakukan admin di aplikasi koperasi.
 *
 * Yang ditampilkan ke ortu SENGAJA dibatasi:
 *  - harga JUAL (unit_price/subtotal), bukan harga beli vendor
 *    (`cost_price`/`cost_total`). Margin sekolah adalah rahasia dagang
 *    dan tidak boleh bocor ke halaman yang bisa dibuka orang tua.
 */
class ParentBillingController extends Controller
{
    /** Beranda tagihan: ringkasan + daftar semua tagihan anak. */
    public function index(Request $request)
    {
        $children = $this->childrenOf($request);
        $selected = $this->selectedChild($request, $children);

        if (! $selected) {
            return view('parent.billing.index', [
                'children' => $children,
                'selected' => null,
                'invoices' => collect(),
                'ringkasan' => ['total' => 0, 'dibayar' => 0, 'sisa' => 0, 'jumlah' => 0],
            ]);
        }

        $invoices = KoprasiInvoice::with(['items', 'payments'])
            ->where('student_id', $selected->id)
            ->orderByDesc('periode')
            ->orderByDesc('id')
            ->get();

        // Ringkasan hanya dari tagihan yang benar-benar menagih uang.
        // Draf dan yang dibatalkan tidak dihitung supaya angka "sisa"
        // tidak membesar karena dokumen yang belum terbit.
        $hitung = $invoices->whereIn('status', ['posted', 'partial', 'paid']);

        $ringkasan = [
            'total' => (float) $hitung->sum('total'),
            'dibayar' => (float) $hitung->sum(fn ($i) => $i->dibayar()),
            'sisa' => (float) $hitung->sum(fn ($i) => $i->sisa()),
            'jumlah' => $hitung->count(),
        ];

        return view('parent.billing.index', [
            'children' => $children,
            'selected' => $selected,
            'invoices' => $invoices,
            'ringkasan' => $ringkasan,
        ]);
    }

    /** Rincian satu tagihan + riwayat pembayarannya. */
    public function show(Request $request, Student $student, int $invoice)
    {
        $this->authorizeChild($request, $student);

        $tagihan = KoprasiInvoice::with(['items', 'payments'])
            ->where('student_id', $student->id)
            ->find($invoice);

        if (! $tagihan) {
            abort(404, 'Tagihan tidak ditemukan untuk anak ini.');
        }

        return view('parent.billing.show', [
            'children' => $this->childrenOf($request),
            'selected' => $student,
            'tagihan' => $tagihan,
        ]);
    }

    /** Riwayat uang kembali (refund) karena absen. */
    public function refunds(Request $request, Student $student)
    {
        $this->authorizeChild($request, $student);

        $refunds = KoprasiRefund::where('student_id', $student->id)
            ->orderByDesc('periode')
            ->orderByDesc('id')
            ->get();

        $totalSelesai = (float) $refunds->where('status', 'selesai')->sum('amount');
        $totalProses = (float) $refunds->whereIn('status', ['dihitung', 'ditransfer'])->sum('amount');

        return view('parent.billing.refunds', [
            'children' => $this->childrenOf($request),
            'selected' => $student,
            'refunds' => $refunds,
            'totalSelesai' => $totalSelesai,
            'totalProses' => $totalProses,
        ]);
    }

    // ------------------------------------------------------------------
    // BANTUAN
    // ------------------------------------------------------------------

    private function childrenOf(Request $request)
    {
        return Student::with('schoolClass')
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get();
    }

    private function selectedChild(Request $request, $children): ?Student
    {
        if ($children->isEmpty()) {
            return null;
        }

        $childId = $request->integer('child_id');

        return $children->firstWhere('id', $childId) ?? $children->first();
    }

    /**
     * Tolak akses bila anak yang diminta bukan milik ortu yang login.
     * Ini bukan sekadar UX: tanpa cek ini, ortu bisa mengganti id di URL
     * dan melihat tagihan anak orang lain.
     */
    private function authorizeChild(Request $request, Student $student): void
    {
        if ((int) $student->user_id !== (int) $request->user()->id) {
            abort(403, 'Anak ini bukan tanggungan akun Anda.');
        }
    }
}
