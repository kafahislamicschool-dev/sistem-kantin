<x-guest-layout>
    @if(config('kantin.recaptcha.site_key'))
    <script src="https://www.google.com/recaptcha/enterprise.js" async defer></script>
    @endif
    
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-6">
        @csrf

        <div>
            <label for="email" class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-2">Email Akses</label>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none transition-colors group-focus-within:text-[#1A9BD5]">
                    <svg class="h-5 w-5 text-gray-400 group-focus-within:text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" /></svg>
                </div>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="w-full rounded-2xl border-gray-200 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-3.5 pl-12 pr-4 font-bold text-gray-800 shadow-sm bg-gray-50 focus:bg-white transition-all" placeholder="Masukkan alamat email...">
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2 text-rose-500 text-xs font-bold" />
        </div>

        <div>
            <div class="flex items-center justify-between mb-2">
                <label for="password" class="block text-[11px] font-black text-gray-500 uppercase tracking-widest">Kata Sandi</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-[10px] font-black text-[#1A9BD5] hover:text-blue-700 transition-colors uppercase tracking-wider bg-blue-50 px-2 py-1 rounded-md">
                        Lupa Sandi?
                    </a>
                @endif
            </div>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none transition-colors group-focus-within:text-[#1A9BD5]">
                    <svg class="h-5 w-5 text-gray-400 group-focus-within:text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                </div>
                <input id="password" type="password" name="password" required autocomplete="current-password" class="w-full rounded-2xl border-gray-200 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-3.5 pl-12 pr-4 font-black text-gray-800 shadow-sm bg-gray-50 focus:bg-white transition-all tracking-widest" placeholder="••••••••">
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2 text-rose-500 text-xs font-bold" />
        </div>

        @if(config('kantin.recaptcha.site_key'))
        <div class="mb-2 mt-4 flex flex-col items-center">
            <div class="g-recaptcha" data-sitekey="{{ config('kantin.recaptcha.site_key') }}"></div>
            <x-input-error :messages="$errors->get('g-recaptcha-response')" class="mt-2 text-rose-500 text-[11px] font-black uppercase tracking-widest text-center" />
        </div>
        @endif

        <div class="pt-2">
            <button type="submit" class="w-full flex items-center justify-center gap-2 bg-[#1A9BD5] hover:bg-blue-600 text-white font-black py-4 px-4 rounded-2xl shadow-md shadow-blue-500/30 transition-all duration-300 hover:shadow-lg hover:shadow-blue-500/40 hover:-translate-y-0.5 tracking-widest text-sm uppercase">
                Masuk Sistem
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" /></svg>
            </button>
            
            <div class="mt-4 flex justify-center">
                <label for="remember_me" class="inline-flex items-center cursor-pointer group">
                    <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-[#1A9BD5] shadow-sm focus:ring-[#1A9BD5] group-hover:border-[#1A9BD5] transition-colors" name="remember">
                    <span class="ml-2 text-[11px] font-bold text-gray-500 group-hover:text-gray-800 transition-colors uppercase tracking-widest">Ingat sesi login saya</span>
                </label>
            </div>
        </div>
    </form>
</x-guest-layout>