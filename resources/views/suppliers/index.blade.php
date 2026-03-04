<x-app-layout>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <x-slot name="header">
        <h2 class="font-bold text-xl text-gray-800 leading-tight">
            🤝 {{ __('Manajemen Supplier (Konsinyasi)') }}
        </h2>
    </x-slot>

    <div class="py-12 bg-gray-50 min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-2xl border border-gray-100 p-8">
                
                <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
                    <div>
                        <h3 class="text-2xl font-extrabold text-gray-900 tracking-tight">Daftar Mitra Kantin</h3>
                        <p class="text-gray-500 text-sm mt-1">Kelola data pemasok barang dan bagi hasil titipan.</p>
                    </div>

                    <button onclick="openAddModal()" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold py-3 px-6 rounded-xl shadow-lg hover:shadow-xl transition-all transform hover:-translate-y-1 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        Tambah Supplier
                    </button>
                </div>

                <form id="add-form" action="{{ route('suppliers.store') }}" method="POST" style="display: none;">
                    @csrf
                    <input type="hidden" name="name" id="add-name">
                </form>

                <div class="overflow-x-auto rounded-xl border border-gray-200 shadow-sm">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Nama Supplier</th>
                                <th class="px-6 py-4 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Total Produk Dititip</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Status Setoran</th>
                                <th class="px-6 py-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($suppliers as $supplier)
                                <tr class="hover:bg-blue-50/50 transition duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10 bg-gradient-to-br from-indigo-100 to-blue-100 rounded-full flex items-center justify-center text-indigo-600 font-bold shadow-sm border border-indigo-200">
                                                {{ substr($supplier->name, 0, 1) }}
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-bold text-gray-900">{{ $supplier->name }}</div>
                                                <div class="text-xs text-gray-400">ID Mitra: #{{ str_pad($supplier->id, 4, '0', STR_PAD_LEFT) }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-bold rounded-full bg-blue-100 text-blue-800 border border-blue-200">
                                            📦 {{ $supplier->products_count }} Item
                                        </span>
                                    </td>
                                    
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($supplier->total_unpaid > 0)
                                            <div class="flex flex-col">
                                                <span class="text-xs text-gray-500 mb-1">Wajib Disetor:</span>
                                                <span class="text-sm font-bold text-red-600">Rp {{ number_format($supplier->total_unpaid, 0, ',', '.') }}</span>
                                            </div>
                                        @else
                                            <span class="px-3 py-1 inline-flex text-xs leading-5 font-bold rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                ✅ Lunas (Tidak ada tunggakan)
                                            </span>
                                        @endif
                                    </td>
                                    
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex justify-end items-center gap-2">
                                            
                                            @if($supplier->total_unpaid > 0)
                                                <form action="{{ route('suppliers.settle', $supplier->id) }}" method="POST" onsubmit="return confirm('Tandai Rp {{ number_format($supplier->total_unpaid, 0, ',', '.') }} telah diserahkan ke {{ $supplier->name }}?');">
                                                    @csrf
                                                    <button type="submit" class="bg-emerald-500 hover:bg-emerald-600 text-white px-3 py-1.5 rounded-lg text-xs font-bold shadow-sm transition mr-2 flex items-center gap-1">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M4 4a2 2 0 00-2 2v1h16V6a2 2 0 00-2-2H4z" /><path fill-rule="evenodd" d="M18 9H2v5a2 2 0 002 2h12a2 2 0 002-2V9zM4 13a1 1 0 011-1h1a1 1 0 110 2H5a1 1 0 01-1-1zm5-1a1 1 0 100 2h1a1 1 0 100-2H9z" clip-rule="evenodd" /></svg>
                                                        Bayar
                                                    </button>
                                                </form>
                                            @endif

                                            <button onclick="openEditModal('{{ $supplier->id }}', '{{ $supplier->name }}')" class="text-indigo-600 hover:text-indigo-900 bg-indigo-50 p-2 rounded-lg hover:bg-indigo-100 transition shadow-sm" title="Edit">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                            </button>

                                            <form id="edit-form-{{ $supplier->id }}" action="{{ route('suppliers.update', $supplier->id) }}" method="POST" style="display: none;">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="name" id="edit-name-{{ $supplier->id }}">
                                            </form>

                                            <button onclick="confirmDelete('{{ $supplier->id }}', '{{ $supplier->name }}')" class="text-red-600 hover:text-red-900 bg-red-50 p-2 rounded-lg hover:bg-red-100 transition shadow-sm" title="Hapus">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                            </button>

                                            <form id="delete-form-{{ $supplier->id }}" action="{{ route('suppliers.destroy', $supplier->id) }}" method="POST" style="display: none;">
                                                @csrf @method('DELETE')
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center">
                                        <div class="flex flex-col items-center justify-center">
                                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-3">
                                                <svg class="h-8 w-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                            </div>
                                            <p class="text-gray-500 font-medium">Belum ada data supplier.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-4">
                    {{ $suppliers->links() }}
                </div>

            </div>
        </div>
    </div>

    <script>
        function openAddModal() {
            Swal.fire({
                title: 'Tambah Supplier Baru',
                input: 'text',
                inputLabel: 'Nama Supplier / Pemasok',
                inputPlaceholder: 'Contoh: Ibu Kantin Blok A',
                showCancelButton: true,
                confirmButtonText: 'Simpan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#2563EB',
                inputValidator: (value) => {
                    if (!value) { return 'Nama supplier wajib diisi!' }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('add-name').value = result.value;
                    document.getElementById('add-form').submit();
                }
            });
        }

        function openEditModal(id, currentName) {
            Swal.fire({
                title: 'Edit Nama Supplier',
                input: 'text',
                inputValue: currentName,
                showCancelButton: true,
                confirmButtonText: 'Update',
                confirmButtonColor: '#4F46E5',
                inputValidator: (value) => {
                    if (!value) { return 'Nama tidak boleh kosong!' }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('edit-name-' + id).value = result.value;
                    document.getElementById('edit-form-' + id).submit();
                }
            });
        }

        function confirmDelete(id, name) {
            Swal.fire({
                title: 'Hapus Supplier?',
                text: `Data "${name}" akan dihapus. Pastikan mereka tidak punya barang titipan di gudang.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#DC2626',
                confirmButtonText: 'Ya, Hapus!'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-' + id).submit();
                }
            });
        }

        // Tampilkan Notifikasi Sukses/Error dari Controller
        @if (session('success'))
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: '{{ session("success") }}', timer: 2000, showConfirmButton: false });
        @endif
        @if (session('error'))
            Swal.fire({ icon: 'error', title: 'Oops...', text: '{{ session("error") }}' });
        @endif
    </script>
</x-app-layout>