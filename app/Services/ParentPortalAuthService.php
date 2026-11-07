<?php

namespace App\Services;

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * PORTAL ORANG TUA — FASE 4: Sesi login ringkas (tanpa registrasi).
 *
 * Setelah 3 data pembanding cocok (lihat ParentClaimRequest::verifyClaim()),
 * service ini:
 *  1. Memastikan siswa punya akun orang tua "virtual" (role parent,
 *     is_portal_account = true). Akun dibuat sekali, lalu DIPAKAI ULANG
 *     pada login berikutnya sehingga ID ortu tetap stabil.
 *  2. Menautkan siswa ke akun tsb. Bila NIS dulu sudah diklaim akun
 *     ortu lain (alur lama Fase 2), tautan lama TIDAK dihapus — portal
 *     hanya bisa melihat siswa, tidak bisa memindahkannya.
 *  3. Login-kan akun tersebut ke guard 'web' (guard session yang sama
 *     dengan seluruh aplikasi) & regenerasi session id (anti fixation).
 *
 * KEAMANAN:
 *  - Akun portal: role 'parent' (fail-closed di IsParent), password acak
 *    tak terkirim kemana pun, dan TANPA email sama sekali (users.email = NULL)
 *    karena login hanya memakai 3 data pembanding.
 *  - Semua penulisan dalam satu transaksi + lockForUpdate agar dua
 *    request paralel tidak membuat dua akun ortu.
 */
class ParentPortalAuthService
{
    /** Kunci session: waktu (timestamp) verifikasi berhasil. */
    public const SESSION_VERIFIED_AT = 'parent_portal_verified_at';

    /** Kunci session: student_id yang sedang dipakai saat login. */
    public const SESSION_STUDENT_ID = 'parent_portal_student_id';

    /**
     * Login-kan orang tua untuk siswa yang SUDAH terverifikasi.
     *
     * @param  bool  $remember  token "ingat saya" (device ortu pribadi).
     */
    public function login(Request $request, Student $student, bool $remember = false): User
    {
        $user = DB::transaction(function () use ($student) {
            $locked = Student::query()->whereKey($student->id)->lockForUpdate()->firstOrFail();

            $user = $this->resolvePortalUser($locked);

            // Tautkan siswa ke akun portal. HANYA bila belum terhubung sama
            // sekali — jangan pernah menimpa tautan milik ortu lain.
            if (is_null($locked->user_id)) {
                $locked->user_id = $user->id;
                $locked->save();
            }

            return $user;
        });

        // Kredensial akun portal tidak pernah diberikan ke ortu: login
        // dilakukan di sisi server setelah 3 data pembanding terbukti cocok.
        Auth::login($user, $remember);

        // Anti session fixation: id baru setelah hak akses berubah.
        $request->session()->regenerate();

        $request->session()->put(self::SESSION_VERIFIED_AT, now()->timestamp);
        $request->session()->put(self::SESSION_STUDENT_ID, $student->id);

        return $user;
    }

    /**
     * Sisa masa berlaku sesi ortu (detik). 0 = sudah kedaluwarsa.
     */
    public function secondsRemaining(Request $request): int
    {
        $minutes = (int) config('kantin.parent_portal.session_minutes', 720);
        $verifiedAt = (int) $request->session()->get(self::SESSION_VERIFIED_AT, 0);

        if ($minutes <= 0 || $verifiedAt <= 0) {
            return 0;
        }

        return max(0, ($verifiedAt + $minutes * 60) - now()->timestamp);
    }

    /** Tandai bahwa usia sesi sudah ditampilkan di dashboard (ditawarkan perpanjang). */
    public function markExtendPrompted(Request $request): void
    {
        $request->session()->put('parent_portal_extend_prompted_at', now()->timestamp);
    }

    /** Apakah tawaran "perpanjang sesi" sudah pernah tampil di sesi ini? */
    public function extendPrompted(Request $request): bool
    {
        return $request->session()->has('parent_portal_extend_prompted_at');
    }

