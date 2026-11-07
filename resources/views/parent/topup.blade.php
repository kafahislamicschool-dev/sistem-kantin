<x-parent title="Ajukan Topup" header="Ajukan Topup">
    <a href="{{ route('parent.dashboard', ['child_id' => $student->id]) }}" class="tap inline-flex items-center gap-1.5 text-sm font-bold text-gray-500 mb-4">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
        Kembali
    </a>

    <form method="POST" action="{{ route('parent.topup.submit', $student) }}" class="space-y-4"
          x-data="{ amount: '', method: 'pending_manual' }">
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

            <label class="tap flex items-center gap-3 p-4 rounded-2xl border-2 cursor-pointer transition"
                   :class="method === 'pending_manual' ? 'border-[#1A9BD5] bg-sky-50' : 'border-gray-200 bg-white'">
                <input type="radio" name="method" value="pending_manual" x-model="method" class="text-[#1A9BD5] focus:ring-0">
                <span class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="block font-bold text-gray-900 text-sm">Topup Manual (Transfer / Kasir)</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Maks. {{ $maxManualPerDay }}x / 24 Jam</span>
                    </div>
                    <span class="block text-xs text-gray-400 font-medium">Ajukan permintaan transfer, kirim bukti ke WA admin (maks {{ $maxManualPerDay }}x per hari).</span>
                </span>
            </label>

            {{-- FLIP: gateway online pertama; aktif bila kredensial terisi (FAIL-CLOSED). --}}
            <label class="tap mt-2 flex items-center gap-3 p-4 rounded-2xl border-2 transition {{ $flipAvailable ? 'cursor-pointer' : 'cursor-not-allowed opacity-60' }}"
                   :class="method === 'flip' ? 'border-[#1A9BD5] bg-sky-50' : 'border-gray-200 bg-white'">
                <input type="radio" name="method" value="flip" x-model="method"
                       @disabled(! $flipAvailable) class="text-[#1A9BD5] focus:ring-0">
                <span class="min-w-0">
                    <span class="block font-bold text-gray-900 text-sm">Pembayaran Online (Flip)</span>
                    <span class="block text-xs text-gray-400 font-medium">
                        @if($flipAvailable)
                            Diarahkan ke halaman bayar Flip (VA, QRIS, e-wallet). Saldo otomatis.
                        @else
                            Pembayaran online belum tersedia.
                        @endif
                    </span>
                </span>
            </label>

            {{-- DOKU: gateway online kedua, alur sama dengan Flip (redirect + callback). --}}
            <label class="tap mt-2 flex items-center gap-3 p-4 rounded-2xl border-2 transition {{ $dokuAvailable ? 'cursor-pointer' : 'cursor-not-allowed opacity-60' }}"
                   :class="method === 'doku' ? 'border-[#1A9BD5] bg-sky-50' : 'border-gray-200 bg-white'">
                <input type="radio" name="method" value="doku" x-model="method"
                       @disabled(! $dokuAvailable) class="text-[#1A9BD5] focus:ring-0">
                <span class="min-w-0">
                    <span class="block font-bold text-gray-900 text-sm">Pembayaran Online (Doku)</span>
                    <span class="block text-xs text-gray-400 font-medium">
                        @if($dokuAvailable)
                            Diarahkan ke halaman bayar Doku (VA, QRIS, e-wallet). Saldo otomatis.
                        @else
                            Pembayaran online belum tersedia.
                        @endif
                    </span>
                </span>
            </label>

            @if(! $flipAvailable && ! $dokuAvailable)
                <div class="mt-2 flex items-start gap-2 p-3 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>Pembayaran online belum tersedia. Silakan gunakan topup manual ke kasir.</span>
                </div>
            @endif
        </div>

        {{-- Ringkasan + tombol --}}
        <div class="bg-white rounded-2xl shadow-sm p-4 flex items-center justify-between">
            <span class="text-sm font-bold text-gray-500">Total diajukan</span>
            <span class="font-black text-lg tabular-nums text-gray-900" x-text="'Rp ' + (amount ? Number(amount).toLocaleString('id-ID') : '0')"></span>
        </div>

        <button type="submit" class="tap w-full py-3.5 rounded-2xl bg-[#1A9BD5] hover:bg-[#1585b8] text-white font-black text-base shadow-lg active:scale-[0.98] transition">
            Kirim Permintaan Topup
        </button>

        {{-- Copy WAJIB kondisional: untuk gateway saldo memang TIDAK butuh
             persetujuan admin. Menampilkannya untuk Flip menyesatkan ortu. --}}
        <p class="text-center text-xs text-gray-400 font-medium"
           x-show="method === 'pending_manual'">
            Saldo tidak bertambah otomatis. Permintaan menunggu persetujuan admin/kasir.
        </p>
        <p class="text-center text-xs text-gray-400 font-medium"
           x-show="method === 'flip'" x-cloak>
            Diarahkan ke halaman bayar Flip. Saldo masuk otomatis setelah pembayaran berhasil.
        </p>
        <p class="text-center text-xs text-gray-400 font-medium"
           x-show="method === 'doku'" x-cloak>
            Diarahkan ke halaman bayar Doku. Saldo masuk otomatis setelah pembayaran berhasil.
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
