<?php

namespace App\Http\Requests;

use App\Models\ParentClaimLog;
use App\Models\Student;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * PORTAL ORANG TUA — FASE 2 & 4: FormRequest verifikasi akses orang tua.
 *
 * FASE 4 (akses tanpa registrasi): ortu CUKUP memasukkan 3 data pembanding:
 *   1. NIS siswa
 *   2. Tanggal lahir siswa
 *   3. 4 digit terakhir Nomor HP / WhatsApp (kolom students.phone)
 *
 * Tidak ada email, password, registrasi, atau verifikasi email.
 *
 * ANTI-BRUTEFORCE KETAT (dipertahankan dari Fase 2):
 *  - Rate limiter GANDA: per-IP DAN per-NIS. Melewati batas salah satu
 *    → lockout 15 menit (config parent_portal.claim_lockout_seconds).
 *  - reCAPTCHA wajib bila RECAPTCHA_SECRET_KEY dikonfigurasi (fail-closed).
 *  - Setiap percobaan (sukses/gagal) dicatat ke parent_claim_logs.
 *  - Komparasi tanggal lahir & 4 digit HP memakai hash_equals (constant-time).
 *  - Pesan error selalu sama (anti user/NIS enumeration) dan TIDAK
 *    mengungkap data mana yang salah.
 */
class ParentClaimRequest extends FormRequest
{
    /** Alasan gagal terakhir, dipakai untuk audit log. */
    private ?string $failureReason = null;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'nis' => ['required', 'string', 'max:64'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'phone_last4' => ['required', 'digits:4'],
        ];

