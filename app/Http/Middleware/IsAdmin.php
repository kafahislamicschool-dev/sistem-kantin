<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Cek: Kalau user BUKAN admin, tendang keluar (403 Forbidden)
        if ($request->user()->role !== 'admin') {
            abort(403, 'AKSES DITOLAK: KHUSUS ADMIN!');
        }

        return $next($request);
    }
}