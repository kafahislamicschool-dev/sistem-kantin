<x-parent title="Konfirmasi Topup" header="Pengajuan Topup Terkirim">
    <a href="{{ route('parent.dashboard', ['child_id' => $student->id]) }}" class="tap inline-flex items-center gap-1.5 text-sm font-bold text-gray-500 mb-4">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
        Kembali ke Dashboard
    </a>

    {{-- Status sukses pengajuan --}}
    <div class="rounded-3xl p-5 bg-gradient-to-br from-emerald-500 to-emerald-700 text-white shadow-lg text-center">
        <div class="w-14 h-14 mx-auto rounded-full bg-white/20 flex items-center justify-center">
            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
        </div>
        <p class="mt-3 font-black text-xl leading-tight">Pengajuan Topup Berhasil Dikirim</p>
        <p class="mt-1 text-sm text-white/80 font-medium">
            Saldo <span class="font-bold text-white">belum bertambah</span>. Saldo akan masuk setelah admin menyetujui bukti transfer Anda.
        </p>
    </div>

    {{-- Rincian pengajuan --}}
    <div class="mt-4 bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 bg-gray-50">
            <p class="text-[11px] font-black uppercase tracking-widest text-gray-400">Rincian Pengajuan</p>
        </div>
        <dl class="divide-y divide-gray-100 text-sm">
            <div class="flex items-center justify-between gap-3 px-5 py-3">
                <dt class="text-gray-500 font-semibold">Order ID</dt>
                <dd class="font-mono font-bold text-gray-800 text-[12px] break-all text-right">{{ $topup->order_id }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 px-5 py-3">
                <dt class="text-gray-500 font-semibold">Nama Siswa</dt>
                <dd class="font-bold text-gray-800 text-right">{{ $student->name }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 px-5 py-3">
                <dt class="text-gray-500 font-semibold">NIS</dt>
                <dd class="font-bold text-gray-800 text-right">{{ $student->nis ?? '-' }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 px-5 py-3">
                <dt class="text-gray-500 font-semibold">Nominal</dt>
                <dd class="font-black text-lg text-emerald-600 text-right">Rp {{ number_format((float) $topup->amount, 0, ',', '.') }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 px-5 py-3">
                <dt class="text-gray-500 font-semibold">Status</dt>
                <dd><span class="px-3 py-1 rounded-full text-[11px] font-black uppercase bg-amber-100 text-amber-700">Menunggu</span></dd>
            </div>
        </dl>
    </div>

    {{-- Rekening tujuan transfer --}}
    <div class="mt-4 bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden"
         x-data="{ copied: false }">
        <div class="px-5 py-3 border-b border-gray-100 bg-gray-50">
            <p class="text-[11px] font-black uppercase tracking-widest text-gray-400">Transfer Ke Rekening Sekolah</p>
        </div>
        <div class="p-5 space-y-2">
            <p class="text-xs font-bold text-gray-500 uppercase tracking-wide">{{ $bank['name'] }}</p>
            <div class="flex items-center justify-between gap-3">
                <p class="font-black text-2xl tracking-wider text-gray-900 select-all" x-ref="norek">{{ $bank['account_number'] }}</p>
                <button type="button"
                        class="tap px-3 rounded-xl bg-gray-100 text-gray-600 text-xs font-black hover:bg-gray-200 active:scale-95 transition"
                        @click="navigator.clipboard && navigator.clipboard.writeText($refs.norek.innerText); copied = true; setTimeout(() => copied = false, 1500)"
                        x-text="copied ? 'Tersalin' : 'Salin'">Salin</button>
            </div>
            <p class="text-sm font-semibold text-gray-600">a.n. <span class="font-bold text-gray-900">{{ $bank['account_name'] }}</span></p>
            <p class="text-[11px] text-gray-400 font-medium">Mohon transfer <span class="font-bold">tepat sejumlah nominal di atas</span> agar admin mudah mencocokkan.</p>
        </div>
    </div>

    {{-- Langkah selanjutnya + tombol WhatsApp --}}
    <div class="mt-4 bg-white rounded-3xl shadow-sm border border-gray-100 p-5">
        <p class="text-[11px] font-black uppercase tracking-widest text-gray-400 mb-2">Langkah Terakhir</p>
        <ol class="text-sm text-gray-600 font-medium space-y-1.5 list-decimal list-inside mb-4">
            <li>Transfer sesuai nominal ke rekening di atas.</li>
            <li>Foto/screenshot bukti transfer.</li>
            <li>Kirim bukti lewat WhatsApp ke admin (tombol di bawah).</li>
        </ol>

        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
           class="tap w-full flex items-center justify-center gap-2.5 bg-[#25D366] hover:bg-[#1ebe5b] text-white font-black text-sm py-4 rounded-2xl shadow-lg shadow-emerald-200 active:scale-[0.98] transition">
            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
            </svg>
            Kirim Bukti Transfer via WhatsApp
        </a>

        <a href="{{ route('parent.topup.history') }}" class="tap mt-3 w-full flex items-center justify-center text-sm font-bold text-gray-500 py-3">
            Lihat Riwayat Topup
        </a>
    </div>

    <p class="mt-4 text-center text-[11px] text-gray-400 font-medium px-4">
        Nomor admin: <span class="font-bold">{{ \App\Support\ManualTopup::adminWhatsapp() }}</span>. Bila lupa mengirim bukti, Anda bisa membukanya lagi dari Riwayat Topup.
    </p>
</x-parent>
