<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Models\SchoolClass;
use App\Models\Topup;
use App\Listeners\LogAuthActivity;
use App\Observers\ActivityObserver;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void { }

    public function boot(): void
    {
        // TRACKING LOG: catat CRUD pada model bisnis inti saja (bukan cache/
        // session/job — itu sampah teknis). Perubahan saldo dicatat terpisah
        // lewat ActivityLogger::recordMoney() di jalur uangnya.
        $tracked = [Student::class, Product::class, Supplier::class, User::class, SchoolClass::class, Topup::class];

        foreach ($tracked as $model) {
            $model::observe(ActivityObserver::class);
        }

        // TRACKING LOG: jejak login/logout/gagal login.
        //
        // Sengaja di sini, bukan di observer User: event auth Laravel membawa
        // objek User hasil query baru sehingga perubahan kolom tidak terlihat.
        // Listener membaca langsung dari event.
        Event::listen(\Illuminate\Auth\Events\Login::class, [LogAuthActivity::class, 'handleLogin']);
        Event::listen(\Illuminate\Auth\Events\Logout::class, [LogAuthActivity::class, 'handleLogout']);
        Event::listen(\Illuminate\Auth\Events\Failed::class, [LogAuthActivity::class, 'handleFailed']);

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