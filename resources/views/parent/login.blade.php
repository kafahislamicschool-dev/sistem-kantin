<x-parent-guest title="Masuk" subtitle="Portal Orang Tua">
    @php
        $recaptchaSiteKey = config('kantin.recaptcha.site_key');
        $recaptchaSecret  = config('kantin.recaptcha.secret_key');
    @endphp

    <div class="mb-6">
        <h2 class="text-xl font-black text-gray-900">Masuk Portal Orang Tua</h2>
        <p class="text-sm text-gray-500 mt-1 leading-relaxed">
            Isi 3 data anak Anda. Tidak perlu daftar, tidak perlu email —
            langsung masuk untuk memantau saldo, riwayat jajan, dan topup.
        </p>
    </div>

    {{-- Sesi sebelumnya berakhir (bukan error, jadi tampil sebagai info) --}}
    @if (! empty($expired))
        <div class="mb-5 rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm font-semibold text-amber-800">
            Sesi Anda sudah berakhir demi keamanan. Silakan masuk kembali.
        </div>
    @endif

    {{-- Pesan status (mis. setelah logout) --}}
    @if (session('status'))
        <div class="mb-5 rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-semibold text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('parent.login.store') }}" class="space-y-4" novalidate>
        @csrf

        {{-- 1) NIS --}}
        <div>
            <label for="nis" class="block text-sm font-bold text-gray-700 mb-1">NIS Anak</label>
            <input id="nis" name="nis" type="text" inputmode="numeric" autocomplete="off"
                   value="{{ old('nis') }}" required autofocus
                   class="w-full tap px-4 py-3 rounded-2xl border-2 @error('nis') border-rose-400 @else border-gray-200 @enderror focus:border-[#1A9BD5] focus:ring-0 text-base font-semibold"
                   placeholder="Contoh: 2024001">
            @error('nis') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        </div>

        {{-- 2) Tanggal Lahir --}}
        <div>
            <label for="date_of_birth" class="block text-sm font-bold text-gray-700 mb-1">
                Tanggal Lahir Anak <span class="text-rose-500">*</span>
            </label>
            <input id="date_of_birth" name="date_of_birth" type="date" required
                   value="{{ old('date_of_birth') }}" max="{{ now()->toDateString() }}"
                   class="w-full tap px-4 py-3 rounded-2xl border-2 @error('date_of_birth') border-rose-400 @else border-gray-200 @enderror focus:border-[#1A9BD5] focus:ring-0 text-base font-semibold">
            @error('date_of_birth') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        </div>

        {{-- 3) 4 digit terakhir No. HP --}}
        <div>
            <label for="phone_last4" class="block text-sm font-bold text-gray-700 mb-1">
                4 Digit Terakhir No. HP / WhatsApp Anak
            </label>
            <input id="phone_last4" name="phone_last4" type="text" inputmode="numeric" pattern="[0-9]{4}"
                   maxlength="4" autocomplete="off" required
                   value="{{ old('phone_last4') }}"
                   oninput="this.value = this.value.replace(/\D/g, '').slice(0, 4)"
                   class="w-full tap px-4 py-3 rounded-2xl border-2 text-center text-2xl font-black tracking-[0.6em] @error('phone_last4') border-rose-400 @else border-gray-200 @enderror focus:border-[#1A9BD5] focus:ring-0"
                   placeholder="••••">
            <p class="mt-1 text-xs text-gray-400">Empat angka terakhir nomor HP yang didaftarkan ke sekolah.</p>
            @error('phone_last4') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2.5 text-sm font-semibold text-gray-600">
            <input type="checkbox" name="remember" value="1"
                   class="w-5 h-5 rounded border-gray-300 text-[#1A9BD5] focus:ring-0">
            Ingat saya di perangkat ini
        </label>

        {{-- reCAPTCHA: tampil & wajib hanya bila site key dikonfigurasi --}}
        @if ($recaptchaSiteKey)
            <div class="pt-1">
                <div class="g-recaptcha" data-sitekey="{{ $recaptchaSiteKey }}"></div>
                @error('g-recaptcha-response')
                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        @endif

        <button type="submit"
                class="tap w-full py-3.5 rounded-2xl bg-[#1A9BD5] hover:bg-[#1585b8] text-white font-black text-base shadow-lg shadow-blue-900/20 active:scale-[0.98] transition">
            Masuk
        </button>
    </form>

    <div class="mt-6 pt-5 border-t border-gray-100">
        <p class="text-xs text-gray-400 leading-relaxed text-center">
            Data tidak cocok? Pastikan NIS, tanggal lahir, dan nomor HP anak sudah benar.
            Bila nomor HP belum didaftarkan, hubungi admin kantin sekolah.
        </p>
    </div>

    @if ($recaptchaSiteKey && $recaptchaSecret)
        @push('scripts')
            <script src="https://www.google.com/recaptcha/api.js" async defer></script>
        @endpush
    @endif
</x-parent-guest>
