<x-app-layout>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in-up {
            animation: fadeInUp 0.4s ease-out forwards;
        }
    </style>

    <x-slot name="header">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-[#1A9BD5] rounded-xl text-white shadow-md">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
            </div>
            <div>
                <h2 class="font-black text-xl text-gray-800 tracking-tight">Manajemen Pengguna</h2>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-0.5">Akses Login (Admin & Kasir)</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="w-full px-4 sm:px-6 lg:px-8 max-w-full">
            
            <div class="bg-gradient-to-br from-[#1A9BD5] to-blue-800 rounded-3xl shadow-xl p-8 flex items-center justify-between text-white relative overflow-hidden group opacity-0 animate-fade-in-up mb-8" style="animation-delay: 0.1s;">
                <div class="absolute top-0 right-0 w-40 h-40 bg-white opacity-10 rounded-full blur-2xl transform translate-x-10 -translate-y-10 group-hover:scale-110 transition-transform duration-700"></div>
                <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between w-full gap-6">
                    <div>
                        <h3 class="text-2xl font-black tracking-tight mb-1">Daftar Pengguna Sistem</h3>
                        <p class="text-sm text-blue-100 font-medium max-w-2xl">Kelola akun yang memiliki akses ke dalam sistem Kantin Pintar. Tentukan jabatan (role) dengan hati-hati untuk menjaga keamanan data.</p>
                    </div>
                    <button onclick="openModal('create')" class="bg-white/10 hover:bg-white text-white hover:text-[#1A9BD5] border border-white/20 font-black py-3 px-6 rounded-2xl shadow-sm transition-all duration-300 hover:shadow-lg flex items-center justify-center gap-2 text-sm tracking-wide backdrop-blur-sm whitespace-nowrap">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                        PENGGUNA BARU
                    </button>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-3xl border border-gray-100 overflow-hidden opacity-0 animate-fade-in-up" style="animation-delay: 0.2s;">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50/50">
                            <tr>
                                <th class="px-8 py-5 text-left text-xs font-black text-gray-400 uppercase tracking-widest">Profil Pengguna</th>
                                <th class="px-8 py-5 text-center text-xs font-black text-gray-400 uppercase tracking-widest">Jabatan (Role)</th>
                                <th class="px-8 py-5 text-left text-xs font-black text-gray-400 uppercase tracking-widest">Bergabung Sejak</th>
                                <th class="px-8 py-5 text-right text-xs font-black text-gray-400 uppercase tracking-widest">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-50">
                            @forelse ($users as $user)
                                <tr class="hover:bg-blue-50/30 transition-colors group border-b border-gray-50">
                                    <td class="px-8 py-5 whitespace-nowrap">
                                        <div class="flex items-center gap-4">
                                            <div class="flex-shrink-0 h-11 w-11 bg-gradient-to-br {{ $user->role == 'admin' ? 'from-indigo-100 to-blue-50 text-indigo-600 border-indigo-100' : 'from-emerald-100 to-teal-50 text-emerald-600 border-emerald-100' }} rounded-xl flex items-center justify-center font-black text-lg shadow-sm border">
                                                {{ substr($user->name, 0, 1) }}
                                            </div>
                                            <div>
                                                <div class="text-sm font-black text-gray-900 flex items-center gap-2 mb-0.5">
                                                    {{ $user->name }}
                                                    @if(auth()->id() == $user->id)
                                                        <span class="bg-[#1A9BD5] text-white text-[9px] px-2 py-0.5 rounded-full font-black uppercase tracking-widest">You</span>
                                                    @endif
                                                </div>
                                                <div class="text-[11px] font-bold text-gray-400 flex items-center gap-1.5">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                                    {{ $user->email }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-center">
                                        @if($user->role == 'admin')
                                            <span class="px-4 py-1.5 inline-flex items-center gap-1.5 text-[11px] leading-5 font-black tracking-widest uppercase rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-100 shadow-sm">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                                Administrator
                                            </span>
                                        @else
                                            <span class="px-4 py-1.5 inline-flex items-center gap-1.5 text-[11px] leading-5 font-black tracking-widest uppercase rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 shadow-sm">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                                Kasir Kantin
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap">
                                        <div class="text-[11px] font-bold text-gray-500 flex items-center gap-1.5 uppercase tracking-wide">
                                            <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                            {{ $user->created_at->format('d M Y') }}
                                        </div>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                            
                                            <button onclick="openModal('edit', '{{ $user->id }}', '{{ addslashes($user->name) }}', '{{ addslashes($user->email) }}', '{{ $user->role }}')" class="p-2 text-gray-400 hover:text-[#1A9BD5] bg-gray-50 hover:bg-blue-50 border border-transparent hover:border-blue-100 rounded-xl transition-all shadow-sm" title="Edit Data & Password">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                            </button>

                                            @if(auth()->id() != $user->id)
                                                <button onclick="confirmDelete('{{ $user->id }}', '{{ addslashes($user->name) }}')" class="p-2 text-gray-400 hover:text-rose-500 bg-gray-50 hover:bg-rose-50 border border-transparent hover:border-rose-100 rounded-xl transition-all shadow-sm" title="Pecat Karyawan">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                </button>
                                                <form id="delete-form-{{ $user->id }}" action="{{ route('users.destroy', $user->id) }}" method="POST" style="display: none;">
                                                    @csrf @method('DELETE')
                                                </form>
                                            @endif

                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-8 py-20 text-center">
                                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-50 mb-4 border border-gray-100 shadow-sm">
                                            <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                        </div>
                                        <p class="text-gray-400 font-bold">Belum ada pengguna terdaftar.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if($users->hasPages())
                    <div class="px-8 py-5 border-t border-gray-100 bg-gray-50/50 flex justify-center sm:justify-end">
                        {{ $users->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    <script>
        function openModal(type, id = null, currentName = '', currentEmail = '', currentRole = 'cashier') {
            let title = type === 'create' ? 'Tambah Pengguna Baru' : 'Edit Data Pengguna';
            let url = type === 'create' ? '{{ route("users.store") }}' : `/users/${id}`;
            let method = type === 'create' ? 'POST' : 'PUT';
            let icon = type === 'create' ? '<svg class="w-10 h-10 mx-auto text-[#1A9BD5] mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>' : '<svg class="w-10 h-10 mx-auto text-[#1A9BD5] mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>';

            Swal.fire({
                html: `
                    ${icon}
                    <h2 class="text-xl font-black text-gray-800 mb-6">${title}</h2>
                    <form id="userForm" action="${url}" method="POST" class="text-left space-y-4">
                        @csrf
                        ${type === 'edit' ? '@method("PUT")' : ''}
                        
                        <div>
                            <label class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-1">Nama Lengkap</label>
                            <input type="text" name="name" value="${currentName}" class="w-full rounded-xl border-gray-300 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-2.5 px-4 font-bold text-gray-800" placeholder="Ketik nama lengkap..." required>
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-1">Email Login</label>
                            <input type="email" name="email" value="${currentEmail}" class="w-full rounded-xl border-gray-300 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-2.5 px-4 font-bold text-gray-800" placeholder="Contoh: kasir@kantin.com" required>
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-1">
                                Password ${type === 'edit' ? '<span class="text-rose-500 normal-case">(Kosongkan jika tidak diganti)</span>' : ''}
                            </label>
                            <input type="password" name="password" class="w-full rounded-xl border-gray-300 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-2.5 px-4 font-bold text-gray-800" placeholder="Ketik sandi rahasia..." ${type === 'create' ? 'required' : ''}>
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-1">Jabatan (Role)</label>
                            <select name="role" class="w-full rounded-xl border-gray-300 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-2.5 px-4 font-bold text-gray-800 bg-white">
                                <option value="cashier" ${currentRole === 'cashier' ? 'selected' : ''}>Kasir Kantin</option>
                                <option value="admin" ${currentRole === 'admin' ? 'selected' : ''}>Administrator</option>
                            </select>
                        </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonText: type === 'create' ? 'Buat Akun' : 'Simpan Perubahan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#1A9BD5',
                cancelButtonColor: '#e5e7eb',
                customClass: { 
                    popup: 'rounded-3xl',
                    confirmButton: 'rounded-xl px-6 py-2.5 font-black shadow-md',
                    cancelButton: 'rounded-xl px-6 py-2.5 font-black text-gray-600 bg-gray-100 hover:bg-gray-200 shadow-sm'
                },
                buttonsStyling: false,
                preConfirm: () => {
                    const form = document.getElementById('userForm');
                    if(!form.checkValidity()) {
                        Swal.showValidationMessage('Pastikan semua form wajib telah diisi!');
                        return false;
                    }
                    form.submit();
                }
            });
        }

        function confirmDelete(id, name) {
            Swal.fire({
                title: 'Pecat Karyawan?',
                text: `Akun milik "${name}" akan dihapus permanen. Ia tidak akan bisa login ke sistem kasir lagi!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f43f5e', // Rose-500
                cancelButtonColor: '#e5e7eb',
                confirmButtonText: 'Ya, Cabut Aksesnya',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: { 
                    popup: 'rounded-3xl',
                    confirmButton: 'rounded-xl px-6 py-2.5 font-black shadow-md bg-rose-500 hover:bg-rose-600 text-white',
                    cancelButton: 'rounded-xl px-6 py-2.5 font-black text-gray-600 bg-gray-100 hover:bg-gray-200 shadow-sm'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-' + id).submit();
                }
            })
        }

        // TOAST NOTIFIKASI
        @if(session('success'))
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

        @if(session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Aksi Ditolak!',
                text: '{!! session('error') !!}',
                confirmButtonColor: '#f43f5e',
                confirmButtonText: 'Saya Mengerti',
                customClass: { popup: 'rounded-3xl', confirmButton: 'rounded-xl px-6 py-2.5 font-black bg-rose-500 text-white shadow-md' },
                buttonsStyling: false
            });
        @endif

        @if($errors->any())
            Swal.fire({
                icon: 'error',
                title: 'Validasi Gagal!',
                html: '<ul class="text-sm font-bold text-rose-500 space-y-1">@foreach ($errors->all() as $error)<li>• {{ $error }}</li>@endforeach</ul>',
                confirmButtonColor: '#1A9BD5',
                customClass: { popup: 'rounded-3xl', confirmButton: 'rounded-xl px-6 py-2.5 font-black shadow-md' },
                buttonsStyling: false
            });
        @endif
    </script>
</x-app-layout>