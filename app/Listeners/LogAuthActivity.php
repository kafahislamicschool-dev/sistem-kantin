<?php

namespace App\Listeners;

use App\Services\ActivityLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/**
 * Jejak login / logout / login gagal.
 *
 * Kenapa listener terpisah dan bukan observer User: event auth bawaan Laravel
 * membawa objek User hasil query BARU (bukan sesi), jadi $user->wasChanged()
 * tidak bisa dipakai. Karena itu semua data diambil langsung dari event.
 *
 * ATURAN KEAMANAN:
 *  - Password TIDAK PERNAH disimpan, walau event Failed membawanya.
 *  - Email pada event Failed di-mask sebagian: log admin bisa dibaca orang
 *    lain, dan email utuh + status "gagal" adalah bocoran info akun.
 *  - Logout tanpa user (sesi kedaluwarsa) tetap dicatat dengan pelaku null.
 *
 * Semua penulisan lewat ActivityLogger yang tidak pernah melempar exception,
 * jadi login tidak akan pernah gagal gara-gara logging.
 */
class LogAuthActivity
{
    public function handleLogin(Login $event): void
    {
        ActivityLogger::record('login', $event->user, [
            'description' => 'Login berhasil (' . $event->guard . ').',
        ]);
    }

    public function handleLogout(Logout $event): void
    {
        // Logout manual: pelaku = user yang sedang login.
        // Logout paksa (session flush) bisa datang tanpa user; catat sebagai sistem.
        ActivityLogger::record('logout', $event->user, [
            'description' => $event->user
                ? 'Logout (' . $event->guard . ').'
                : 'Sesi berakhir tanpa logout manual (' . $event->guard . ').',
        ]);
    }

    public function handleFailed(Failed $event): void
    {
        ActivityLogger::record('login_failed', null, [
            'description' => 'Percobaan login GAGAL untuk: '
                . static::maskEmail((string) ($event->credentials['email'] ?? '')),
            // sengaja tidak menyimpan password/credential apa pun
        ]);
    }

    /** rahasia@contoh.com → ra***@contoh.com */
    protected static function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return $email === '' ? '(tanpa email)' : mb_substr($email, 0, 2) . '***';
        }

        [$name, $domain] = explode('@', $email, 2);

        return mb_substr($name, 0, 2) . '***@' . $domain;
    }
}