    /**
     * Cari / buat akun ortu untuk siswa.
     *
     * Diurutkan dari yang paling aman:
     *  1. Siswa sudah tertaut ke akun role 'parent' → pakai akun itu.
     *  2. Ada akun 'parent' yang tertaut ke SEMUA saudara kandungnya
     *     (nomor HP sama) → pakai akun itu, agar ortu cukup login sekali
     *     untuk melihat semua anaknya.
     *  3. Belum ada → buat akun portal baru.
     */
    private function resolvePortalUser(Student $student): User
    {
        if ($student->user_id) {
            $existing = User::query()->find($student->user_id);

            if ($existing && $existing->role === 'parent') {
                return $existing;
            }

            // Data lama tidak konsisten (tertaut ke akun non-parent).
            // Jangan pernah menaikkan hak akses akun itu — lepaskan tautan
            // agar siswa bisa ditautkan ke akun portal yang benar.
            Log::warning('Portal ortu: siswa tertaut ke akun non-parent, tautan dilepas.', [
                'student_id' => $student->id,
                'user_id' => $student->user_id,
            ]);

            $student->user_id = null;
            $student->save();
        }

        $siblingUser = $this->findSiblingParent($student);
        if ($siblingUser) {
            return $siblingUser;
        }

        return $this->createPortalUser($student);
    }

    /**
     * FASE 4 (multi-anak): ortu dengan beberapa anak cukup memakai nomor HP
     * yang sama di data siswa. Bila salah satu saudara sudah pernah login dan
     * dibuatkan akun portal, akun yang sama dipakai ulang.
     */
    private function findSiblingParent(Student $student): ?User
    {
        $phone = $this->normalizePhone((string) $student->phone);
        if ($phone === '') {
            return null;
        }

        // Ambil kandidat dengan 8 digit terakhir (indeks LIKE), lalu
        // bandingkan ulang secara PERSIS setelah normalisasi.
        $siblingUserIds = Student::query()
            ->whereKeyNot($student->id)
            ->whereNotNull('user_id')
            ->whereNotNull('phone')
            ->where('phone', 'like', '%' . substr($phone, -8))
            ->pluck('user_id')
            ->unique()
            ->values();

        if ($siblingUserIds->isEmpty()) {
            return null;
        }

        // Ambil kandidat + pastikan nomor HP BENAR-BENAR sama (bukan cuma
        // suffix yang mirip) dan akunnya akun portal yang sah.
        $candidates = User::query()
            ->whereIn('id', $siblingUserIds)
            ->where('role', 'parent')
            ->where('is_portal_account', true)
            ->get();

        foreach ($candidates as $candidate) {
            $siblings = Student::query()
                ->where('user_id', $candidate->id)
                ->whereNotNull('phone')
                ->pluck('phone');

            foreach ($siblings as $siblingPhone) {
                if ($this->normalizePhone((string) $siblingPhone) === $phone) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * Normalisasi nomor HP: hanya digit, awalan 62 → 0.
     *
     * ATURAN KETAT NOMOR ORTU (2026-11-07): nomor HP adalah identitas
     * keluarga. Normalisasi ini dipakai di dua tempat yang HARUS konsisten —
     * deteksi saudara saat login (di sini) dan aturan klaim anak di
     * ParentDashboardController — supaya 0812… dan 62812… tidak dianggap
     * dua keluarga berbeda. Bukan untuk autentikasi.
     */
    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if ($digits === null || $digits === '') {
            return '';
        }

        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        }

        return $digits;
    }

    private function createPortalUser(Student $student): User
    {
        // TANPA EMAIL. Portal ortu hanya memakai NIS + tanggal lahir + 4 digit
        // terakhir No. HP, jadi email tidak pernah diminta maupun dibuat.
        // Sebelumnya email sintetis (@portal.invalid) dipakai hanya untuk
        // memenuhi kolom users.email yang NOT NULL, lalu bocor ke antarmuka
        // admin. Kolom tersebut kini nullable (lihat migration 2026_10_21).
        $user = new User();
        $user->name = 'Orang Tua ' . $student->name;
        $user->email = null;
        $user->role = 'parent';
        $user->is_portal_account = true;
        // Password acak — tidak pernah ditampilkan / dikirim ke siapa pun.
        // Bukan autentikasi: ortu masuk lewat 3 data pembanding.
        $user->password = Hash::make(Str::random(64));
        // Tidak ada verifikasi email: akun portal tidak memakai email sama sekali.
        $user->email_verified_at = now();
        $user->save();

        Log::info('Portal ortu: akun portal dibuat otomatis.', [
            'user_id' => $user->id,
            'student_id' => $student->id,
        ]);

        return $user;
    }
}
