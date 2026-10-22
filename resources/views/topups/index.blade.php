<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-[#1A9BD5] rounded-xl text-white shadow-md">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </div>
            <div>
                <h2 class="font-black text-xl text-gray-800 tracking-tight">
                    Laporan Dana Masuk (Top-Up)
                </h2>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-0.5">Rekapitulasi Pembayaran Gateway</p>
            </div>
        </div>
    </x-slot>

    <style>
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in-up {
            animation: fadeInUp 0.4s ease-out forwards;
        }
    </style>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="w-full px-4 sm:px-6 lg:px-8 max-w-full">

            {{-- FLASH: hasil keputusan topup manual (setujui / tolak) --}}
            @if(session('success'))
                <div class="mb-6 flex items-start gap-2 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-bold">
                    <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="mb-6 flex items-start gap-2 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-bold">
                    <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @error('topup')
                <div class="mb-6 flex items-start gap-2 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-bold">
                    <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>{{ $message }}</span>
                </div>
            @enderror
            
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 mb-6 opacity-0 animate-fade-in-up" style="animation-delay: 0.1s;">
                <form method="GET" action="{{ route('topups.index') }}" class="flex flex-col xl:flex-row items-end gap-5">
                    
                    <div class="flex-1 w-full xl:w-1/4">
                        <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-2">Pencarian Spesifik</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                            </div>
                            <input type="text" name="search" value="{{ $search }}" placeholder="Cari Siswa / Order ID..." class="block w-full rounded-2xl border-gray-200 pl-11 py-3 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 text-sm font-bold text-gray-700 transition-all shadow-sm">
                        </div>
                    </div>

                    <div class="flex-1 w-full xl:w-1/4">
                        <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-2">Dari Tanggal</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            </div>
                            <input type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}" class="block w-full rounded-2xl border-gray-200 pl-11 py-3 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 text-sm font-bold text-gray-700 transition-all shadow-sm">
                        </div>
                    </div>

                    <div class="flex-1 w-full xl:w-1/4">
                        <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-2">Sampai Tanggal</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            </div>
                            <input type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}" class="block w-full rounded-2xl border-gray-200 pl-11 py-3 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 text-sm font-bold text-gray-700 transition-all shadow-sm">
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 w-full xl:w-auto">
                        <button type="submit" class="w-full sm:w-auto bg-[#1A9BD5] text-white px-6 py-3 rounded-2xl font-black text-sm hover:bg-blue-600 transition-all duration-300 shadow-md hover:shadow-lg flex items-center justify-center gap-2">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" /></svg>
                            CARI
                        </button>
                        
                        <a href="{{ route('topups.export', ['start_date' => request('start_date'), 'end_date' => request('end_date'), 'search' => request('search')]) }}" class="w-full sm:w-auto bg-emerald-50 text-emerald-600 border border-emerald-200 px-6 py-3 rounded-2xl font-black text-sm hover:bg-emerald-500 hover:text-white transition-all duration-300 shadow-sm flex items-center justify-center gap-2">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            EXCEL
                        </a>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div class="bg-gradient-to-br from-[#1A9BD5] to-blue-800 rounded-3xl shadow-xl p-8 flex items-center justify-between text-white relative overflow-hidden group opacity-0 animate-fade-in-up" style="animation-delay: 0.2s;">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-white opacity-10 rounded-full blur-2xl transform translate-x-10 -translate-y-10 group-hover:scale-110 transition-transform duration-700"></div>
                    <div class="relative z-10">
                        <p class="text-blue-100 text-[11px] font-black uppercase tracking-widest mb-1">Total Dana Berhasil Masuk</p>
                        <h3 class="text-4xl font-black tracking-tighter">Rp {{ number_format($totalDanaMasuk, 0, ',', '.') }}</h3>
                        <p class="text-xs text-blue-200 font-medium mt-1">Pada rentang filter terpilih</p>
                    </div>
                    <div class="p-4 bg-white/20 rounded-2xl backdrop-blur-sm relative z-10 transform group-hover:scale-110 transition-transform duration-300">
                        <svg class="h-10 w-10 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </div>
                </div>

                {{-- DUA kartu terpisah: antrean admin vs tagihan ortu yang belum dibayar.
                     Mencampurnya dulu membuat admin merasa ada pekerjaan yang tidak ada. --}}
                <div class="bg-white border border-orange-100 rounded-3xl shadow-sm p-8 flex items-center justify-between opacity-0 animate-fade-in-up hover:shadow-lg transition-all duration-300 group" style="animation-delay: 0.25s;">
                    <div>
                        <p class="text-orange-400 text-[11px] font-black uppercase tracking-widest mb-1">Perlu Keputusan Admin</p>
                        <h3 class="text-4xl font-black text-gray-800 tracking-tighter">{{ $pendingManual }} Transaksi</h3>
                        <p class="text-xs text-gray-400 font-medium mt-1">Top-up transfer manual menunggu disetujui</p>
                    </div>
                    <div class="p-4 bg-orange-50 rounded-2xl text-orange-500 transform group-hover:rotate-12 transition-transform duration-300">
                        <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </div>
                </div>

                <div class="bg-white border border-sky-100 rounded-3xl shadow-sm p-8 flex items-center justify-between opacity-0 animate-fade-in-up hover:shadow-lg transition-all duration-300 group" style="animation-delay: 0.3s;">
                    <div>
                        <p class="text-sky-400 text-[11px] font-black uppercase tracking-widest mb-1">Belum Dibayar (Gateway)</p>
                        <h3 class="text-4xl font-black text-gray-800 tracking-tighter">{{ $pendingGateway }} Transaksi</h3>
                        <p class="text-xs text-gray-400 font-medium mt-1">Saldo masuk otomatis — tutup sendiri bila lewat masa berlaku</p>
                    </div>
                    <div class="p-4 bg-sky-50 rounded-2xl text-sky-500 transform group-hover:rotate-12 transition-transform duration-300">
                        <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                    </div>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-3xl border border-gray-100 opacity-0 animate-fade-in-up overflow-hidden" style="animation-delay: 0.4s;">
                <div class="px-8 py-6 border-b border-gray-100 bg-[#1A9BD5]/5 flex justify-between items-center">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-[#1A9BD5] rounded-xl text-white">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        </div>
                        <h3 class="text-lg font-black text-gray-900 tracking-tight">Riwayat Mutasi Gateway</h3>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-white">
                            <tr>
                                <th class="px-8 py-5 text-left text-xs font-black text-gray-400 uppercase tracking-widest">Order ID & Waktu</th>
                                <th class="px-8 py-5 text-left text-xs font-black text-gray-400 uppercase tracking-widest">Siswa Penerima</th>
                                <th class="px-8 py-5 text-right text-xs font-black text-gray-400 uppercase tracking-widest">Nominal Masuk</th>
                                <th class="px-8 py-5 text-center text-xs font-black text-gray-400 uppercase tracking-widest">Status Tagihan</th>
                                <th class="px-8 py-5 text-center text-xs font-black text-gray-400 uppercase tracking-widest">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-50">
                            @forelse ($topups as $topup)
                                <tr class="hover:bg-blue-50/50 transition duration-200 group">
                                    <td class="px-8 py-5 whitespace-nowrap">
                                        <div class="text-sm font-bold text-[#1A9BD5] mb-0.5">{{ $topup->order_id ?? '-' }}</div>
                                        <div class="text-[11px] font-bold text-gray-400 uppercase tracking-wider flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                            {{ $topup->created_at->format('d M Y, H:i') }}
                                        </div>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap">
                                        <div class="flex items-center gap-4">
                                            <div class="flex-shrink-0 h-10 w-10 bg-gradient-to-br from-blue-100 to-blue-50 border border-blue-100 rounded-xl flex items-center justify-center text-[#1A9BD5] font-black text-lg">
                                                {{ substr($topup->student->name ?? '?', 0, 1) }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="text-sm font-bold text-gray-900">{{ $topup->student->name ?? 'Data Dihapus' }}</div>
                                                @if($topup->student)
                                                    @php
                                                        $studentPhone = preg_replace('/[^0-9]/', '', (string) $topup->student->phone);
                                                        if (str_starts_with($studentPhone, '0')) {
                                                            $studentPhone = '62' . substr($studentPhone, 1);
                                                        } elseif (str_starts_with($studentPhone, '8')) {
                                                            $studentPhone = '62' . $studentPhone;
                                                        }
                                                    @endphp
                                                    <div class="mt-1 space-y-0.5">
                                                        {{-- NIS --}}
                                                        <div class="flex items-center gap-1.5 text-[11px] leading-tight">
                                                            <svg class="w-3 h-3 flex-shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5zm6-10.125a1.875 1.875 0 11-3.75 0 1.875 1.875 0 013.75 0zm1.294 6.336a6.721 6.721 0 01-3.17.789 6.721 6.721 0 01-3.168-.789 3.376 3.376 0 016.338 0z" />
                                                            </svg>
                                                            <span class="font-semibold text-gray-500">NIS:</span>
                                                            <span class="font-bold text-gray-800 tracking-wide">{{ $topup->student->nis ?: '—' }}</span>
                                                        </div>
                                                        {{-- No Telepon (klik untuk WhatsApp) --}}
                                                        <div class="flex items-center gap-1.5 text-[11px] leading-tight">
                                                            @if($studentPhone)
                                                                <a href="https://wa.me/{{ $studentPhone }}" target="_blank" rel="noopener noreferrer"
                                                                   title="Chat WhatsApp {{ $topup->student->phone }}"
                                                                   class="group/wa inline-flex items-center gap-1.5 hover:underline decoration-[#1A9BD5]/40 underline-offset-2">
                                                                    <svg class="w-3 h-3 flex-shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />
                                                                    </svg>
                                                                    <span class="font-semibold text-gray-500">No Telepon:</span>
                                                                    <span class="font-bold text-[#1A9BD5] group-hover/wa:text-[#1580b3] group-hover/wa:underline">{{ $topup->student->phone }}</span>
                                                                </a>
                                                            @else
                                                                <svg class="w-3 h-3 flex-shrink-0 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />
                                                                </svg>
                                                                <span class="font-semibold text-gray-400">No Telepon:</span>
                                                                <span class="font-bold text-gray-400">—</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-right">
                                        <div class="text-sm font-black text-gray-900 tracking-wide">Rp {{ number_format($topup->amount, 0, ',', '.') }}</div>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-center">
                                        @if($topup->status == 'success')
                                            <span class="px-4 py-1.5 inline-flex items-center gap-1.5 text-[11px] font-black tracking-widest uppercase rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 shadow-sm">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                                Berhasil
                                            </span>
                                        @elseif($topup->awaitingAdmin())
                                            {{-- Bedakan tegas: ini yang butuh keputusan admin. --}}
                                            <span class="px-4 py-1.5 inline-flex items-center gap-1.5 text-[11px] font-black tracking-widest uppercase rounded-lg bg-orange-50 text-orange-600 border border-orange-100 shadow-sm">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                Menunggu Admin
                                            </span>
                                        @elseif($topup->awaitingPayment())
                                            {{-- Gateway: saldo masuk otomatis, TIDAK butuh aksi admin. --}}
                                            <span class="px-4 py-1.5 inline-flex items-center gap-1.5 text-[11px] font-black tracking-widest uppercase rounded-lg bg-sky-50 text-sky-600 border border-sky-100 shadow-sm">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                                                Menunggu Bayar
                                            </span>
                                            <div class="mt-1 text-[10px] font-bold text-sky-500 leading-tight">
                                                Saldo masuk otomatis setelah dibayar
                                                @if($topup->expiresAt())
                                                    <span class="block text-gray-400">Berlaku s/d {{ $topup->expiresAt()->format('d/m H:i') }}</span>
                                                @endif
                                            </div>
                                        @elseif($topup->status === 'expired')
                                            <span class="px-4 py-1.5 inline-flex items-center gap-1.5 text-[11px] font-black tracking-widest uppercase rounded-lg bg-gray-100 text-gray-500 border border-gray-200 shadow-sm">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                Kedaluwarsa
                                            </span>
                                        @else
                                            <span class="px-4 py-1.5 inline-flex items-center gap-1.5 text-[11px] font-black tracking-widest uppercase rounded-lg bg-rose-50 text-rose-600 border border-rose-100 shadow-sm">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                                Gagal
                                            </span>
                                        @endif
                                        @php
                                            $methodLabel = match($topup->payment_method) {
                                                'pending_manual' => 'Transfer Manual',
                                                'espay' => 'Espay',
                                                'ipaymu' => 'iPaymu',
                                                default => ucfirst((string) $topup->payment_method),
                                            };
                                        @endphp
                                        <div class="mt-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">{{ $methodLabel }}</div>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-center">
                                        @if($topup->awaitingAdmin())
                                            {{-- CSRF: form POST, hanya admin (middleware IsAdmin).
                                                 HANYA topup manual yang punya tombol ini. Topup
                                                 gateway tidak boleh diputuskan manual: saldonya
                                                 masuk lewat callback yang terverifikasi. --}}
                                            <div class="inline-flex items-center gap-2">
                                                <form id="form-approve-{{ $topup->id }}" method="POST" action="{{ route('topups.approve', $topup) }}">
                                                    @csrf
                                                    <button type="button"
                                                            onclick="confirmApprove('{{ $topup->id }}', '{{ $topup->order_id }}', '{{ number_format((float) $topup->amount, 0, ',', '.') }}', '{{ addslashes($topup->student->name ?? 'Siswa') }}')"
                                                            class="px-3.5 py-1.5 rounded-xl bg-[#1A9BD5] hover:bg-[#1585b8] text-white text-[11px] font-black uppercase tracking-wider shadow-sm hover:shadow active:scale-95 transition flex items-center gap-1.5">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                                        Setujui
                                                    </button>
                                                </form>
                                                <form id="form-reject-{{ $topup->id }}" method="POST" action="{{ route('topups.reject', $topup) }}">
                                                    @csrf
                                                    <button type="button"
                                                            onclick="confirmReject('{{ $topup->id }}', '{{ $topup->order_id }}')"
                                                            class="px-3.5 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-[11px] font-black uppercase tracking-wider shadow-sm active:scale-95 transition flex items-center gap-1.5">
                                                        <svg class="w-3.5 h-3.5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                                        Tolak
                                                    </button>
                                                </form>
                                            </div>
                                        @elseif($topup->awaitingPayment())
                                            <span class="text-[11px] font-bold text-gray-300">Otomatis</span>
                                        @else
                                            <span class="text-[11px] font-bold text-gray-300">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-8 py-20 text-center">
                                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-50 mb-4">
                                            <svg class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" /></svg>
                                        </div>
                                        <p class="text-gray-400 font-bold">Belum ada riwayat Top-Up yang sesuai kriteria.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if($topups->hasPages())
                    <div class="px-8 py-5 border-t border-gray-100 bg-gray-50/50 flex justify-center sm:justify-end">
                        {{ $topups->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function confirmApprove(id, orderId, amount, studentName) {
            Swal.fire({
                title: 'Setujui Topup Saldo?',
                html: `Setujui pengajuan <b>${orderId}</b> sebesar <b>Rp ${amount}</b> untuk <b>${studentName}</b>?<br><span class="text-xs text-gray-500 mt-2 block">Saldo dompet siswa akan langsung bertambah.</span>`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#1A9BD5',
                cancelButtonColor: '#9ca3af',
                confirmButtonText: 'Ya, Setujui',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-3xl shadow-xl border border-gray-100 p-6',
                    confirmButton: 'rounded-xl px-5 py-2.5 font-bold text-sm text-white shadow-md',
                    cancelButton: 'rounded-xl px-5 py-2.5 font-bold text-sm text-gray-700'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Memproses...',
                        text: 'Sedang menambahkan saldo siswa',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    document.getElementById('form-approve-' + id).submit();
                }
            });
        }

        function confirmReject(id, orderId) {
            Swal.fire({
                title: 'Tolak Pengajuan Topup?',
                html: `Tolak pengajuan topup <b>${orderId}</b>?<br><span class="text-xs text-rose-500 mt-2 block">Status akan ditandai gagal dan saldo siswa tidak bertambah.</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#1A9BD5',
                cancelButtonColor: '#9ca3af',
                confirmButtonText: 'Ya, Tolak',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-3xl shadow-xl border border-gray-100 p-6',
                    confirmButton: 'rounded-xl px-5 py-2.5 font-bold text-sm text-white shadow-md',
                    cancelButton: 'rounded-xl px-5 py-2.5 font-bold text-sm text-gray-700'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Memproses...',
                        text: 'Sedang menolak pengajuan',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    document.getElementById('form-reject-' + id).submit();
                }
            });
        }

        @if(session('success'))
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: "{{ session('success') }}",
                timer: 3500,
                showConfirmButton: false,
                toast: true,
                position: 'top-end',
                customClass: {
                    popup: 'rounded-2xl shadow-lg border border-gray-100'
                }
            });
        @endif

        @if(session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: "{{ session('error') }}",
                confirmButtonColor: '#1A9BD5',
                customClass: {
                    popup: 'rounded-3xl shadow-xl border border-gray-100'
                }
            });
        @endif
    </script>
</x-app-layout>