<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Integration;
use App\Models\Student;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;

class IntegrationController extends Controller
{
    public function index()
    {
        $setting = Integration::firstOrCreate([], [
            'host' => '127.0.0.1',
            'port' => '3306',
            'database_name' => 'db_ppdb_sekolah',
            'username' => 'root',
            'password' => null
        ]);
        return view('integrations.index', compact('setting'));
    }

    public function update(Request $request)
    {
        $setting = Integration::first();
        $setting->update($request->validate([
            'host' => 'required', 'port' => 'required', 
            'database_name' => 'required', 'username' => 'required',
            'password' => 'nullable'
        ]));
        return back()->with('success', 'Konfigurasi Disimpan!');
    }

    public function sync()
    {
        $tabelTarget = 'student_candidates'; 
        $setting = Integration::first();

        // 1. Setup Koneksi
        Config::set('database.connections.kesiswaan_dynamic', [
            'driver' => 'mysql', 'host' => $setting->host, 'port' => $setting->port,
            'database' => $setting->database_name, 'username' => $setting->username,
            'password' => $setting->password, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '', 'strict' => false, 'engine' => null,
        ]);

        try {
            // 2. Ambil Data
            try {
                $externalStudents = DB::connection('kesiswaan_dynamic')->table($tabelTarget)->get();
            } catch (\Exception $e) {
                return back()->with('error', "Gagal konek/baca tabel. Cek nama database & tabel.");
            }

            if ($externalStudents->isEmpty()) {
                return back()->with('error', "Tabel ditemukan tapi data kosong.");
            }

            // 3. Kelas Default
            $defaultClass = SchoolClass::firstOrCreate(['name' => 'Siswa Baru (PPDB)']);

            $countNew = 0;
            $countUpdated = 0;

            // 4. Looping
            foreach ($externalStudents as $ext) {
                $regId = $ext->id;
                $nama = $ext->nama_lengkap ?? $ext->full_name ?? $ext->name ?? null;

                if (!$nama) continue; // Skip data tanpa nama

                $nisn = $ext->nisn ?? null;
                $finalNis = !empty($nisn) ? $nisn : 'REG-' . $regId;

                // Update or Create (Logic Aman)
                $student = Student::updateOrCreate(
                    ['nis' => $finalNis],
                    [
                        'name'     => $nama,
                        'class_id' => $defaultClass->id,
                        'user_id'  => null, // Wajib null karena migration udah support
                        'phone'    => $ext->no_hp ?? $ext->wa ?? null,
                        'email'    => $ext->email ?? null,
                    ]
                );

                if ($student->wasRecentlyCreated) {
                    $student->wallet_balance = 0;
                    $student->save();
                    $countNew++;
                } else {
                    $countUpdated++;
                }
            }

            return back()->with('success', "SYNC SELESAI! ✅ Masuk: $countNew, Update: $countUpdated.");

        } catch (\Exception $e) {
            // SEC (Tio, 2026-10-17 / MEDIUM-3): detail exception cukup di log,
            // tidak dikirim ke browser (bisa bocor URL endpoint integrasi / kredensial).
            Log::error('IntegrationController::sync gagal: ' . $e->getMessage());
            return back()->with('error', 'Sinkronisasi gagal. Silakan coba lagi atau hubungi administrator.');
        }
    }
}