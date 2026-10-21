<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-primary/10 rounded-lg text-primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                </svg>
            </div>
            <div>
                <h2 class="font-bold text-xl text-gray-800 leading-tight">Import Data Siswa</h2>
                <p class="text-xs text-gray-500">Unggah data massal dari file CSV atau XLSX</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('error'))
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-medium">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-medium space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            {{-- Panduan --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-800 mb-3">Panduan Import</h3>
                <ol class="list-decimal list-inside text-sm text-gray-600 space-y-1.5">
                    <li>Unduh <a href="{{ route('students.import.template') }}" class="text-primary font-semibold underline">template CSV</a> — kolomnya sudah lengkap dan pasti terbaca sistem.</li>
                    <li>Kolom <b>wajib</b>: <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">nis</code>, <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">nama</code>, <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">kelas</code>.</li>
                    <li>Kolom <b>opsional</b>: <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">tanggal lahir</code>, <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">no hp</code>, <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">nfc</code>, <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">saldo awal</code>, <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">email</code>.</li>
                    <li>Kolom <b>no hp</b> adalah nomor <b>orang tua</b>. Tanpa kolom ini siswa tetap bisa diimport, tetapi orang tuanya <b>belum bisa masuk Portal Orang Tua</b>.</li>
                    <li>Kolom <b>kelas</b> harus sama persis dengan nama kelas yang sudah dibuat di menu <b>Kelas</b>.</li>
                    <li>Kolom <b>nfc</b> berisi kode kartu (hex 8-20 karakter, mis. <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">E28069150000401B</code>) dan tidak boleh dipakai siswa lain.</li>
                    <li>Kolom <b>saldo awal</b> menerima angka 0 - 10.000.000. Setiap saldo tercatat di riwayat saldo &amp; log aktivitas.</li>
                    <li>Format tanggal yang diterima: <b>YYYY-MM-DD</b>, <b>DD/MM/YYYY</b>, <b>DD-MM-YYYY</b>, atau sel bertipe tanggal Excel.</li>
                    <li>Maksimal 5.000 baris &amp; ukuran file 5 MB.</li>
                    <li>Sistem menampilkan <b>preview</b> per baris sebelum data disimpan permanen. Kolom yang tidak dikenali akan dilaporkan.</li>
                </ol>
            </div>

            {{-- Form Upload --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-800 mb-4">Unggah File</h3>
                <form action="{{ route('students.import.preview') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    <div class="border-2 border-dashed border-gray-300 rounded-2xl p-8 bg-gray-50 hover:border-primary transition-colors text-center">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-10 h-10 mx-auto text-gray-400 mb-3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0l3 3m-3-3l-3 3M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33 3 3 0 013.758 3.848A3.752 3.752 0 0118 19.5H6.75z" />
                        </svg>
                        <input type="file" name="file" accept=".csv,.txt,.xlsx,.xls,.ods"
                               class="block w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-5 file:rounded-xl file:border-0 file:text-sm file:font-bold file:bg-primary file:text-white hover:file:bg-sky-600 cursor-pointer"
                               required>
                        <p class="text-xs text-gray-400 mt-3">Format didukung: .csv, .txt, .xlsx, .xls, .ods</p>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('students.index') }}" class="px-5 py-2.5 rounded-xl border border-gray-300 text-gray-600 text-sm font-bold hover:bg-gray-50 transition">
                            Batal
                        </a>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-primary text-white text-sm font-bold hover:bg-sky-600 shadow-md transition">
                            Proses &amp; Preview
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
