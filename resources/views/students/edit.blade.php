<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-primary/10 rounded-lg text-primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                </svg>
            </div>
            <h2 class="font-bold text-xl text-gray-800 leading-tight">
                Edit Data Siswa
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-8">
            
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-2xl border border-gray-100">
                <div class="p-8 bg-white">
                    
                    <div class="flex justify-between items-center mb-8 border-b border-gray-100 pb-4">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Edit Profil</h3>
                            <p class="text-sm text-gray-500">Perbarui data {{ $student->name }}</p>
                        </div>
                        <div class="text-right">
                             <span class="bg-gray-100 text-gray-600 text-xs px-3 py-1 rounded-full font-mono">ID: {{ $student->id }}</span>
                        </div>
                    </div>

                    <form id="edit-form" action="{{ route('students.update', $student->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            
                            <div class="space-y-6">
                                <div>
                                    <label class="block font-medium text-sm text-gray-700 mb-1">Nama Lengkap</label>
                                    <input type="text" name="name" value="{{ old('name', $student->name) }}" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 transition shadow-sm" required>
                                </div>
                                
                                <div>
                                    <label class="block font-medium text-sm text-gray-700 mb-1">Nomor Induk Siswa (NIS)</label>
                                    <input type="text" name="nis" value="{{ old('nis', $student->nis) }}" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 transition shadow-sm">
                                </div>

                                <div>
                                    <label class="block font-medium text-sm text-gray-700 mb-1">
                                        Tanggal Lahir <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="date" name="date_of_birth" id="dob_edit" 
                                           value="{{ old('date_of_birth', optional($student->date_of_birth)->format('Y-m-d')) }}"
                                           max="{{ now()->toDateString() }}" required
                                           class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 transition shadow-sm">
                                    <p class="text-xs text-gray-400 mt-1">Wajib diisi untuk verifikasi Portal Orang Tua.</p>
                                    @error('date_of_birth')
                                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block font-medium text-sm text-gray-700 mb-1">
                                        No. HP / WhatsApp <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="tel" name="phone" value="{{ old('phone', $student->phone) }}" inputmode="tel" required
                                           placeholder="081234567890"
                                           class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 transition shadow-sm">
                                    <p class="text-xs text-gray-400 mt-1">Wajib diisi. Dipakai orang tua untuk verifikasi Portal Orang Tua (4 digit terakhir).</p>
                                    @error('phone')
                                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block font-medium text-sm text-gray-700 mb-1">Kelas</label>
                                    <select name="class_id" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 transition shadow-sm bg-gray-50">
                                        @foreach($classes as $class)
                                            <option value="{{ $class->id }}" {{ old('class_id', $student->class_id) == $class->id ? 'selected' : '' }}>
                                                {{ $class->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="space-y-6">
                                {{-- Tautan orang tua dikelola otomatis oleh Portal Orang Tua
                                     (NIS + tanggal lahir + 4 digit terakhir No. HP).
                                     Form ini khusus DATA SISWA saja. --}}

                                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-5 rounded-xl border border-blue-100 flex flex-col justify-between h-32">
                                     <div class="flex justify-between items-start">
                                        <label class="font-bold text-sm text-blue-800">Sisa Saldo Dompet</label>
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                        </svg>
                                     </div>
                                     <div>
                                         <div class="text-3xl font-extrabold text-blue-600">Rp {{ number_format($student->wallet_balance, 0, ',', '.') }}</div>
                                         <div class="text-[10px] text-blue-500 mt-1">
                                             *Gunakan fitur Top Up untuk menambah saldo.
                                         </div>
                                     </div>
                                </div>

                                <div>
                                    <label class="block font-medium text-sm text-gray-700 mb-1">Kartu NFC</label>
                                    <div class="flex">
                                        <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 text-gray-500">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                                        </span>
                                        <input type="text" name="nfc_card_id" value="{{ old('nfc_card_id', $student->nfc_card_id) }}" class="rounded-none rounded-r-lg block w-full border-gray-300 focus:ring-primary focus:border-primary" placeholder="Scan kartu baru...">
                                    </div>
                                    <p class="text-xs text-gray-400 mt-1">Satu kartu hanya untuk satu siswa. Kosongkan bila kartu dicabut.</p>
                                    @error('nfc_card_id')
                                        <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end mt-8 pt-6 border-t border-gray-100 gap-4">
                            <a href="{{ route('students.index') }}" class="px-6 py-2.5 rounded-lg border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 transition">
                                Kembali
                            </a>
                            <button type="button" onclick="confirmUpdate()" class="px-6 py-2.5 rounded-lg bg-primary text-white font-bold hover:bg-sky-600 shadow-md hover:shadow-lg transition transform active:scale-95">
                                Update Data Siswa
                            </button>
                        </div>
                    </form>

                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-xl sm:rounded-2xl border border-gray-100">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
                    <h3 class="font-bold text-gray-800 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-500" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd" />
                        </svg>
                        Riwayat Mutasi Saldo (10 Transaksi Terakhir)
                    </h3>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-white">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Waktu</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Tipe</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Keterangan</th>
                                <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($walletLogs as $log)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-3 text-sm text-gray-600 whitespace-nowrap">
                                    {{ $log->created_at->format('d M Y, H:i') }}
                                </td>
                                <td class="px-6 py-3 whitespace-nowrap">
                                    @if($log->type == 'topup' || $log->type == 'credit')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-100 text-green-700">
                                            Masuk (+)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700">
                                            Keluar (-)
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-3 text-sm text-gray-800 font-medium">
                                    {{ $log->description }}
                                </td>
                                <td class="px-6 py-3 text-right text-sm font-bold {{ $log->type == 'debit' ? 'text-red-500' : 'text-green-600' }} whitespace-nowrap">
                                    {{ $log->type == 'debit' ? '-' : '+' }} Rp {{ number_format($log->amount, 0, ',', '.') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-gray-400 text-sm italic">
                                    Belum ada riwayat transaksi untuk siswa ini.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <script>
        function confirmUpdate() {
            Swal.fire({
                title: 'Simpan Perubahan?',
                text: "Pastikan data yang diubah sudah sesuai.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#1A9BD5',
                cancelButtonColor: '#9CA3AF',
                confirmButtonText: 'Ya, Update',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Panggil ID form spesifik biar gak logout!
                    document.getElementById('edit-form').submit();
                }
            })
        }
    </script>
</x-app-layout>