<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SEC (Tahap 1, 2026-10-19): penjaga area Mesin Kasir POS (`/pos/*`).
 *
 * Sebelum middleware ini ada, seluruh grup `/pos/*` hanya dilindungi `auth`.
 * Artinya SETIAP akun yang bisa login — termasuk akun orang tua — boleh
 * memanggil `POST /pos/pay` dan memotong saldo siswa mana pun hanya dengan
 * menebak `nfc_card_id` (4 digit).
 *
 * FAIL-CLOSED: hanya role 'admin' dan 'cashier' yang boleh lewat.
 * Role lain (parent, null, typo role) DITOLAK 403.
 *
 * Catatan desain: untuk request non-JSON kita TIDAK memakai `abort(403)`
 * mentah karena halaman error 403 butuh view tambahan dan bikin kasir
 * bingung. Kita redirect ke portal yang sesuai, KECUALI untuk pemanggilan
 * AJAX/POS (yang memang JSON) — di situ 403 asli dikembalikan supaya
 * SweetAlert di halaman POS menampilkan pesan penolakan.
 */
class EnsurePosAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Belum login sama sekali.
        if (! $user) {
            if ($request->expectsJson()) {
                abort(401, 'Unauthenticated.');
            }

            return redirect()->route('login');
        }

        $role = $user->role ?? null;

        if ($role === 'admin' || $role === 'cashier') {
            return $next($request);
        }

        // Sudah login tapi bukan admin/kasir → tolak, jangan bocor ke POS.
        if ($request->expectsJson()) {
            abort(403, 'Akses Ditolak! Mesin Kasir hanya untuk Admin dan Kasir.');
        }

        if ($role === 'parent') {
            return redirect()->route('parent.dashboard')
                ->with('error', 'Akses Ditolak! Mesin Kasir hanya untuk Admin dan Kasir.');
        }

        return redirect()->route('dashboard')
            ->with('error', 'Akses Ditolak! Mesin Kasir hanya untuk Admin dan Kasir.');
    }
}
