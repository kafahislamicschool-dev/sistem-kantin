<x-parent title="Ajukan Topup" header="Ajukan Topup">
    <a href="{{ route('parent.dashboard', ['child_id' => $student->id]) }}" class="tap inline-flex items-center gap-1.5 text-sm font-bold text-gray-500 mb-4">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
        Kembali
    </a>

    <form method="POST" action="{{ route('parent.topup.submit', $student) }}" class="space-y-4"
          x-data="{
              amount: '',
              method: '{{ $allowedMethods[0] ?? '' }}',
              bank: '{{ array_key_first($allowedBanks ?? []) ?? '' }}',
          }">
        @csrf

        {{-- Info anak & saldo saat ini --}}
        <div class="rounded-3xl p-5 bg-gradient-to-br from-emerald-500 to-emerald-700 text-white shadow-lg">
            <p class="text-xs font-bold uppercase tracking-widest text-white/70">Isi Saldo Untuk</p>
            <p class="mt-1 font-black text-xl">{{ $student->name }}</p>
            <p class="text-xs text-white/70 font-medium">NIS {{ $student->nis }}</p>
            <p class="mt-3 pt-3 border-t border-white/20 text-sm font-semibold">
                Saldo saat ini: Rp {{ number_format((float) $student->wallet_balance, 0, ',', '.') }}
            </p>
        </div>

        {{-- Nominal --}}
        <div>
            <label for="amount" class="block text-sm font-bold text-gray-700 mb-1">Nominal Topup (Rp)</label>
            <input id="amount" name="amount" type="number" inputmode="numeric" required min="{{ $min }}" max="{{ $max }}" step="1000"
                   x-model="amount"
                   class="w-full tap px-4 py-3 rounded-2xl border-2 @error('amount') border-rose-400 @else border-gray-200 @enderror focus:border-[#1A9BD5] focus:ring-0 text-lg font-black tabular-nums"
                   placeholder="50000">
            @error('amount') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
            <p class="mt-1 text-xs text-gray-400">Minimal Rp {{ number_format($min, 0, ',', '.') }} &middot; Maksimal Rp {{ number_format($max, 0, ',', '.') }}</p>

            {{-- Pilihan cepat --}}
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach([10000, 20000, 50000, 100000, 200000] as $quick)
                    @if($quick >= $min && $quick <= $max)
                        <button type="button" @click="amount = '{{ $quick }}'"
                                class="tap px-4 py-2 rounded-full bg-white border-2 border-gray-200 text-sm font-bold text-gray-600 active:scale-[0.97] transition">
                            Rp {{ number_format($quick, 0, ',', '.') }}
                        </button>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- Metode pembayaran --}}
        <div>
            <span class="block text-sm font-bold text-gray-700 mb-2">Metode Pembayaran</span>

            @if(empty($allowedMethods))
                {{-- Tidak ada satu pun metode aktif. Jangan tampilkan pilihan palsu:
                     beri tahu apa adanya. --}}
                <div class="flex items-start gap-2 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold leading-relaxed">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    <span>Belum ada metode pembayaran yang diaktifkan admin. Silakan hubungi admin sekolah untuk mengaktifkan metode topup.</span>
                </div>
            @else
            {{-- Daftar metode berasal dari controller (`$allowedMethods`), BUKAN ditulis
                 di sini. Metode yang dimatikan admin tidak pernah sampai ke markup,
                 jadi ortu tidak bisa memilih (atau melihat) metode yang mati. --}}
            @foreach($allowedMethods as $methodKey)
                @if($methodKey === \App\Support\PaymentMethod::MANUAL)
                    <label class="tap flex items-center gap-3 p-4 rounded-2xl border-2 cursor-pointer transition"
                           :class="method === '{{ $methodKey }}' ? 'border-[#1A9BD5] bg-sky-50' : 'border-gray-200 bg-white'">
                        <input type="radio" name="method" value="{{ $methodKey }}" x-model="method" class="text-[#1A9BD5] focus:ring-0">
                        <span class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="block font-bold text-gray-900 text-sm">Topup Manual (Transfer / Kasir)</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Maks. {{ $maxManualPerDay }}x / 24 Jam</span>
                            </div>
                            <span class="block text-xs text-gray-400 font-medium">Ajukan permintaan transfer, kirim bukti ke WA admin (maks {{ $maxManualPerDay }}x per hari).</span>
                        </span>
                    </label>
                @else
                    {{-- Gateway online (saat ini Doku). Hanya muncul bila admin
                         mengaktifkannya DAN kredensialnya terisi. --}}
                    <label class="tap mt-2 flex items-center gap-3 p-4 rounded-2xl border-2 cursor-pointer transition"
                           :class="method === '{{ $methodKey }}' ? 'border-[#1A9BD5] bg-sky-50' : 'border-gray-200 bg-white'">
                        <input type="radio" name="method" value="{{ $methodKey }}" x-model="method" class="text-[#1A9BD5] focus:ring-0">
                        <span class="min-w-0">
                            <span class="block font-bold text-gray-900 text-sm">Pembayaran Online ({{ \App\Support\PaymentMethod::label($methodKey) }})</span>
                            <span class="block text-xs text-gray-400 font-medium">
                                Pilih bank di bawah. Nomor Virtual Account muncul setelah tagihan dibuat. Saldo otomatis.
                            </span>
                        </span>
                    </label>

                    {{-- PEMILIH BANK. Hanya tampil bila bank memang siap pakai
                         (`$allowedBanks` dari config, bukan ditulis di sini).
                         Radionya muncul/tersembunyi mengikuti metode yang
                         dipilih supaya ortu tidak memilih bank lalu beralih
                         ke topup manual dan bingung kenapa banknya diabaikan. --}}
                    @if(! empty($allowedBanks))
                        <div class="mt-2 rounded-2xl border-2 border-gray-200 bg-white p-4"
                             x-show="method === '{{ $methodKey }}'" x-cloak>
                            <p class="text-xs font-bold uppercase tracking-widest text-gray-400">Pilih Bank</p>
                            <div class="mt-2 grid grid-cols-2 gap-2">
                                @foreach($allowedBanks as $bankCode => $bankLabel)
                                    <label class="tap flex items-center justify-center gap-2 py-3 rounded-xl border-2 cursor-pointer transition"
                                           :class="bank === '{{ $bankCode }}' ? 'border-[#1A9BD5] bg-sky-50' : 'border-gray-200 bg-white'">
                                        <input type="radio" name="bank" value="{{ $bankCode }}"
                                               x-model="bank" class="text-[#1A9BD5] focus:ring-0">
                                        <span class="font-bold text-sm text-gray-900">{{ $bankLabel }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="mt-2 text-[11px] text-gray-400 font-medium">
                                Pilih bank yang akan Anda pakai untuk transfer. Nomor VA berlaku di bank tersebut saja.
                            </p>
                        </div>
                    @endif
                @endif
            @endforeach

            {{-- Bila Doku AKTIF menurut admin tapi belum siap secara teknis
                 (kredensial kosong), jelaskan alasannya. Bila Doku memang
                 dimatikan admin, tidak perlu pesan apa pun — itu keputusan admin. --}}
            @if(\App\Support\PaymentMethod::isEnabled(\App\Support\PaymentMethod::DOKU)
                && ! in_array(\App\Support\PaymentMethod::DOKU, $allowedMethods, true))
                <div class="mt-2 flex items-start gap-2 p-3 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>Pembayaran online sedang tidak tersedia. Silakan gunakan metode lain.</span>
                </div>
            @endif
            @endif
        </div>

        {{-- Ringkasan + tombol --}}
        <div class="bg-white rounded-2xl shadow-sm p-4 flex items-center justify-between">
            <span class="text-sm font-bold text-gray-500">Total diajukan</span>
            <span class="font-black text-lg tabular-nums text-gray-900" x-text="'Rp ' + (amount ? Number(amount).toLocaleString('id-ID') : '0')"></span>
        </div>

        <button type="submit" @disabled(empty($allowedMethods))
                class="tap w-full py-3.5 rounded-2xl bg-[#1A9BD5] hover:bg-[#1585b8] text-white font-black text-base shadow-lg active:scale-[0.98] transition disabled:opacity-50 disabled:cursor-not-allowed">
            Kirim Permintaan Topup
        </button>

        {{-- Copy WAJIB kondisional: untuk gateway saldo memang TIDAK butuh
             persetujuan admin. Menampilkannya untuk gateway menyesatkan ortu. --}}
        <p class="text-center text-xs text-gray-400 font-medium"
           x-show="method === 'pending_manual'">
            Saldo tidak bertambah otomatis. Permintaan menunggu persetujuan admin/kasir.
        </p>
        <p class="text-center text-xs text-gray-400 font-medium"
           x-show="method !== 'pending_manual'" x-cloak>
            Nomor Virtual Account muncul di halaman berikutnya. Saldo masuk otomatis setelah pembayaran berhasil.
        </p>
    </form>

    @if(session('error'))
        <p class="mt-4 rounded-xl bg-rose-50 border border-rose-200 px-3 py-2.5 text-xs font-semibold text-rose-700">
            {{ session('error') }}
        </p>
    @endif

    @if(session('success'))
        <a href="{{ route('parent.topup.history') }}" class="tap mt-4 block text-center text-sm font-bold text-[#1A9BD5]">
            Lihat riwayat pengajuan topup &rarr;
        </a>
    @endif
</x-parent>
