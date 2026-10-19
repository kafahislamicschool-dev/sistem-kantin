<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Perekam jejak aktivitas.
 *
 * Aturan penting:
 *  1. TIDAK PERNAH melempar exception. Logging tidak boleh menggagalkan aksi
 *     bisnis (mis. create produk gagal hanya karena log error).
 *  2. Kolom sensitif tidak pernah disimpan nilainya.
 *  3. Nilai "sebelum" disalin, bukan referensi, agar tidak berubah walau
 *     objek aslinya diubah kemudian.
 */
class ActivityLogger
{
    /** Batas nominal yang dianggap perlu ditinjau (flag_large_amount). */
    public const LARGE_AMOUNT = 100000.0;

    /** Fragmen nama kolom yang nilainya tidak boleh masuk log. */
    private const SENSITIVE_COLUMNS = ['password', 'token', 'secret', 'key', 'credential'];

    /**
     * Catat satu aktivitas.
     */
    public static function record(string $event, ?Model $subject = null, array $attributes = []): ?ActivityLog
    {
        try {
            $actor = auth()->user();

            $payload = array_merge([
                'actor_id' => $actor?->id,
                'actor_name' => $actor?->name,
                'actor_role' => $actor?->role,
                'event' => $event,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'subject_label' => $subject ? static::labelFor($subject) : null,
                'ip_address' => static::safeIp(),
                'user_agent' => static::safeUserAgent(),
                'created_at' => now(),
            ], $attributes);

            return ActivityLog::create($payload);
        } catch (\Throwable $e) {
            // Jangan pernah menggagalkan transaksi bisnis karena log.
            Log::warning('activity_log.gagal', [
                'event' => $event,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Catat aktivitas terkait uang (topup / penyesuaian saldo).
     *
     * @param  string  $kind  topup_manual|topup_approve|topup_reject|topup_gateway|wallet_adjust|pos_pay
     */
    public static function recordMoney(
        string $kind,
        Student $student,
        float $amount,
        float $before,
        float $after,
        array $context = []
    ): ?ActivityLog {
        $actor = auth()->user();

        // Pelaku == orang tua siswa itu sendiri? Ini pola topup "ke keluarga
        // sendiri" yang perlu ditinjau.
        $selfFamily = $actor && (int) $student->user_id === (int) $actor->id;

        // Nominal besar (mutlak), dipakai sebagai penanda awal.
        $largeAmount = abs($amount) >= self::LARGE_AMOUNT;

        return static::record($kind, $student, array_merge([
            'description' => $context['description'] ?? null,
            'amount' => $amount,
            'balance_before' => $before,
            'balance_after' => $after,
            'payment_method' => $context['payment_method'] ?? null,
            'reference' => $context['reference'] ?? null,
            'changes' => $context['changes'] ?? null,
            'flag_self_family' => $selfFamily,
            'flag_large_amount' => $largeAmount,
            // Sorot hanya kombinasi yang benar-benar berisiko: nilai besar
            // DAN ke keluarga sendiri.
            'flag_needs_review' => $selfFamily && $largeAmount,
        ], $context['overrides'] ?? []));
    }

    /**
     * Diff aman untuk observer: hanya atribut yang berubah, kolom sensitif
     * diganti penanda.
     */
    public static function safeDiff(Model $model): array
    {
        $before = [];
        $after = [];

        foreach ($model->getChanges() as $field => $value) {
            if (in_array($field, ['updated_at', 'created_at'], true)) {
                continue;
            }

            if (static::isSensitive($field)) {
                $before[$field] = '***';
                $after[$field] = '***';
                continue;
            }

            $before[$field] = static::normalize($model->getOriginal($field));
            $after[$field] = static::normalize($value);
        }

        return ['before' => $before, 'after' => $after];
    }

    /** Atribut aman untuk create/delete. */
    public static function safeAttributes(Model $model): array
    {
        $out = [];

        foreach ($model->getAttributes() as $field => $value) {
            $out[$field] = static::isSensitive($field) ? '***' : static::normalize($value);
        }

        return $out;
    }

    public static function isSensitive(string $field): bool
    {
        $field = strtolower($field);

        foreach (self::SENSITIVE_COLUMNS as $fragment) {
            if (str_contains($field, $fragment)) {
                return true;
            }
        }

        return false;
    }

    /** Label manusiawi untuk objek yang di-log. */
    private static function labelFor(Model $model): ?string
    {
        foreach (['name', 'order_id', 'sku', 'email', 'title'] as $attr) {
            $value = $model->getAttribute($attr);

            if (filled($value)) {
                return mb_substr((string) $value, 0, 191);
            }
        }

        return mb_substr(class_basename($model) . '#' . $model->getKey(), 0, 191);
    }

    private static function normalize(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_bool($value) || is_null($value) || is_int($value) || is_float($value)) {
            return $value;
        }

        return mb_substr((string) $value, 0, 500);
    }

    /** IP aman: bisa kosong/gagal saat CLI atau queue. */
    private static function safeIp(): ?string
    {
        try {
            return request()->ip();
        } catch (\Throwable) {
            return null;
        }
    }

    private static function safeUserAgent(): ?string
    {
        try {
            return mb_substr((string) request()->userAgent(), 0, 255) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}
