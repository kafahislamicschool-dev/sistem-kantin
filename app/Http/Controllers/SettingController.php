<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
        ]);

        $setting = Setting::first() ?? new Setting();
        $setting->app_name = $request->app_name;
        $setting->admin_whatsapp = $request->admin_whatsapp;
        $setting->bank_name = $request->bank_name;
        $setting->bank_account_number = $request->bank_account_number;
        $setting->bank_account_name = $request->bank_account_name;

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