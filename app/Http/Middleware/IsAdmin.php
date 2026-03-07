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
        // Pengecekan Sakti: Kalau yang login BUKAN Admin
        if ($request->user() && $request->user()->role !== 'admin') {
            
            // Jangan dikasih layar error 403, tapi lempar balik ke mesin kasir!
            // Sekalian bawa pesan error biar SweetAlert di POS.index nyala.
            return redirect()->route('pos.index')->with('error', 'Akses Ditolak! Halaman tersebut khusus Administrator.');
            
        }

        // Kalau yang login beneran Admin (Pak Abdul), silakan lewat!
        return $next($request);
    }
}