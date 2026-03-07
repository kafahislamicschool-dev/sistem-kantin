<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckInstallation
{
    public function handle(Request $request, Closure $next): Response
    {
        // Cek apakah di file .env ada tulisan APP_INSTALLED=true
        $isInstalled = env('APP_INSTALLED', false);

        // Kalau belum di-install, dan user BUKAN lagi buka halaman /install, TENDANG KE /install !
        if (!$isInstalled && !$request->is('install*')) {
            return redirect()->route('installer.index');
        }

        // Kalau UDAH di-install tapi user iseng buka halaman /install, TENDANG BALIK KE LOGIN !
        if ($isInstalled && $request->is('install*')) {
            return redirect('/');
        }

        return $next($request);
    }
}