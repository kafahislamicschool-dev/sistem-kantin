<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-primary/10 rounded-lg text-primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21c-2.331 0-4.512-.645-6.374-1.766z" />
                </svg>
            </div>
            <h2 class="font-bold text-xl text-gray-800 leading-tight">
                Registrasi Siswa Baru
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-2xl border border-gray-100">
                <div class="p-8 bg-white">
                    
                    <div class="mb-8 border-b border-gray-100 pb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Identitas Siswa</h3>
                        <p class="text-sm text-gray-500">Lengkapi data siswa untuk keperluan kartu kantin.</p>
                    </div>

                    <form id="create-form" action="{{ route('students.store') }}" method="POST">
                        @csrf
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            
                            <div class="space-y-6">
                                <div>
                                    <label class="block font-medium text-sm text-gray-700 mb-1">Nama Lengkap</label>
                                    <input type="text" name="name" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 transition shadow-sm" placeholder="Contoh: Budi Santoso" required autofocus>
                                </div>
                                
                                <div>
                                    <label class="block font-medium text-sm text-gray-700 mb-1">Nomor Induk Siswa (NIS)</label>
                                    <input type="text" name="nis" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 transition shadow-sm" placeholder="Contoh: 102030">
                                </div>

                                <div>
                                    <label class="block font-medium text-sm text-gray-700 mb-1">
                                        Tanggal Lahir <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="date" name="date_of_birth" id="dob_create" value="{{ old('date_of_birth') }}"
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
                                    <input type="tel" name="phone" value="{{ old('phone') }}" inputmode="tel" required
                                           placeholder="081234567890"
                                           class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 transition shadow-sm">
                                    <p class="text-xs text-gray-400 mt-1">Wajib diisi. Dipakai orang tua untuk verifikasi Portal Orang Tua (4 digit terakhir).</p>
                                    @error('phone')
                                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block font-medium text-sm text-gray-700 mb-1">Kelas</label>
                                        <select name="class_id" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 transition shadow-sm bg-gray-50">
                                            @foreach($classes as $class)
                                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-sm text-gray-700 mb-1">Saldo Awal</label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <span class="text-gray-500 sm:text-sm">Rp</span>
                                            </div>
                                            <input type="number" name="wallet_balance" value="0" class="pl-10 w-full rounded-lg border-gray-300 focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 transition shadow-sm">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-6">
                                {{-- Akun orang tua TIDAK diisi di sini. Portal Orang Tua
                                     membuatnya otomatis saat ortu masuk dengan NIS +
                                     tanggal lahir + 4 digit terakhir No. HP. Form ini
                                     khusus DATA SISWA. --}}

                                <div class="bg-blue-50 p-5 rounded-xl border border-blue-100">
                                    <label class="block font-bold text-sm text-blue-800 mb-2 flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                          <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" />
                                          <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75v-.75zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z" />
                                        </svg>
                                        Pairing Kartu NFC
                                    </label>
                                    <input type="text" name="nfc_card_id" value="{{ old('nfc_card_id') }}" class="w-full rounded-lg border-blue-300 focus:border-blue-500 focus:ring focus:ring-blue-200 transition shadow-sm placeholder-blue-300" placeholder="Klik disini, lalu tempel kartu..." autocomplete="off">
                                    <p class="text-xs text-blue-600 mt-2">
                                        💡 Pastikan kursor berkedip di kolom ini sebelum scan kartu.
                                    </p>
                                    <p class="text-xs text-gray-400 mt-1">Satu kartu hanya untuk satu siswa. Boleh dikosongkan.</p>
                                    @error('nfc_card_id')
                                        <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end mt-8 pt-6 border-t border-gray-100 gap-4">
                            <a href="{{ route('students.index') }}" class="px-6 py-2.5 rounded-lg border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 transition">
                                Batal
                            </a>
                            <button type="button" onclick="confirmSubmit()" class="px-6 py-2.5 rounded-lg bg-primary text-white font-bold hover:bg-sky-600 shadow-md hover:shadow-lg transition transform active:scale-95">
                                Simpan Siswa
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

    <script>
        function confirmSubmit() {
            Swal.fire({
                title: 'Konfirmasi Data',
                text: "Apakah data siswa sudah benar?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#1A9BD5',
                cancelButtonColor: '#9CA3AF',
                confirmButtonText: 'Ya, Simpan',
                cancelButtonText: 'Cek Lagi'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Panggil ID form spesifik biar gak logout!
                    document.getElementById('create-form').submit();
                }
            })
        }
    </script>
</x-app-layout>