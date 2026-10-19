<?php

namespace App\Observers;

use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Observer generik: mencatat create / update / delete untuk model yang
 * didaftarkan di AppServiceProvider.
 *
 * Sengaja TIDAK mencatat setiap perubahan wallet_balance di sini, karena
 * perubahan saldo dicatat lebih lengkap oleh ActivityLogger::recordMoney()
 * di jalur bisnisnya (topup, POS, penyesuaian). Kalau dicatat dua kali,
 * log jadi penuh duplikat.
 */
class ActivityObserver
{
    /** Kolom yang perubahannya diabaikan (noise teknis). */
    private const IGNORED = ['updated_at', 'created_at', 'remember_token'];

    public function created(Model $model): void
    {
        ActivityLogger::record('create', $model, [
            'description' => 'Menambah ' . class_basename($model) . ' baru',
            'changes' => ['after' => ActivityLogger::safeAttributes($model)],
        ]);
    }

    public function updated(Model $model): void
    {
        $diff = ActivityLogger::safeDiff($model);

        if (empty($diff['after'])) {
            return;
        }

        $fields = array_values(array_diff(array_keys($diff['after']), self::IGNORED));

        if (empty($fields)) {
            return;
        }

        // Saldo siswa dikelola lewat jalur uang, bukan lewat observer.
        if (class_basename($model) === 'Student' && $fields === ['wallet_balance']) {
            return;
        }

        $summary = collect($fields)
            ->take(4)
            ->map(fn ($f) => $f . ': ' . $this->short($diff['before'][$f] ?? null) . ' -> ' . $this->short($diff['after'][$f] ?? null))
            ->implode(', ');

        ActivityLogger::record('update', $model, [
            'description' => mb_substr('Mengubah ' . class_basename($model) . ' — ' . $summary, 0, 255),
            'changes' => $diff,
        ]);
    }

    public function deleted(Model $model): void
    {
        ActivityLogger::record('delete', $model, [
            'description' => 'Menghapus ' . class_basename($model),
            'changes' => ['before' => ActivityLogger::safeAttributes($model)],
        ]);
    }

    private function short(mixed $value): string
    {
        if (is_null($value) || $value === '') {
            return 'kosong';
        }

        if (is_bool($value)) {
            return $value ? 'ya' : 'tidak';
        }

        return mb_substr((string) $value, 0, 24);
    }
}
