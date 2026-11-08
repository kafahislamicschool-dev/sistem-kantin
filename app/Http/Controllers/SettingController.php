<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    public function index()
    {
        $setting = Setting::first() ?? new Setting();
        return view('settings.index', compact('setting'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'app_name' => 'required|string|max:255',
            'admin_whatsapp' => 'nullable|string|max:30',
            'bank_name' => 'nullable|string|max:100',
            'bank_account_number' => 'nullable|string|max:50',
            'bank_account_name' => 'nullable|string|max:150',
            // SVG sengaja TIDAK diizinkan: SVG bisa memuat <script>/<foreignObject>
            // sehingga lolos sebagai XSS tersimpan. Pakai PNG/JPG/WebP saja.
            'logo_path' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'favicon_path' => 'nullable|image|mimes:png,ico|max:1024',
            // Metode pembayaran yang DIAKTIFKAN admin (checkbox).
            // 'array' penting: satu checkbox saja mengirim string, jadi form
            // memakai name="enabled_methods[]" agar selalu array.
            'enabled_methods' => 'nullable|array',
            'enabled_methods.*' => 'string',
        ]);

        // ATURAN: minimal satu metode pembayaran harus tetap aktif.
        //
        // Ditegakkan di server, bukan hanya dengan men-disable checkbox di
        // browser — request bisa dipalsukan. Metode yang selalu aktif (transfer
        // manual) tidak bisa dimatikan, jadi hasilnya tidak pernah kosong.
        $enabledMethods = (array) $request->input('enabled_methods', []);

        if (! PaymentMethod::leavesAtLeastOneEnabled($enabledMethods)) {
            throw ValidationException::withMessages([
                'enabled_methods' => 'Minimal satu metode pembayaran harus aktif. '
                    . 'Semua metode tidak boleh dinonaktifkan sekaligus.',
            ]);
        }

        $setting = Setting::first() ?? new Setting();
        $setting->app_name = $request->app_name;
        $setting->admin_whatsapp = $request->admin_whatsapp;
        $setting->bank_name = $request->bank_name;
        $setting->bank_account_number = $request->bank_account_number;
        $setting->bank_account_name = $request->bank_account_name;

        // Toggle metode pembayaran. Fungsi ini menerima daftar yang AKTIF lalu
        // menyimpan sisanya sebagai nonaktif; kunci asing dan metode yang tidak
        // boleh dimatikan dibuang di sisi server.
        PaymentMethod::saveEnabled($setting, $enabledMethods);

        // Upload Logo Utama
        if ($request->hasFile('logo_path')) {
            if ($setting->logo_path) { Storage::disk('public')->delete($setting->logo_path); }
            $setting->logo_path = $request->file('logo_path')->store('settings', 'public');
        }

        // Upload Favicon (Ikon di Tab Browser)
        if ($request->hasFile('favicon_path')) {
            if ($setting->favicon_path) { Storage::disk('public')->delete($setting->favicon_path); }
            $setting->favicon_path = $request->file('favicon_path')->store('settings', 'public');
        }

        $setting->save();
        return back()->with('success', 'Identitas & Logo Aplikasi Berhasil Diperbarui!');
    }
}