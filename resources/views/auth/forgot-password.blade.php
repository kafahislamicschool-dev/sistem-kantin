<x-guest-layout>
    <div class="mb-6 text-center">
        <div class="mx-auto w-20 h-20 bg-blue-50 border-2 border-blue-100 rounded-full flex items-center justify-center mb-5 shadow-inner">
            <svg class="w-10 h-10 text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
        </div>
        
        <h2 class="text-2xl font-black text-gray-900 tracking-tight mb-2">Akses Ditolak / Lupa Sandi?</h2>
        <p class="text-sm text-gray-500 font-medium leading-relaxed px-4">
            Sistem Kantin Pintar ini menggunakan jaringan keamanan tertutup. Fitur pemulihan kata sandi secara mandiri telah dinonaktifkan.
        </p>
    </div>

    <div class="bg-[#1A9BD5]/10 border border-[#1A9BD5]/20 rounded-2xl p-5 mb-8 text-center shadow-sm">
        <svg class="w-8 h-8 mx-auto text-[#1A9BD5] mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <p class="text-sm text-gray-700 font-bold leading-relaxed">
            Silakan hubungi <span class="text-[#1A9BD5] font-black uppercase tracking-wider">Administrator Kantin</span> secara langsung untuk meminta akses atau melakukan reset kata sandi pada akun Anda.
        </p>
    </div>

    <div class="flex items-center justify-center">
        <a href="{{ route('login') }}" class="w-full text-center bg-[#1A9BD5] text-white font-black py-3.5 px-4 rounded-xl shadow-md transition-all duration-300 hover:bg-blue-600 hover:shadow-lg hover:-translate-y-0.5 tracking-wide flex items-center justify-center gap-2">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            KEMBALI KE HALAMAN LOGIN
        </a>
    </div>
</x-guest-layout>