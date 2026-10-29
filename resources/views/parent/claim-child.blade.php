<x-parent title="Tambah Anak" header="Tambah Anak">
    <a href="{{ route('parent.dashboard') }}" class="tap inline-flex items-center gap-1.5 text-sm font-bold text-gray-500 mb-4">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
        Kembali
    </a>

    <div class="mb-5">
        <h2 class="text-lg font-black text-gray-900">Tambah Anak Lain</h2>
        <p class="text-sm text-gray-500 mt-1 leading-relaxed">
            Punya lebih dari satu anak di sekolah? Masukkan 3 data anak tersebut
            dengan cara yang sama seperti saat Anda masuk.
        </p>
    </div>

    <form method="POST" action="{{ route('parent.claim-child.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="nis" class="block text-sm font-bold text-gray-700 mb-1">NIS Anak</label>
            <input id="nis" name="nis" type="text" inputmode="numeric" value="{{ old('nis') }}" required autocomplete="off"
                   class="w-full tap px-4 py-3 rounded-2xl border-2 @error('nis') border-rose-400 @else border-gray-200 @enderror focus:border-[#1A9BD5] focus:ring-0 text-base font-semibold"
                   placeholder="Contoh: 2024002">
            @error('nis') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="date_of_birth" class="block text-sm font-bold text-gray-700 mb-1">
                Tanggal Lahir Anak <span class="text-rose-500">*</span>
            </label>
            <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}" required
                   max="{{ now()->toDateString() }}"
                   class="w-full tap px-4 py-3 rounded-2xl border-2 @error('date_of_birth') border-rose-400 @else border-gray-200 @enderror focus:border-[#1A9BD5] focus:ring-0 text-base font-semibold">
            @error('date_of_birth') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="phone_last4" class="block text-sm font-bold text-gray-700 mb-1">4 Digit Terakhir No. HP / WhatsApp</label>
            <input id="phone_last4" name="phone_last4" type="text" inputmode="numeric" pattern="[0-9]{4}"
                   maxlength="4" autocomplete="off" required value="{{ old('phone_last4') }}"
                   oninput="this.value = this.value.replace(/\D/g, '').slice(0, 4)"
                   class="w-full tap px-4 py-3 rounded-2xl border-2 text-center text-2xl font-black tracking-[0.6em] @error('phone_last4') border-rose-400 @else border-gray-200 @enderror focus:border-[#1A9BD5] focus:ring-0"
                   placeholder="••••">
            @error('phone_last4') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        </div>

        @if(config('kantin.recaptcha.site_key'))
            <div class="g-recaptcha" data-sitekey="{{ config('kantin.recaptcha.site_key') }}"></div>
            @error('g-recaptcha-response') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        @endif

        <button type="submit" class="tap w-full py-3.5 rounded-2xl bg-[#1A9BD5] hover:bg-[#1585b8] text-white font-black text-base shadow-lg active:scale-[0.98] transition">
            Tambahkan Anak
        </button>
    </form>

    @if(config('kantin.recaptcha.site_key'))
        @push('scripts')
            <script src="https://www.google.com/recaptcha/api.js" async defer></script>
        @endpush
    @endif
</x-parent>
