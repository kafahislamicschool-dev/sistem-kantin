<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Schema;
use App\Models\Setting;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void { }

    public function boot(): void
    {
        // Pengecekan aman agar tidak error saat fresh install/migrate database
        try {
            if (Schema::hasTable('settings')) {
                $globalSetting = Setting::first();
                View::share('globalSetting', $globalSetting); // Share ke SEMUA view blade!
            }
        } catch (\Exception $e) {
            // Abaikan jika database belum siap
        }
    }
}