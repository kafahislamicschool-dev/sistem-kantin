<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Http; // 🔥 IMPORT HTTP BUAT NGOBROL SAMA GOOGLE

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];

        // SEC: reCAPTCHA hanya diwajibkan bila RECAPTCHA_SECRET_KEY dikonfigurasi.
        // Tanpa key, login berjalan seperti normal (flow bisnis tidak berubah);
        // begitu key diisi, centangan wajib dan gagal tertutup bila verifikasi Google gagal.
        if (config('kantin.recaptcha.secret_key')) {
            $rules['g-recaptcha-response'] = ['required', function ($attribute, $value, $fail) {
                // Tembak API Google buat ngecek keaslian centangan user
                /** @var \Illuminate\Http\Client\Response $response */
                $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => config('kantin.recaptcha.secret_key'),
                    'response' => $value,
                    'remoteip' => request()->ip()
                ]);

                // Kalau Google bilang ini BOT atau gagal validasi
                if (!$response->json('success')) {
                    $fail('Sistem mendeteksi aktivitas mencurigakan. Coba centang ulang!');
                }
            }];
        }

        return $rules;
    }

    /**
     * Custom pesan error biar lebih elegan pakai bahasa Indonesia
     */
    public function messages(): array
    {
        return [
            'g-recaptcha-response.required' => 'Wajib centang kotak "I\'m not a robot" untuk keamanan!',
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}