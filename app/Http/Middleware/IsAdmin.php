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
        $user = $request->user();

        // SEC (MEDIUM-1 / fail-closed): middleware ini WAJIB menolak akses
        // kecuali terbukti pemanggilnya admin. Sebelumnya ditulis
        // `if ($request->user() && $request->user()->role !== 'admin')`,
        // sehingga bila `user()` bernilai null (sesi anonim / token Sanctum
        // tanpa guard) pengecekan terlewat dan request LOLOS ke area admin.
        //
        // Logika baru: "gagal ke arah aman" — user null, user tanpa role,
        // atau role selain admin semuanya DITOLAK.
        if (! $user || $user->role !== 'admin') {

            // Belum login: kalau request mengharapkan JSON (API/AJAX)
            // kembalikan 401, kalau tidak lempar ke halaman login.
            if (! $user) {
                if ($request->expectsJson()) {
                    abort(401, 'Unauthenticated.');
                }

                return redirect()->route('login');
            }

            // Sudah login tapi bukan admin: jangan kasih layar error 403,
            // lempar balik ke mesin kasir biar SweetAlert di POS nyala.
            return redirect()->route('pos.index')->with('error', 'Akses Ditolak! Halaman tersebut khusus Administrator.');
        }

        // Kalau yang login beneran Admin, silakan lewat!
        return $next($request);
    }
}