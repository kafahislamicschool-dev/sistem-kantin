<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Http\Requests\ParentClaimRequest;
use App\Services\ParentPortalAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * PORTAL ORANG TUA — FASE 4: SATU PINTU MASUK (tanpa registrasi).
 *
 * Alur (menggantikan Fase 2 "klaim → buat email+password ~ verifikasi email"):
 *  1. Ortu membuka /parent/login (alias: /parent/claim) — form 3 field:
 *     NIS, Tanggal Lahir, 4 Digit Terakhir No. HP.
 *  2. ParentClaimRequest mencocokkan ketiganya (rate limit ganda per-IP &
 *     per-NIS, lockout 15 menit, reCAPTCHA, audit ke parent_claim_logs).
 *  3. Cocok → ParentPortalAuthService langsung membuat sesi authenticated
 *     (akun ortu otomatis bila belum ada) → redirect Dashboard Orang Tua.
 *
 * Tidak ada langkah setup, tidak ada password, tidak ada verifikasi email.
 */
class ParentClaimController extends Controller
{
    public function __construct(private ParentPortalAuthService $portalAuth)
    {
    }

    /** GET /parent/login (juga /parent/claim) — halaman masuk orang tua. */
    public function show(Request $request)
    {
        $user = Auth::user();

        // Sudah masuk sebagai ortu → langsung ke dashboard.
        if ($user && $user->role === 'parent') {
            return redirect()->route('parent.dashboard');
        }

        return view('parent.login', [
            // Umur sesi terakhir (untaian pesan "sesi berakhir", bukan error).
            'expired' => $request->session()->get('parent_portal_expired', false),
        ]);
    }

    /** POST /parent/login (juga /parent/claim) — verifikasi 3 data & login. */
    public function store(ParentClaimRequest $request)
    {
        // Melempar ValidationException bila tidak cocok
        // (audit + rate limit sudah diurus di dalamnya).
        $student = $request->verifyClaim();

        $this->portalAuth->login(
            $request,
            $student,
            remember: $request->boolean('remember')
        );

        $request->session()->flash('status', 'Selamat datang, Bapak/Ibu orang tua dari ' . $student->name . '.');

        return redirect()->route('parent.dashboard');
    }

    /** POST /parent/logout — akhiri sesi orang tua. */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('parent.login')
            ->with('status', 'Anda telah keluar dari Portal Orang Tua.');
    }
}
