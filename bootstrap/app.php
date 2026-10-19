<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // PORTAL ORANG TUA (Fase 2 & 3) — rute terpisah agar mudah diaudit.
            Route::middleware('web')
                ->group(base_path('routes/parent.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // SEC (Tio, 2026-10-17 / F16): TRUST PROXY WAJIB.
        // Nginx me-restore IP asli pengunjung dari Cloudflare via
        // `real_ip_header CF-Connecting-IP` (set_real_ip_from hanya CIDR
        // Cloudflare), sehingga REMOTE_ADDR yang diteruskan ke PHP sudah
        // benar. Tanpa ini, Laravel memakai IP Cloudflare edge → semua
        // rate limiter berbasis IP (login admin, portal ortu, API throttle)
        // berbagi satu counter antar SELURUH pengunjung dunia: lockout
        // massal (DoS) + anti-bruteforce per-IP tidak pernah efektif.
        // REMOTE_ADDR hanya bisa dimanipulasi bila penyerang langsung ke
        // port 80/443 origin dengan header palsu — dilindungi fail-closed
        // di Nginx (hanya CIDR Cloudflare yang di-set_real_ip_from) dan
        // hanya CIDR Cloudflare yang dipercaya di sini.
        $middleware->trustProxies(at: [
            '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22',
            '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18',
            '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22',
            '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
            '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        ]);

        // Alias middleware custom (fail-closed) untuk area orang tua.
        $middleware->alias([
            'is_parent' => \App\Http\Middleware\IsParent::class,
            // SEC (Tahap 1): penjaga area POS — hanya admin & kasir (fail-closed).
            'pos_access' => \App\Http\Middleware\EnsurePosAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();