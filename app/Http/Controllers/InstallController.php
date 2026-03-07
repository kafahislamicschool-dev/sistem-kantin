<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class InstallController extends Controller
{
    public function index()
    {
        // Pastikan cuma bisa dibuka kalau belum di-install
        if (env('APP_INSTALLED') == true) {
            return redirect('/');
        }
        return view('install');
    }

    public function setup(Request $request)
    {
        // 1. Validasi Inputan dari Form Web
        $request->validate([
            'app_name' => 'required|string|max:50',
            'db_host' => 'required|string',
            'db_port' => 'required|numeric',
            'db_name' => 'required|string',
            'db_user' => 'required|string',
            'db_pass' => 'nullable|string',
        ]);

        try {
            // 2. Cek Koneksi Database (Beneran nyambung gak nih?)
            $dbConfig = [
                'driver' => 'mysql',
                'host' => $request->db_host,
                'port' => $request->db_port,
                'database' => $request->db_name,
                'username' => $request->db_user,
                'password' => $request->db_pass,
            ];
            config(['database.connections.installer' => $dbConfig]);
            DB::connection('installer')->getPdo();

            // 3. Tulis ulang file .env
            $this->setEnvValue('APP_NAME', '"' . $request->app_name . '"');
            $this->setEnvValue('APP_URL', url('/'));
            $this->setEnvValue('DB_HOST', $request->db_host);
            $this->setEnvValue('DB_PORT', $request->db_port);
            $this->setEnvValue('DB_DATABASE', $request->db_name);
            $this->setEnvValue('DB_USERNAME', $request->db_user);
            $this->setEnvValue('DB_PASSWORD', $request->db_pass ?? '');

            // 4. Kunci Aplikasi biar gak bisa di-install ulang (APP_INSTALLED=true)
            $this->setEnvValue('APP_INSTALLED', 'true');

            // 5. Eksekusi Migrate & Seeder secara paksa di Background!
            Artisan::call('migrate:fresh', [
                '--force' => true,
                '--seed' => true
            ]);

            // 6. Generate Storage Link & Optimize
            Artisan::call('storage:link');
            Artisan::call('optimize:clear');

            return response()->json([
                'status' => 'success',
                'message' => 'Instalasi Berhasil! Super Admin telah dibuat.',
                'redirect' => url('/login')
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal! Pastikan Database sudah dibuat di server: ' . $e->getMessage()
            ], 500);
        }
    }

    // Fungsi Rahasia buat nulis ke file .env
    private function setEnvValue($key, $value)
    {
        $path = base_path('.env');
        if (file_exists($path)) {
            file_put_contents($path, preg_replace(
                "/^{$key}=.*/m",
                "{$key}={$value}",
                file_get_contents($path)
            ));
        }
    }
}