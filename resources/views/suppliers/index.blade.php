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
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                </div>
                <div>
                    <h2 class="font-black text-xl text-gray-800 tracking-tight">Manajemen Mitra Kantin</h2>
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-0.5">Sistem Konsinyasi & Supplier</p>
                </div>
            </div>
            
            <button onclick="openModal('create')" class="w-full sm:w-auto bg-[#1A9BD5] hover:bg-blue-600 text-white font-black py-2.5 px-5 rounded-2xl shadow-md transition-all duration-300 hover:shadow-lg hover:-translate-y-0.5 flex items-center justify-center gap-2 text-sm tracking-wide">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                TAMBAH MITRA
            </button>
        </div>
    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="w-full px-4 sm:px-6 lg:px-8 max-w-full">
            
            <div class="bg-gradient-to-br from-[#1A9BD5] to-blue-800 rounded-3xl shadow-xl p-8 flex items-center justify-between text-white relative overflow-hidden group opacity-0 animate-fade-in-up mb-8" style="animation-delay: 0.1s;">
                <div class="absolute top-0 right-0 w-40 h-40 bg-white opacity-10 rounded-full blur-2xl transform translate-x-10 -translate-y-10 group-hover:scale-110 transition-transform duration-700"></div>
                <div class="relative z-10">
                    <h3 class="text-2xl font-black tracking-tight mb-1">Daftar Pemasok Barang (Supplier)</h3>
                    <p class="text-sm text-blue-100 font-medium">Kelola data mitra yang menitipkan barang dagangannya di kantin beserta status tagihan setorannya.</p>
                </div>
                <div class="hidden sm:block p-4 bg-white/20 rounded-2xl backdrop-blur-sm relative z-10 transform group-hover:rotate-12 transition-transform duration-300">
                    <svg class="h-12 w-12 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-3xl border border-gray-100 overflow-hidden opacity-0 animate-fade-in-up" style="animation-delay: 0.2s;">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50/50">
                            <tr>
                                <th class="px-8 py-5 text-left text-xs font-black text-gray-400 uppercase tracking-widest">Identitas Mitra</th>
                                <th class="px-8 py-5 text-center text-xs font-black text-gray-400 uppercase tracking-widest">Total Produk Titipan</th>
                                <th class="px-8 py-5 text-left text-xs font-black text-gray-400 uppercase tracking-widest">Status Tagihan Setoran</th>
                                <th class="px-8 py-5 text-right text-xs font-black text-gray-400 uppercase tracking-widest">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-50">
                            @forelse ($suppliers as $supplier)
                                <tr class="hover:bg-blue-50/30 transition-colors group">
                                    <td class="px-8 py-5 whitespace-nowrap">
                                        <div class="flex items-center gap-4">
                                            <div class="flex-shrink-0 h-11 w-11 bg-gradient-to-br from-indigo-100 to-blue-50 border border-indigo-100 rounded-xl flex items-center justify-center text-indigo-600 font-black text-lg shadow-sm">
                                                {{ substr($supplier->name, 0, 1) }}
                                            </div>
                                            <div>
                                                <div class="font-black text-gray-900 tracking-wide text-sm mb-0.5">{{ $supplier->name }}</div>
                                                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">ID Mitra: #{{ str_pad($supplier->id, 4, '0', STR_PAD_LEFT) }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <td class="px-8 py-5 whitespace-nowrap text-center">
                                        <span class="px-4 py-1.5 inline-flex items-center gap-1.5 text-xs font-bold rounded-lg bg-gray-50 text-gray-600 border border-gray-200 shadow-sm">
                                            <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" /></svg>
                                            {{ $supplier->products_count }} Item
                                        </span>
                                    </td>
                                    
                                    <td class="px-8 py-5 whitespace-nowrap">
                                        @if($supplier->total_unpaid > 0)
                                            <div class="flex flex-col">
                                                <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-0.5">Wajib Disetor:</span>
                                                <span class="text-sm font-black text-rose-500">Rp {{ number_format($supplier->total_unpaid, 0, ',', '.') }}</span>
                                            </div>
                                        @else
                                            <span class="px-4 py-1.5 inline-flex items-center gap-1.5 text-[11px] leading-5 font-black tracking-widest uppercase rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 shadow-sm">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                Semua Lunas
                                            </span>
                                        @endif
                                    </td>
                                    
                                    <td class="px-8 py-5 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex justify-end items-center gap-2">
                                            
                                            @if($supplier->total_unpaid > 0)
                                                <button onclick="confirmSettle({{ $supplier->id }}, '{{ addslashes($supplier->name) }}', '{{ number_format($supplier->total_unpaid, 0, ',', '.') }}', '{{ $supplier->unpaid_period ? $supplier->unpaid_period[0]->format('d/m/Y') . ' - ' . $supplier->unpaid_period[1]->format('d/m/Y') : '-' }}', '{{ $supplier->unpaid_period ? $supplier->unpaid_period[0]->format('Y-m-d') : '' }}', '{{ $supplier->unpaid_period ? $supplier->unpaid_period[1]->format('Y-m-d') : '' }}')" class="bg-emerald-500 hover:bg-emerald-600 text-white px-4 py-2 rounded-xl text-xs font-black tracking-wide shadow-sm hover:shadow-md transition-all flex items-center gap-1.5 mr-2 group-hover:-translate-y-0.5">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                                    Bayar Mitra
                                                </button>
                                                <form id="settle-form-{{ $supplier->id }}" action="{{ route('suppliers.settle', $supplier->id) }}" method="POST" style="display: none;">
                                                    @csrf
                                                    {{-- Periode ikut dikirim supaya yang dilunasi persis yang tertulis di layar, bukan semua utang sejak dulu. --}}
                                                    <input type="hidden" name="start_date" value="{{ $supplier->unpaid_period ? $supplier->unpaid_period[0]->format('Y-m-d') : '' }}">
                                                    <input type="hidden" name="end_date" value="{{ $supplier->unpaid_period ? $supplier->unpaid_period[1]->format('Y-m-d') : '' }}">
                                                </form>
                                            @endif

                                            <div class="opacity-0 group-hover:opacity-100 transition-opacity flex gap-2">
                                                <button onclick="openModal('edit', {{ $supplier->id }}, '{{ addslashes($supplier->name) }}')" class="p-2 text-gray-400 hover:text-[#1A9BD5] bg-gray-50 hover:bg-blue-50 border border-transparent hover:border-blue-100 rounded-xl transition-all shadow-sm" title="Edit">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                                </button>

                                                <button onclick="confirmDelete({{ $supplier->id }}, '{{ addslashes($supplier->name) }}')" class="p-2 text-gray-400 hover:text-rose-500 bg-gray-50 hover:bg-rose-50 border border-transparent hover:border-rose-100 rounded-xl transition-all shadow-sm" title="Hapus">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                </button>
                                                <form id="delete-form-{{ $supplier->id }}" action="{{ route('suppliers.destroy', $supplier->id) }}" method="POST" style="display: none;">
                                                    @csrf @method('DELETE')
                                                </form>
                                            </div>

                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-8 py-20 text-center">
                                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-50 mb-4 border border-gray-100 shadow-sm">
                                            <svg class="h-8 w-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                        </div>
                                        <p class="text-gray-400 font-bold">Belum ada data supplier / mitra yang terdaftar.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if($suppliers->hasPages())
                    <div class="px-8 py-5 border-t border-gray-100 bg-gray-50/50 flex justify-center sm:justify-end">
                        {{ $suppliers->links() }}
                    </div>
                @endif

            </div>
        </div>
    </div>

    <script>
        // 1. Modal Tambah / Edit Mitra
        function openModal(type, id = null, currentName = '') {
            let title = type === 'create' ? 'Tambah Mitra Baru' : 'Edit Nama Mitra';
            let url = type === 'create' ? '{{ route("suppliers.store") }}' : `/suppliers/${id}`;
            let method = type === 'create' ? 'POST' : 'PUT';
            let icon = type === 'create' ? '<svg class="w-8 h-8 mx-auto text-[#1A9BD5] mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>' : '<svg class="w-8 h-8 mx-auto text-[#1A9BD5] mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>';

            Swal.fire({
                html: `
                    ${icon}
                    <h2 class="text-xl font-black text-gray-800 mb-6">${title}</h2>
                    <form id="supplierForm" action="${url}" method="POST" class="text-left">
                        @csrf
                        ${type === 'edit' ? '@method("PUT")' : ''}
                        
                        <div>
                            <label class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-2">Nama Supplier / Mitra</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                    <svg class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                </div>
                                <input type="text" name="name" value="${currentName}" class="w-full rounded-2xl border-gray-300 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-3 pl-12 pr-4 font-bold text-gray-800 transition-all shadow-sm" placeholder="Contoh: Ibu Kantin Blok A" required>
                            </div>
                        </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonText: 'Simpan Data',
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
                    const input = document.querySelector('input[name="name"]').value;
                    if(!input) {
                        Swal.showValidationMessage('Nama mitra wajib diisi!');
                        return false;
                    }
                    document.getElementById('supplierForm').submit();
                }
            });
        }

        // 2. Alert Konfirmasi Bayar Setoran
        function confirmSettle(id, name, amount, periodLabel, startDate, endDate) {
            Swal.fire({
                title: 'Konfirmasi Pembayaran',
                html: `<p class="text-sm text-gray-500 mb-2">Tandai uang sebesar <b class="text-emerald-600 text-lg">Rp ${amount}</b></p><p class="text-sm text-gray-500 mb-2">telah diserahkan lunas kepada mitra <b class="text-gray-800">${name}</b>?</p><p class="text-xs text-gray-400">Periode nota: <b>${periodLabel}</b></p>`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10B981', // Emerald Tailwind
                cancelButtonColor: '#e5e7eb',
                confirmButtonText: 'Ya, Tandai Lunas!',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: { 
                    popup: 'rounded-3xl',
                    confirmButton: 'rounded-xl px-6 py-3 font-black shadow-md text-white',
                    cancelButton: 'rounded-xl px-6 py-3 font-black text-gray-600 bg-gray-100 hover:bg-gray-200 shadow-sm'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('settle-form-' + id).submit();
                }
            })
        }

        // 3. Alert Konfirmasi Hapus Mitra
        function confirmDelete(id, name) {
            Swal.fire({
                title: 'Hapus Mitra Kantin?',
                text: `Data "${name}" akan dihapus permanen. Pastikan mitra ini sudah tidak memiliki barang titipan aktif di Gudang.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#e5e7eb',
                confirmButtonText: 'Ya, Hapus Permanen',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: { 
                    popup: 'rounded-3xl',
                    confirmButton: 'rounded-xl px-6 py-3 font-black shadow-md bg-rose-500 hover:bg-rose-600 text-white',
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
                customClass: { popup: 'rounded-3xl', confirmButton: 'rounded-xl px-6 py-3 font-black bg-rose-500 text-white shadow-md' },
                buttonsStyling: false
            });
        @endif
    </script>
</x-app-layout>