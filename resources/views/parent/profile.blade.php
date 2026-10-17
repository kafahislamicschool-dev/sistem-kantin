<x-parent title="Profil" header="Profil Saya">
    {{-- Info akun --}}
    <div class="bg-white rounded-3xl shadow-sm p-5">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-full bg-sky-50 flex items-center justify-center shrink-0">
                <svg class="w-7 h-7 text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
            </div>
            <div class="min-w-0">
                <p class="font-black text-gray-900 text-lg truncate">{{ $user->name }}</p>
                {{-- FASE 4: tidak ada email & tidak ada status verifikasi email. --}}
                <p class="text-xs text-gray-400 font-semibold mt-0.5">
                    Akun Portal Orang Tua
                </p>
            </div>
        </div>

        <div class="mt-4 flex items-start gap-2 p-3 rounded-2xl bg-sky-50 border border-sky-100 text-sky-800 text-xs font-semibold">
            <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            <span>Anda masuk memakai NIS, tanggal lahir, dan 4 digit terakhir nomor HP anak. Tidak perlu email atau verifikasi.</span>
        </div>
    </div>

    {{-- Nama tampilan --}}
    <h2 class="mt-6 mb-2 text-sm font-black text-gray-500 uppercase tracking-wider px-1">Nama Tampilan</h2>
    <form method="POST" action="{{ route('parent.profile.update') }}" class="bg-white rounded-2xl shadow-sm p-5 space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="block text-sm font-bold text-gray-700 mb-1">Nama</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name"
                   class="w-full tap px-4 py-3 rounded-2xl border-2 @error('name') border-rose-400 @else border-gray-200 @enderror focus:border-[#1A9BD5] focus:ring-0 text-base font-semibold">
            @error('name') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        </div>

        <p class="text-xs text-gray-400 font-medium">Nama ini hanya tampilan di portal. Nama resmi siswa tetap diatur oleh admin sekolah.</p>

        <button type="submit" class="tap w-full py-3 rounded-2xl bg-gray-900 hover:bg-black text-white font-bold shadow-lg active:scale-[0.98] transition">
            Simpan Nama
        </button>
    </form>

    {{-- Password opsional --}}
    <h2 class="mt-6 mb-2 text-sm font-black text-gray-500 uppercase tracking-wider px-1">Kata Sandi (Opsional)</h2>
    <form method="POST" action="{{ route('parent.profile.password') }}" class="bg-white rounded-2xl shadow-sm p-5 space-y-4">
        @csrf
        @method('PUT')

        <p class="text-xs text-gray-500 font-medium leading-relaxed">
            Tidak wajib. Portal tetap bisa dimasuki dengan 3 data anak tanpa kata sandi.
            Isi hanya bila Anda ingin menambah lapisan keamanan di perangkat ini.
        </p>

        <div>
            <label for="new_password" class="block text-sm font-bold text-gray-700 mb-1">Kata Sandi Baru</label>
            <input id="new_password" name="password" type="password" autocomplete="new-password"
                   class="w-full tap px-4 py-3 rounded-2xl border-2 @error('password') border-rose-400 @else border-gray-200 @enderror focus:border-[#1A9BD5] focus:ring-0 text-base font-semibold"
                   placeholder="Minimal 8 karakter">
            @error('password') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="new_password_confirmation" class="block text-sm font-bold text-gray-700 mb-1">Konfirmasi Kata Sandi Baru</label>
            <input id="new_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                   class="w-full tap px-4 py-3 rounded-2xl border-2 border-gray-200 focus:border-[#1A9BD5] focus:ring-0 text-base font-semibold">
        </div>

        <button type="submit" class="tap w-full py-3 rounded-2xl bg-[#1A9BD5] hover:bg-[#1585b8] text-white font-bold shadow-lg active:scale-[0.98] transition">
            Simpan Kata Sandi
        </button>
    </form>

    {{-- Logout --}}
    <form method="POST" action="{{ route('parent.logout') }}" class="mt-6">
        @csrf
        <button type="submit" class="tap w-full py-3.5 rounded-2xl border-2 border-rose-200 text-rose-600 font-bold bg-white active:scale-[0.98] transition flex items-center justify-center gap-2">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
            Keluar
        </button>
    </form>
</x-parent>
