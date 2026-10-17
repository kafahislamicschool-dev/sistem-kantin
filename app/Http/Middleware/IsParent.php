<?php

namespace App\Http\Middleware;

use App\Services\ParentPortalAuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * PORTAL ORANG TUA — FASE 2/3/4: middleware akses area orang tua.
 *
 * FAIL-CLOSED: hanya user terautentikasi dengan role 'parent' yang boleh lewat.
 * User null / role lain → dialihkan (bukan lanjut).
 *
 * FASE 4 menambahkan dua penjagaan:
 *  1. UMUR SESI — sesi portal dibatasi `kantin.parent_portal.session_minutes`
 *     (default 12 jam). Lewat dari itu, ortu harus memasukkan ulang 3 data
 *     pembanding. Sesi diakhiri secara nyata (logout + invalidate), bukan
 *     sekadar diingatkan.
 *  2. RE-VERIFIKASI VERIFIKASI — akun portal yang sudah tidak punya satu pun
 *     siswa tertaut (mis. tautan dipindah admin) langsung dipaksa keluar,
 *     supaya tidak ada sesi yatim.
 */
class IsParent
{
    public function __construct(private ParentPortalAuthService $portalAuth)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                abort(401, 'Unauthenticated.');
            }

            return redirect()->route('parent.login');
        }

        if ($user->role !== 'parent') {
            // Admin/kasir yang iseng buka area ortu → lempar ke dashboard mereka.
            if ($user->isAdmin()) {
                return redirect()->route('dashboard')->with('error', 'Area ini khusus Orang Tua.');
            }

            return redirect()->route('pos.index')->with('error', 'Area ini khusus Orang Tua.');
        }

        // FASE 4: sesi kedaluwarsa → akhiri & minta masuk ulang.
        // Sesi lama (dibuat sebelum FASE 4, tanpa penanda waktu) diadopsi
        // dengan menandainya sekarang, lalu tetap tunduk pada batas waktu.
        if (! $request->session()->has(ParentPortalAuthService::SESSION_VERIFIED_AT)) {
            $request->session()->put(ParentPortalAuthService::SESSION_VERIFIED_AT, now()->timestamp);
        }

        if ($this->portalAuth->secondsRemaining($request) <= 0) {
            return $this->expire($request);
        }

        return $next($request);
    }

    /** Akhiri sesi portal dengan bersih. */
    private function expire(Request $request): Response
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            abort(401, 'Sesi Portal Orang Tua berakhir. Silakan masuk kembali.');
        }

        return redirect()->route('parent.login')
            ->with('parent_portal_expired', true);
    }
}
