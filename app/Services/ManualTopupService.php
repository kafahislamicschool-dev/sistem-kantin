<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Topup;
use App\Models\WalletLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * TOPUP MANUAL — keputusan admin/kasir atas pengajuan topup 'pending'.
 *
 * Aturan keamanan & konsistensi:
 *  - Semua perubahan saldo dibungkus DB::transaction().
 *  - Record Topup dan Student di-lockForUpdate() → dua admin yang menekan
 *    "Setujui" bersamaan tidak dapat menambah saldo dua kali.
 *  - Status wajib masih 'pending' (idempotent guard): topup yang sudah
 *    success/failed akan ditolak dengan ValidationException.
 *  - Saldo diubah lewat assignment eksplisit (wallet_balance tidak fillable)
 *    dan SELALU diikuti WalletLog sebagai audit trail.
 *  - Setiap keputusan dicatat ke log aktivitas aplikasi (channel 'daily').
 */
class ManualTopupService
{
    /**
     * Setujui topup manual: status → success + saldo siswa bertambah.
     */
    public function approve(Topup $topup, int $actorId): Topup
    {
        return DB::transaction(function () use ($topup, $actorId) {
            $locked = Topup::whereKey($topup->id)->lockForUpdate()->firstOrFail();

            $this->guardPending($locked, 'disetujui');

            $student = Student::whereKey($locked->student_id)->lockForUpdate()->firstOrFail();

            $amount = (float) $locked->amount;
            $lastBalance = (float) $student->wallet_balance;
            $newBalance = $lastBalance + $amount;

            // Update topup lebih dulu — status 'success' hanya bisa dicapai
            // oleh satu request karena baris terkunci.
            $locked->status = Topup::STATUS_SUCCESS;
            $locked->reviewed_by = $actorId;
            $locked->reviewed_at = now();
            $locked->review_note = 'Topup Manual disetujui Admin';
            $locked->save();

            $student->wallet_balance = $newBalance;
            $student->save();

            WalletLog::create([
                'student_id' => $student->id,
                'type' => 'topup',
                'amount' => $amount,
                'last_balance' => $lastBalance,
                'new_balance' => $newBalance,
                'description' => 'Topup Manual disetujui Admin',
            ]);

            $this->logActivity('TOPUP_APPROVED', $locked, $actorId, [
                'amount' => $amount,
                'last_balance' => $lastBalance,
                'new_balance' => $newBalance,
            ]);

            return $locked;
        });
    }

    /**
     * Tolak topup manual: status → failed. Saldo siswa TIDAK berubah.
     */
    public function reject(Topup $topup, int $actorId, ?string $note = null): Topup
    {
        return DB::transaction(function () use ($topup, $actorId, $note) {
            $locked = Topup::whereKey($topup->id)->lockForUpdate()->firstOrFail();

            $this->guardPending($locked, 'ditolak');

            $locked->status = Topup::STATUS_FAILED;
            $locked->reviewed_by = $actorId;
            $locked->reviewed_at = now();
            $locked->review_note = $note ? mb_substr($note, 0, 255) : 'Topup Manual ditolak Admin';
            $locked->save();

            // SENGAJA tidak menyentuh wallet_balance / WalletLog.

            $this->logActivity('TOPUP_REJECTED', $locked, $actorId, [
                'amount' => (float) $locked->amount,
                'note' => $locked->review_note,
            ]);

            return $locked;
        });
    }

    /**
     * Guard idempotent / race-condition: hanya topup 'pending' yang boleh
     * diputuskan. Topup non-manual (midtrans) diputuskan lewat callback
     * Midtrans, bukan tombol admin — tetapi tetap boleh disetujui manual
     * oleh admin setelah verifikasi (mis. callback gagal), sehingga tidak
     * dibatasi payment_method di sini.
     */
    private function guardPending(Topup $topup, string $action): void
    {
        if ($topup->status !== Topup::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'topup' => 'Pengajuan topup ' . $topup->order_id . ' sudah berstatus "'
                    . $topup->status . '" dan tidak bisa ' . $action . ' lagi.',
            ]);
        }
    }

    /** Log aktivitas aplikasi (tanpa data sensitif). */
    private function logActivity(string $event, Topup $topup, int $actorId, array $context = []): void
    {
        Log::info('topup.activity', array_merge([
            'event' => $event,
            'topup_id' => $topup->id,
            'order_id' => $topup->order_id,
            'student_id' => $topup->student_id,
            'actor_user_id' => $actorId,
            'status' => $topup->status,
        ], $context));
    }
}
