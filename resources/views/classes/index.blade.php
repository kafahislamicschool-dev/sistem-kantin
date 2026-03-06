<x-app-layout>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-bold text-xl text-gray-800 leading-tight flex items-center gap-2">
                <svg class="w-6 h-6 text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                Manajemen Kelas & Limit
            </h2>
            <button onclick="openModal('create')" class="bg-[#1A9BD5] hover:bg-blue-600 text-white font-bold py-2 px-4 rounded-xl shadow-md transition-all duration-300 hover:shadow-lg hover:-translate-y-0.5 flex items-center gap-2 text-sm">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                Tambah Kelas
            </button>
        </div>
    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            <div class="bg-white shadow-sm sm:rounded-3xl border border-gray-100 overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-extrabold text-gray-900 tracking-tight">Daftar Kelas</h3>
                        <p class="text-xs text-gray-500 font-medium mt-1">Atur limit jajan harian siswa di sini. Isi 0 untuk Unlimited.</p>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-white">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Nama Kelas</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Limit Jajan Harian</th>
                                <th class="px-6 py-4 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Jumlah Siswa</th>
                                <th class="px-6 py-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            @forelse ($classes as $class)
                                <tr class="hover:bg-blue-50/30 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <div class="flex-shrink-0 h-10 w-10 bg-blue-100 rounded-xl flex items-center justify-center text-[#1A9BD5] font-black text-lg">
                                                {{ substr($class->name, 0, 1) }}
                                            </div>
                                            <div class="font-bold text-gray-900">{{ $class->name }}</div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($class->daily_limit_regular > 0)
                                            <span class="px-3 py-1 inline-flex text-xs leading-5 font-bold rounded-lg bg-orange-100 text-orange-800 border border-orange-200">
                                                Maks Rp {{ number_format($class->daily_limit_regular, 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="px-3 py-1 inline-flex text-xs leading-5 font-bold rounded-lg bg-green-100 text-green-800 border border-green-200">
                                                🌟 Bebas Jajan (Unlimited)
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span class="text-sm font-bold text-gray-600">{{ $class->students_count }} Siswa</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex justify-end gap-2">
                                            <button onclick="openModal('edit', {{ $class->id }}, '{{ $class->name }}', {{ $class->daily_limit_regular }})" class="p-2 text-gray-400 hover:text-[#1A9BD5] bg-gray-50 hover:bg-blue-50 rounded-xl transition-all" title="Edit">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </button>
                                            <button onclick="confirmDelete({{ $class->id }}, '{{ $class->name }}')" class="p-2 text-gray-400 hover:text-red-500 bg-gray-50 hover:bg-red-50 rounded-xl transition-all" title="Hapus">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                            <form id="delete-form-{{ $class->id }}" action="{{ route('classes.destroy', $class->id) }}" method="POST" style="display: none;">@csrf @method('DELETE')</form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-10 text-center text-gray-400 font-medium">Belum ada data kelas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="px-6 py-4 border-t border-gray-100">
                    {{ $classes->links() }}
                </div>
            </div>
        </div>
    </div>

    <script>
        function openModal(type, id = null, currentName = '', currentLimit = 0) {
            let title = type === 'create' ? 'Tambah Kelas Baru' : 'Edit Kelas';
            let url = type === 'create' ? '{{ route("classes.store") }}' : `/classes/${id}`;
            let method = type === 'create' ? 'POST' : 'PUT';

            Swal.fire({
                title: title,
                html: `
                    <form id="classForm" action="${url}" method="POST" class="text-left">
                        @csrf
                        ${type === 'edit' ? '@method("PUT")' : ''}
                        <div class="mb-4">
                            <label class="block text-sm font-bold text-gray-700 mb-1">Nama Kelas / Divisi</label>
                            <input type="text" name="name" value="${currentName}" class="w-full rounded-xl border-gray-300" placeholder="Misal: Kelas 1A atau Guru" required>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1">Limit Jajan Harian (Rp)</label>
                            <input type="number" name="daily_limit_regular" value="${currentLimit}" class="w-full rounded-xl border-gray-300" placeholder="Isi 0 untuk Unlimited" required>
                            <p class="text-xs text-gray-400 mt-1">*Isi 0 jika tidak ingin dilimit (Bebas Jajan)</p>
                        </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonText: 'Simpan Data',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#1A9BD5',
                customClass: { popup: 'rounded-3xl' },
                preConfirm: () => {
                    document.getElementById('classForm').submit();
                }
            });
        }

        function confirmDelete(id, name) {
            Swal.fire({
                title: 'Hapus Kelas?',
                text: `Data kelas ${name} akan dihapus!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Ya, Hapus!'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-' + id).submit();
                }
            })
        }

        @if(session('success'))
            Swal.fire({ icon: 'success', title: 'Berhasil', text: '{{ session('success') }}', timer: 2000, showConfirmButton: false });
        @endif

        @if(session('error'))
            Swal.fire({ icon: 'error', title: 'Gagal', text: '{{ session('error') }}' });
        @endif
    </script>
</x-app-layout>