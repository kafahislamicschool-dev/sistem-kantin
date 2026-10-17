<x-app-layout>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in-up {
            animation: fadeInUp 0.5s ease-out forwards;
        }
    </style>

    <x-slot name="header">
        <div class="flex items-center gap-2">
            <svg class="w-6 h-6 text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
            <h2 class="font-bold text-xl text-gray-800 leading-tight">
                Manajemen Data Siswa
            </h2>
        </div>
    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="w-full px-4 sm:px-6 lg:px-8">
            
            <div class="bg-white shadow-sm sm:rounded-3xl border border-gray-100 opacity-0 animate-fade-in-up overflow-hidden" style="animation-delay: 0.1s;">
                
                <div class="px-6 py-5 border-b border-gray-100 bg-white flex flex-col xl:flex-row justify-between items-center gap-4">
                    
                    <form action="{{ route('students.index') }}" method="GET" class="w-full xl:w-1/3">
                        <div class="relative group">
                            <input type="text" name="search" value="{{ request('search') }}" 
                                class="w-full border border-gray-200 rounded-2xl py-2.5 px-4 pl-11 focus:outline-none focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 transition-all shadow-sm" 
                                placeholder="Cari Nama, NIS, atau NFC ID..." autocomplete="off">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400 group-focus-within:text-[#1A9BD5] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                        </div>
                    </form>

                    <div class="flex flex-wrap justify-end gap-2 w-full xl:w-auto">
                        <a href="{{ route('students.template') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-50 border border-emerald-200 rounded-xl text-sm font-bold text-emerald-600 hover:bg-emerald-500 hover:text-white transition-all shadow-sm hover:shadow-md">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                            Template CSV
                        </a>

                        <button onclick="openImportModal()" class="inline-flex items-center gap-2 px-4 py-2.5 bg-amber-50 border border-amber-200 rounded-xl text-sm font-bold text-amber-600 hover:bg-amber-500 hover:text-white transition-all shadow-sm hover:shadow-md">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" /></svg>
                            Import CSV/XLSX
                        </button>

                        <a href="{{ route('students.import.page') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-sky-50 border border-sky-200 rounded-xl text-sm font-bold text-sky-600 hover:bg-sky-500 hover:text-white transition-all shadow-sm hover:shadow-md">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                            Halaman Import (Preview)
                        </a>

                        <a href="/integrations/sync" onclick="return confirm('Mulai sinkronisasi otomatis dari Database PPDB?')" class="inline-flex items-center gap-2 px-4 py-2.5 bg-purple-50 border border-purple-200 rounded-xl text-sm font-bold text-purple-600 hover:bg-purple-600 hover:text-white transition-all shadow-sm hover:shadow-md">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                            Sync PPDB
                        </a>

                        <a href="{{ route('students.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#1A9BD5] border border-transparent rounded-xl text-sm font-bold text-white hover:bg-blue-600 transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                            Tambah Manual
                        </a>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50/50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Profil Siswa</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Ruang Kelas</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">NFC / Identitas</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Saldo & Dompet</th>
                                <th class="px-6 py-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-50">
                            @forelse ($students as $student)
                                <tr class="hover:bg-blue-50/30 transition-colors group">
                                    
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-4">
                                            <div class="flex-shrink-0 h-10 w-10 bg-gradient-to-br from-blue-100 to-blue-50 rounded-xl flex items-center justify-center text-[#1A9BD5] font-black text-lg border border-blue-100">
                                                {{ substr($student->name, 0, 1) }}
                                            </div>
                                            <div>
                                                <div class="text-sm font-bold text-gray-900 mb-0.5">{{ $student->name }}</div>
                                                <div class="text-xs text-gray-400 font-mono tracking-widest">NIS: {{ $student->nis }}</div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-bold rounded-lg bg-gray-100 text-gray-600 border border-gray-200">
                                            {{ $student->schoolClass->name ?? 'Tanpa Kelas' }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($student->nfc_card_id)
                                            <span class="px-3 py-1 inline-flex items-center gap-1.5 text-xs font-bold rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                                                {{ $student->nfc_card_id }}
                                            </span>
                                        @else
                                            <span class="px-3 py-1 inline-flex items-center gap-1.5 text-xs font-bold rounded-lg bg-rose-50 text-rose-500 border border-rose-100">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                                                Belum Pairing
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-black text-gray-800 mb-1">
                                            Rp {{ number_format($student->wallet_balance, 0, ',', '.') }}
                                        </div>
                                        
                                        <button onclick="openTopUpModal('{{ $student->id }}', '{{ addslashes($student->name) }}')" 
                                                class="text-[11px] bg-blue-50 text-[#1A9BD5] hover:bg-[#1A9BD5] hover:text-white py-1 px-2.5 rounded-lg transition-colors flex items-center gap-1 font-bold border border-blue-100 hover:border-[#1A9BD5]">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
                                            Top Up
                                        </button>

                                        <form id="topup-form-{{ $student->id }}" action="{{ route('students.topup', $student->id) }}" method="POST" class="hidden">
                                            @csrf
                                            <input type="hidden" name="amount" id="amount-input-{{ $student->id }}">
                                        </form>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <a href="{{ route('students.edit', $student->id) }}" class="p-2 text-gray-400 hover:text-[#1A9BD5] bg-gray-50 hover:bg-blue-50 border border-transparent hover:border-blue-100 rounded-xl transition-all" title="Edit">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                            </a>

                                            <button onclick="confirmDelete('{{ $student->id }}', '{{ addslashes($student->name) }}')" class="p-2 text-gray-400 hover:text-red-500 bg-gray-50 hover:bg-red-50 border border-transparent hover:border-red-100 rounded-xl transition-all" title="Hapus">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                            </button>

                                            <form id="delete-form-{{ $student->id }}" action="{{ route('students.destroy', $student->id) }}" method="POST" class="hidden">
                                                @csrf @method('DELETE')
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-16 text-center">
                                        <svg class="w-12 h-12 text-gray-200 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                        <p class="text-gray-400 font-medium text-sm">Belum ada data siswa ditemukan.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-center sm:justify-end">
                    {{ $students->links() }}
                </div>

            </div>
        </div>
    </div>

    <script>
        // 1. MODAL IMPORT EXCEL / CSV
        function openImportModal() {
            Swal.fire({
                title: 'Import Data Siswa',
                html: `
                    <div class="text-left mb-5 text-xs text-gray-500 bg-blue-50 p-4 rounded-xl border border-blue-100">
                        <strong class="text-[#1A9BD5]">Petunjuk Penggunaan:</strong><br><br>
                        1. Unduh <b>Template CSV</b> yang disediakan di halaman import.<br>
                        2. Isi kolom: <b>nis, nama, kelas, tanggal lahir</b>.<br>
                        3. Simpan sebagai <b>CSV</b> atau <b>XLSX</b>.<br>
                        4. Upload, periksa <b>preview</b>, lalu konfirmasi import.
                        <br><br>
                        <span class="text-[11px] text-amber-600">Kolom <b>kelas</b> harus sama persis dengan nama kelas yang sudah dibuat di menu Kelas.</span>
                    </div>
                    <form id="importForm" action="{{ route('students.import.preview') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="relative border-2 border-dashed border-gray-300 rounded-2xl p-6 hover:border-[#1A9BD5] transition-colors bg-gray-50">
                            <input type="file" name="file" accept=".csv,.txt,.xlsx,.xls" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-bold file:bg-[#1A9BD5] file:text-white hover:file:bg-blue-600 cursor-pointer" required>
                        </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonText: 'Proses & Preview',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#1A9BD5',
                cancelButtonColor: '#6B7280',
                customClass: { 
                    popup: 'rounded-3xl', 
                    confirmButton: 'rounded-xl px-6 py-2.5 font-bold', 
                    cancelButton: 'rounded-xl px-6 py-2.5 font-bold' 
                },
                preConfirm: () => {
                    document.getElementById('importForm').submit();
                }
            });
        }

        // 2. MODAL TOP UP SALDO
        function openTopUpModal(studentId, studentName) {
            Swal.fire({
                title: 'Top Up Saldo Dompet',
                html: `
                    <p class="text-sm text-gray-500 mb-4">Masukkan nominal top up untuk siswa <b>${studentName}</b></p>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <span class="text-gray-500 font-bold">Rp</span>
                        </div>
                        <input type="number" id="swal-input-amount" class="w-full pl-12 pr-4 py-3 rounded-xl border border-gray-300 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 text-lg font-bold text-gray-900" placeholder="Contoh: 50000" min="1000" step="1000">
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Proses Saldo',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#1A9BD5',
                cancelButtonColor: '#6B7280',
                customClass: { 
                    popup: 'rounded-3xl', 
                    confirmButton: 'rounded-xl px-6 py-2.5 font-bold', 
                    cancelButton: 'rounded-xl px-6 py-2.5 font-bold' 
                },
                preConfirm: () => {
                    const value = document.getElementById('swal-input-amount').value;
                    if (!value) {
                        Swal.showValidationMessage('Nominal top up wajib diisi!');
                        return false;
                    }
                    if (value < 1000) {
                        Swal.showValidationMessage('Minimal Top Up adalah Rp 1.000!');
                        return false;
                    }
                    return value;
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('amount-input-' + studentId).value = result.value;
                    document.getElementById('topup-form-' + studentId).submit();
                }
            })
        }

        // 3. MODAL HAPUS SISWA
        function confirmDelete(studentId, studentName) {
            Swal.fire({
                title: 'Hapus Data Siswa?',
                text: `Data "${studentName}" dan semua riwayatnya akan dihapus permanen. Aksi ini tidak dapat dibatalkan!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6B7280',
                confirmButtonText: 'Ya, Hapus Permanen',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: { 
                    popup: 'rounded-3xl', 
                    confirmButton: 'rounded-xl px-6 py-2.5 font-bold', 
                    cancelButton: 'rounded-xl px-6 py-2.5 font-bold' 
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-' + studentId).submit();
                }
            })
        }

        // 4. TOAST NOTIFIKASI SUKSES / ERROR DARI CONTROLLER
        @if (session('success'))
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: '{!! session('success') !!}',
                timer: 3000,
                showConfirmButton: false,
                toast: true,
                position: 'top-end',
                customClass: { popup: 'rounded-2xl shadow-lg border border-gray-100' }
            });
        @endif

        @if (session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Aksi Gagal!',
                text: '{!! session('error') !!}',
                confirmButtonColor: '#d33',
                confirmButtonText: 'Saya Mengerti',
                customClass: { popup: 'rounded-3xl', confirmButton: 'rounded-xl px-6 py-2.5 font-bold' }
            });
        @endif
    </script>
</x-app-layout>