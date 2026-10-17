<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-amber-100 rounded-lg text-amber-600">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div>
                <h2 class="font-bold text-xl text-gray-800 leading-tight">Preview Import Siswa</h2>
                <p class="text-xs text-gray-500">Periksa data sebelum disimpan permanen</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Ringkasan --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Baris</p>
                    <p class="text-3xl font-black text-gray-800 mt-1">{{ $summary['total'] }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-emerald-100 shadow-sm p-5">
                    <p class="text-xs font-bold text-emerald-500 uppercase tracking-wider">Siap Diimport</p>
                    <p class="text-3xl font-black text-emerald-600 mt-1">{{ $summary['valid'] }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-rose-100 shadow-sm p-5">
                    <p class="text-xs font-bold text-rose-500 uppercase tracking-wider">Baris Error</p>
                    <p class="text-3xl font-black text-rose-600 mt-1">{{ $summary['invalid'] }}</p>
                </div>
            </div>

            {{-- Baris error --}}
            @if (! empty($invalid))
                <div class="bg-white rounded-2xl border border-rose-100 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-rose-100 bg-rose-50/50">
                        <h3 class="font-bold text-rose-700">Baris yang Dilewati ({{ count($invalid) }})</h3>
                        <p class="text-xs text-rose-500">Baris berikut TIDAK akan diimport. Perbaiki di file lalu unggah ulang bila perlu.</p>
                    </div>
                    <ul class="divide-y divide-gray-50 max-h-80 overflow-y-auto">
                        @foreach ($invalid as $row)
                            <li class="px-6 py-3">
                                <div class="flex items-start gap-3">
                                    <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 text-xs font-bold">Baris {{ $row['line'] }}</span>
                                    <div class="text-sm">
                                        <p class="text-gray-700 font-medium">{{ $row['nis'] ?: '-' }} &middot; {{ $row['name'] ?: '(tanpa nama)' }}</p>
                                        <ul class="text-xs text-rose-600 list-disc list-inside mt-1">
                                            @foreach ($row['errors'] as $err)
                                                <li>{{ $err }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Baris valid --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800">Data yang Akan Diimport ({{ count($valid) }})</h3>
                    <p class="text-xs text-gray-500">Baris valid di bawah ini akan disimpan saat Anda menekan "Konfirmasi Import".</p>
                </div>

                @if (empty($valid))
                    <div class="p-10 text-center text-gray-400 text-sm">
                        Tidak ada baris valid untuk diimport.
                    </div>
                @else
                    <div class="overflow-x-auto max-h-96 overflow-y-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-sm">
                            <thead class="bg-gray-50/60 sticky top-0">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Baris</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">NIS</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Nama</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Kelas</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Tgl Lahir</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">No. HP</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @foreach ($valid as $row)
                                    <tr class="hover:bg-blue-50/30">
                                        <td class="px-4 py-2.5 text-gray-400 text-xs">{{ $row['line'] }}</td>
                                        <td class="px-4 py-2.5 font-medium text-gray-700">{{ $row['nis'] }}</td>
                                        <td class="px-4 py-2.5 text-gray-700">{{ $row['name'] }}</td>
                                        <td class="px-4 py-2.5 text-gray-600">{{ $row['class_name'] }}</td>
                                        <td class="px-4 py-2.5 text-gray-600">{{ $row['date_of_birth'] ?? '-' }}</td>
                                        <td class="px-4 py-2.5 text-gray-600">{{ $row['phone'] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Aksi --}}
            <div class="flex items-center justify-between gap-3">
                <form action="{{ route('students.import.cancel') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-5 py-2.5 rounded-xl border border-gray-300 text-gray-600 text-sm font-bold hover:bg-gray-50 transition">
                        Batalkan Import
                    </button>
                </form>

                @if (! empty($valid))
                    <form action="{{ route('students.import.commit') }}" method="POST" id="commitForm">
                        @csrf
                        <button type="button" onclick="confirmCommit()" class="px-6 py-2.5 rounded-xl bg-emerald-500 text-white text-sm font-bold hover:bg-emerald-600 shadow-md transition">
                            Konfirmasi Import ({{ count($valid) }})
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <script>
        function confirmCommit() {
            Swal.fire({
                title: 'Simpan Data Import?',
                text: '{{ count($valid) }} baris valid akan disimpan ke database.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10B981',
                cancelButtonColor: '#9CA3AF',
                confirmButtonText: 'Ya, Simpan',
                cancelButtonText: 'Batal',
                customClass: { popup: 'rounded-3xl', confirmButton: 'rounded-xl px-6 py-2.5 font-bold', cancelButton: 'rounded-xl px-6 py-2.5 font-bold' }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('commitForm').submit();
                }
            });
        }
    </script>
</x-app-layout>