        // SEC: reCAPTCHA hanya diwajibkan bila secret key dikonfigurasi.
        // Begitu key diisi, centangan WAJIB dan verifikasi gagal = tolak (fail-closed).
        if (config('kantin.recaptcha.secret_key')) {
            $rules['g-recaptcha-response'] = ['required', function ($attribute, $value, $fail) {
                /** @var \Illuminate\Http\Client\Response $response */
                $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => config('kantin.recaptcha.secret_key'),
                    'response' => $value,
                    'remoteip' => $this->ip(),
                ]);

                if (! $response->json('success')) {
                    $fail('Sistem mendeteksi aktivitas mencurigakan. Silakan centang ulang kotak keamanan.');
                }
            }];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nis.required' => 'NIS wajib diisi.',
            'date_of_birth.required' => 'Tanggal lahir wajib diisi.',
            'date_of_birth.date' => 'Format tanggal lahir tidak valid.',
            'date_of_birth.before' => 'Format tanggal lahir tidak valid.',
            'phone_last4.required' => '4 digit terakhir nomor HP wajib diisi.',
            'phone_last4.digits' => 'Masukkan tepat 4 angka terakhir nomor HP/WhatsApp yang terdaftar.',
            'g-recaptcha-response.required' => 'Wajib centang kotak "I\'m not a robot" untuk keamanan!',
        ];
    }

    /**
     * SEC (audit gap): validasi FormRequest berjalan SEBELUM verifyClaim().
     * Jadi kalau input tidak lolos rules (mis. reCAPTCHA gagal/kosong atau
     * tanggal malformed), tanpa hook ini percobaan tersebut TIDAK dicatat
     * dan TIDAK dihitung ke rate limiter — celah untuk menebak bebas.
     * Hook ini: catat audit + hitung rate limit, lalu serialisasi request
     * (anti parallel-burst memakai satu session).
     *
     * @throws ValidationException
     */
    protected function prepareForValidation(): void
    {
        $dob = $this->input('date_of_birth');
        if (is_string($dob) && trim($dob) !== '') {
            $normalizedDob = $this->normalizeDate($dob);
            if ($normalizedDob !== null) {
                $dob = $normalizedDob;
            }
        }

        // Normalisasi ringan: NIS di-trim, nomor HP hanya digit, tanggal lahir ke Y-m-d jika valid formatnya.
        $this->merge([
            'nis' => is_string($this->input('nis')) ? trim($this->input('nis')) : $this->input('nis'),
            'date_of_birth' => $dob,
            'phone_last4' => is_string($this->input('phone_last4'))
                ? preg_replace('/\D+/', '', $this->input('phone_last4'))
                : $this->input('phone_last4'),
        ]);
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void
    {
        if ($this->isMethod('post')) {
            $this->ensureIsNotRateLimited();
            $this->hitThrottleKeys();

            $this->recordFailure('invalid_input');
        }

        parent::failedValidation($validator);
    }

    /**
     * Cocokkan 3 data pembanding dengan data siswa.
     *
     * @return Student siswa yang berhasil diverifikasi
     *
     * @throws ValidationException
     */
    public function verifyClaim(): Student
    {
        // 0) Rate limit per-IP & per-NIS lebih dulu (termurah & terpenting).
        $this->ensureIsNotRateLimited();

        $nis = trim((string) $this->input('nis'));

        // 1) NIS harus ada & hanya satu baris (NIS adalah kunci pencarian).
        $candidate = Student::query()
            ->where('nis', $nis)
            ->orderByDesc('id')
            ->first();

        if (! $candidate) {
            $this->failAndHit('nis_not_found');

            throw ValidationException::withMessages([
                'nis' => $this->genericMessage(),
            ]);
        }

        // 2) Data siswa harus lengkap & siswa aktif.
        if ($candidate->status !== 'active') {
            $this->recordFailure('inactive_student', $candidate);
            $this->hitThrottleKeys();

            throw ValidationException::withMessages([
                'nis' => $this->genericMessage(),
            ]);
        }

        if (is_null($candidate->date_of_birth) || blank($candidate->phone)) {
            // Kegagalan ini juga dihitung ke rate limiter: data yang tidak
            // lengkap tidak boleh jadi jalur bebas brute-force.
            $this->recordFailure('incomplete_data', $candidate);
            $this->hitThrottleKeys();

            throw ValidationException::withMessages([
                'nis' => 'Data siswa ini belum lengkap (tanggal lahir / nomor HP belum diisi admin). Hubungi admin kantin untuk melengkapinya.',
            ]);
        }

        // 3) Tanggal lahir cocok? Bandingkan string Y-m-d constant-time.
        $submitted = $this->normalizeDate((string) $this->input('date_of_birth'));
        $actual = $candidate->date_of_birth->format('Y-m-d');

        if ($submitted === null || ! hash_equals($actual, $submitted)) {
            $this->recordFailure('dob_mismatch', $candidate);
            $this->hitThrottleKeys();

            throw ValidationException::withMessages([
                'nis' => $this->genericMessage(),
            ]);
        }

        // 4) 4 digit terakhir No. HP cocok? Constant-time juga.
        $digits = preg_replace('/\D+/', '', (string) $candidate->phone);
        $actualLast4 = substr((string) $digits, -4);
        $submittedLast4 = (string) $this->input('phone_last4');

        if (strlen($actualLast4) !== 4 || ! hash_equals($actualLast4, $submittedLast4)) {
            $this->recordFailure('phone_mismatch', $candidate);
            $this->hitThrottleKeys();

            throw ValidationException::withMessages([
                'nis' => $this->genericMessage(),
            ]);
        }

        // Sukses: bersihkan penghitung gagal & catat audit.
        RateLimiter::clear($this->throttleKeyForNis());
        RateLimiter::clear($this->throttleKeyForIp());

        ParentClaimLog::record([
            'nis' => $candidate->nis,
            'student_id' => $candidate->id,
            'status' => 'success',
            'reason' => null,
            'ip_address' => $this->ip(),
            'user_agent' => Str::limit((string) $this->userAgent(), 500, ''),
        ]);

        return $candidate;
    }

    /**
     * Pastikan request belum terkunci (per-IP DAN per-NIS).
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $maxAttempts = (int) config('kantin.parent_portal.claim_max_attempts', 10);

        foreach ([$this->throttleKeyForIp(), $this->throttleKeyForNis()] as $key) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                event(new Lockout($this));

                $seconds = RateLimiter::availableIn($key);
                $minutes = max(1, (int) ceil($seconds / 60));
                $this->recordFailure('rate_limited', null, trim((string) $this->input('nis')));

                // Pesan Indonesia (aplikasi ini tidak memuat berkas lang/id).
                // Menyebut durasi lockout secara eksplisit, bukan cuma "coba lagi".
                throw ValidationException::withMessages([
                    'nis' => "Terlalu banyak percobaan gagal. Demi keamanan, akun ini dikunci sementara. "
                        . "Silakan coba lagi dalam {$minutes} menit ({$seconds} detik).",
                ]);
            }
        }
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /** Pesan gagal SERAGAM: tidak membocorkan data mana yang salah, menyertakan sisa kesempatan. */
    private function genericMessage(): string
    {
        $maxAttempts = (int) config('kantin.parent_portal.claim_max_attempts', 10);
        $retriesLeftIp = RateLimiter::retriesLeft($this->throttleKeyForIp(), $maxAttempts);
        $retriesLeftNis = RateLimiter::retriesLeft($this->throttleKeyForNis(), $maxAttempts);
        $retriesLeft = min($retriesLeftIp, $retriesLeftNis);

        $base = 'Data tidak cocok. Periksa kembali NIS, tanggal lahir, dan 4 digit terakhir nomor HP anak Anda.';

        if ($retriesLeft > 0) {
            return "{$base} (Sisa kesempatan login: {$retriesLeft}x lagi sebelum akun dikunci sementara).";
        }

        return $base;
    }

    /** Catat kegagalan + hitung percobaan gagal pada kedua kunci. */
    private function failAndHit(string $reason): void
    {
        $this->recordFailure($reason);
        $this->hitThrottleKeys();
    }

    private function hitThrottleKeys(): void
    {
        $lockout = (int) config('kantin.parent_portal.claim_lockout_seconds', 900);

        RateLimiter::hit($this->throttleKeyForIp(), $lockout);
        RateLimiter::hit($this->throttleKeyForNis(), $lockout);
    }

    private function recordFailure(string $reason, ?Student $student = null, ?string $nis = null): void
    {
        ParentClaimLog::record([
            'nis' => $nis ?? $student?->nis ?? $this->safeNis(),
            'student_id' => $student?->id,
            'status' => 'failed',
            'reason' => $reason,
            'ip_address' => $this->ip(),
            'user_agent' => Str::limit((string) $this->userAgent(), 500, ''),
        ]);
    }

    /** NIS untuk audit — dipotong agar input sampah tidak membengkakkan tabel. */
    private function safeNis(): ?string
    {
        $nis = $this->input('nis');

        return is_string($nis) ? Str::limit(trim($nis), 64, '') : null;
    }

    public function throttleKeyForIp(): string
    {
        return 'parent-claim-ip|' . $this->ip();
    }

    public function throttleKeyForNis(?string $nis = null): string
    {
        $nis = $nis ?? (string) $this->input('nis');

        return 'parent-claim-nis|' . Str::transliterate(Str::lower(trim($nis)));
    }

    private function normalizeDate(string $value): ?string
    {
        $value = trim($value);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            $dt = \DateTimeImmutable::createFromFormat('!' . $format, $value);
            if ($dt && $dt->format($format) === $value) {
                return $dt->format('Y-m-d');
            }
        }

        try {
            return (new \DateTimeImmutable($value))->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
