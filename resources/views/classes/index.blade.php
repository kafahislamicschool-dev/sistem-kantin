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
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div class="flex items-center gap-3">
                <div class="p-2 bg-[#1A9BD5] rounded-xl text-white shadow-md">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                </div>
                <div>
                    <h2 class="font-black text-xl text-gray-800 tracking-tight">Manajemen Ruang Kelas</h2>
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-0.5">Pengaturan Limit & Divisi</p>
                </div>
            </div>
            
            <button onclick="openModal('create')" class="w-full sm:w-auto bg-[#1A9BD5] hover:bg-blue-600 text-white font-black py-2.5 px-5 rounded-2xl shadow-md transition-all duration-300 hover:shadow-lg hover:-translate-y-0.5 flex items-center justify-center gap-2 text-sm tracking-wide">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                TAMBAH KELAS
            </button>
        </div>
    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="w-full px-4 sm:px-6 lg:px-8 max-w-full">
            
            <div class="bg-gradient-to-br from-[#1A9BD5] to-blue-800 rounded-3xl shadow-xl p-8 flex items-center justify-between text-white relative overflow-hidden group opacity-0 animate-fade-in-up mb-8" style="animation-delay: 0.1s;">
                <div class="absolute top-0 right-0 w-40 h-40 bg-white opacity-10 rounded-full blur-2xl transform translate-x-10 -translate-y-10 group-hover:scale-110 transition-transform duration-700"></div>
                <div class="relative z-10">
                    <h3 class="text-2xl font-black tracking-tight mb-1">Daftar Divisi & Limit Jajan</h3>
                    <p class="text-sm text-blue-100 font-medium">Atur limit harian siswa per kelas untuk mengontrol pengeluaran. Isi 0 untuk status Unlimited.</p>
                </div>
                <div class="hidden sm:block p-4 bg-white/20 rounded-2xl backdrop-blur-sm relative z-10 transform group-hover:scale-110 transition-transform duration-300">
                    <svg class="h-12 w-12 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-3xl border border-gray-100 overflow-hidden opacity-0 animate-fade-in-up" style="animation-delay: 0.2s;">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50/50">
                            <tr>
                                <th class="px-8 py-5 text-left text-xs font-black text-gray-400 uppercase tracking-widest">Nama Ruang / Divisi</th>
                                <th class="px-8 py-5 text-left text-xs font-black text-gray-400 uppercase tracking-widest">Aturan Limit Jajan</th>
                                <th class="px-8 py-5 text-center text-xs font-black text-gray-400 uppercase tracking-widest">Populasi</th>
                                <th class="px-8 py-5 text-right text-xs font-black text-gray-400 uppercase tracking-widest">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-50">
                            @forelse ($classes as $class)
                                <tr class="hover:bg-blue-50/30 transition-colors group">
                                    <td class="px-8 py-5 whitespace-nowrap">
                                        <div class="flex items-center gap-4">
                                            <div class="flex-shrink-0 h-10 w-10 bg-gradient-to-br from-blue-100 to-blue-50 border border-blue-100 rounded-xl flex items-center justify-center text-[#1A9BD5] font-black text-lg shadow-sm">
                                                {{ substr($class->name, 0, 1) }}
                                            </div>
                                            <div class="font-black text-gray-900 tracking-wide">{{ $class->name }}</div>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap">
                                        @if($class->daily_limit_regular > 0)
                                            <span class="px-4 py-1.5 inline-flex items-center gap-1.5 text-[11px] leading-5 font-black tracking-widest uppercase rounded-lg bg-orange-50 text-orange-600 border border-orange-100 shadow-sm">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                                Maks Rp {{ number_format($class->daily_limit_regular, 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="px-4 py-1.5 inline-flex items-center gap-1.5 text-[11px] leading-5 font-black tracking-widest uppercase rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 shadow-sm">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" /></svg>
                                                Bebas Jajan (Unlimited)
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-center">
                                        <span class="px-4 py-1.5 bg-gray-50 border border-gray-100 rounded-lg text-sm font-bold text-gray-600 shadow-sm">
                                            {{ $class->students_count }} Anggota
                                        </span>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <button onclick="openModal('edit', {{ $class->id }}, '{{ addslashes($class->name) }}', {{ $class->daily_limit_regular }})" class="p-2 text-gray-400 hover:text-[#1A9BD5] bg-gray-50 hover:bg-blue-50 border border-transparent hover:border-blue-100 rounded-xl transition-all shadow-sm" title="Edit">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </button>
                                            <button onclick="confirmDelete({{ $class->id }}, '{{ addslashes($class->name) }}')" class="p-2 text-gray-400 hover:text-red-500 bg-gray-50 hover:bg-red-50 border border-transparent hover:border-red-100 rounded-xl transition-all shadow-sm" title="Hapus">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                            <form id="delete-form-{{ $class->id }}" action="{{ route('classes.destroy', $class->id) }}" method="POST" style="display: none;">@csrf @method('DELETE')</form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-8 py-20 text-center">
                                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-50 mb-4">
                                            <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                        </div>
                                        <p class="text-gray-400 font-bold">Belum ada data kelas yang terdaftar.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if($classes->hasPages())
                    <div class="px-8 py-5 border-t border-gray-100 bg-gray-50/50 flex justify-center sm:justify-end">
                        {{ $classes->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    <script>
        function openModal(type, id = null, currentName = '', currentLimit = 0) {
            let title = type === 'create' ? 'Tambah Divisi / Kelas Baru' : 'Edit Pengaturan Kelas';
            let url = type === 'create' ? '{{ route("classes.store") }}' : `/classes/${id}`;
            let method = type === 'create' ? 'POST' : 'PUT';
            let icon = type === 'create' ? '<svg class="w-8 h-8 mx-auto text-[#1A9BD5] mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>' : '<svg class="w-8 h-8 mx-auto text-[#1A9BD5] mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>';

            Swal.fire({
                html: `
                    ${icon}
                    <h2 class="text-xl font-black text-gray-800 mb-6">${title}</h2>
                    <form id="classForm" action="${url}" method="POST" class="text-left">
                        @csrf
                        ${type === 'edit' ? '@method("PUT")' : ''}
                        
                        <div class="mb-5">
                            <label class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-2">Nama Kelas / Divisi</label>
                            <input type="text" name="name" value="${currentName}" class="w-full rounded-xl border-gray-300 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-3 px-4 font-bold text-gray-800" placeholder="Misal: Kelas 1A atau Dewan Guru" required>
                        </div>
                        
                        <div>
                            <label class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-2">Limit Jajan Harian</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                    <span class="text-gray-400 font-bold">Rp</span>
                                </div>
                                <input type="number" name="daily_limit_regular" value="${currentLimit}" class="w-full rounded-xl border-gray-300 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-3 pl-11 pr-4 font-black text-[#1A9BD5] text-lg" placeholder="0" min="0" required>
                            </div>
                            <div class="flex items-start gap-2 mt-2 bg-blue-50 p-3 rounded-lg border border-blue-100">
                                <svg class="w-4 h-4 text-[#1A9BD5] mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <p class="text-[11px] font-bold text-gray-500 leading-tight">Biarkan angka <span class="text-[#1A9BD5]">0 (Nol)</span> jika kelas/divisi ini memiliki akses bebas jajan (Unlimited).</p>
                            </div>
                        </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonText: 'Simpan Pengaturan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#1A9BD5',
                cancelButtonColor: '#e5e7eb',
                customClass: { 
                    popup: 'rounded-3xl',
                    confirmButton: 'rounded-xl px-6 py-3 font-black shadow-md',
                    cancelButton: 'rounded-xl px-6 py-3 font-black text-gray-600 bg-gray-100 hover:bg-gray-200 shadow-sm'
                },
                buttonsStyling: false,
                preConfirm: () => {
                    document.getElementById('classForm').submit();
                }
            });
        }

        function confirmDelete(id, name) {
            Swal.fire({
                title: 'Hapus Ruang Kelas?',
                text: `Seluruh data siswa yang berada di divisi "${name}" harus dipindahkan terlebih dahulu sebelum kelas ini dapat dihapus!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#e5e7eb',
                confirmButtonText: 'Ya, Hapus Permanen',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: { 
                    popup: 'rounded-3xl',
                    confirmButton: 'rounded-xl px-6 py-3 font-black shadow-md bg-red-500 hover:bg-red-600 text-white',
                    cancelButton: 'rounded-xl px-6 py-3 font-black text-gray-600 bg-gray-100 hover:bg-gray-200 shadow-sm'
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
                title: 'Tindakan Ditolak!',
                text: '{!! session('error') !!}',
                confirmButtonColor: '#d33',
                confirmButtonText: 'Saya Mengerti',
                customClass: { popup: 'rounded-3xl', confirmButton: 'rounded-xl px-6 py-3 font-black bg-red-500 text-white' },
                buttonsStyling: false
            });
        @endif
    </script>
</x-app-layout>