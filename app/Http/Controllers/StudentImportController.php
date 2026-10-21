<?php

namespace App\Http\Controllers;

use App\Services\StudentImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * PORTAL ORANG TUA — FASE 1 (Bulk Import Siswa: CSV & XLSX)
 *
 * Alur 2 langkah (PREVIEW → COMMIT) supaya admin bisa memeriksa hasil
 * validasi per baris sebelum data benar-benar masuk database.
 *
 * KEAMANAN:
 *  - Hanya admin (route dibungkus middleware IsAdmin).
 *  - File divalidasi: tipe (csv/txt/xlsx/xls/ods) + ukuran maks 5 MB.
 *  - Baris hasil parse disimpan di SESSION (bukan file publik) sehingga
 *    tidak bisa diakses/dimodifikasi dari luar.
 *  - CSRF wajib (route web).
 */
class StudentImportController extends Controller
{
    /** Kunci session untuk menyimpan hasil preview sementara. */
    private const SESSION_KEY = 'student_import_preview';

    public function __construct(private readonly StudentImportService $importService)
    {
    }

    /** Halaman import (form upload + panduan). */
    public function index()
    {
        return view('students.import');
    }

    /** Langkah 1: parse + validasi, tampilkan preview. TIDAK menulis ke DB. */
    public function preview(Request $request)
    {
        // SEC: batasi tipe file & ukuran. `mimes` memakai sniffing konten.
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls,ods|max:5120',
        ], [
            'file.mimes' => 'Format file harus CSV atau XLSX/XLS.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $parsed = $this->importService->parse($request->file('file'));

        if ($parsed['error']) {
            return back()->withErrors(['file' => $parsed['error']])->withInput();
        }

        $result = $this->importService->validate($parsed['rows']);

        // Kolom di file yang tidak dikenali. Ditampilkan agar admin tahu
        // datanya TIDAK diimport (dulu hilang tanpa peringatan apa pun).
        $unknownHeaders = $parsed['unknown_headers'] ?? [];

        // Simpan hanya baris VALID + ringkasan ke session. Baris mentah tidak
        // disimpan supaya session tetap kecil dan tidak bisa jadi vektor abuse.
        $request->session()->put(self::SESSION_KEY, [
            'valid' => $result['valid'],
            'summary' => $result['summary'],
            'created_at' => now()->timestamp,
        ]);

        return view('students.import_preview', [
            'valid' => $result['valid'],
            'invalid' => $result['invalid'],
            'summary' => $result['summary'],
            'unknownHeaders' => $unknownHeaders,
        ]);
    }

    /** Langkah 2: commit baris valid yang sudah di-preview ke DB. */
    public function commit(Request $request)
    {
        $preview = $request->session()->get(self::SESSION_KEY);

        if (! $preview || empty($preview['valid'])) {
            return redirect()->route('students.import.page')
                ->with('error', 'Tidak ada data preview untuk di-import. Silakan unggah file lagi.');
        }

        // SEC: preview kedaluwarsa setelah 30 menit (hindari commit data basi).
        if ((now()->timestamp - ($preview['created_at'] ?? 0)) > 1800) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('students.import.page')
                ->with('error', 'Preview sudah kedaluwarsa. Silakan unggah ulang file.');
        }

        try {
            $saved = $this->importService->commit($preview['valid']);
        } catch (\Throwable $e) {
            Log::error('Import siswa: commit gagal. ' . $e->getMessage());

            return redirect()->route('students.import.page')
                ->with('error', 'Gagal menyimpan data import. Tidak ada perubahan yang disimpan.');
        }

        $request->session()->forget(self::SESSION_KEY);

        $summary = $preview['summary'] ?? [];

        $savedCount = is_array($saved) ? (int) ($saved['saved'] ?? 0) : (int) $saved;
        $skippedCount = is_array($saved) ? (int) ($saved['skipped'] ?? 0) : 0;
        $balanceTotal = is_array($saved) ? (float) ($saved['balance_total'] ?? 0) : 0.0;

        $message = sprintf(
            'Import selesai! %d siswa berhasil disimpan. %d baris error dilewati.',
            $savedCount,
            (int) ($summary['invalid'] ?? 0)
        );

        if ($skippedCount > 0) {
            $message .= sprintf(' %d baris dilewati karena NIS/NFC sudah dipakai.', $skippedCount);
        }

        if ($balanceTotal > 0) {
            $message .= ' Total saldo awal terisi: Rp ' . number_format($balanceTotal, 0, ',', '.') . '.';
        }

        return redirect()->route('students.index')->with('success', $message);
    }

    /** Batalkan preview (bersihkan session). */
    public function cancel(Request $request)
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('students.import.page')->with('success', 'Import dibatalkan. Tidak ada data yang disimpan.');
    }

    /** Unduh template CSV (header + contoh baris). */
    public function template()
    {
        $headers = [
            'Content-type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=template_import_siswa.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 supaya Excel membaca aksen/karakter dengan benar.
            fwrite($out, "\xEF\xBB\xBF");
            // Template lengkap: semua kolom yang didukung importer.
            // - nis + nama + kelas  : WAJIB
            // - tanggal lahir, no hp, nfc, saldo awal, email : OPSIONAL
            // Kolom "no hp" adalah nomor ORANG TUA (kunci login portal).
            fputcsv($out, StudentImportService::EXPECTED_HEADERS, ',', '"', '\\');
            fputcsv($out, ['1001', 'Ahmad Fauzan', 'Kelas 1', '2015-08-17', '081234567890', 'E28069150000401B', '50000', 'ortu1@contoh.com'], ',', '"', '\\');
            fputcsv($out, ['1002', 'Siti Aminah', 'Kelas 1', '2015-03-02', '081298765432', '', '0', ''], ',', '"', '\\');
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
