<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Integrasi Database Kesiswaan
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-2xl border border-gray-100 p-8 mb-6">
                <div class="flex items-center gap-4 mb-6">
                    <div class="p-3 bg-blue-100 text-blue-600 rounded-lg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" /></svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-800">Koneksi Database Remote</h3>
                        <p class="text-sm text-gray-500">Masukkan kredensial database kesiswaan.</p>
                    </div>
                </div>

                <form action="{{ route('integrations.update') }}" method="POST">
                    @csrf
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="col-span-2">
                            <label class="block text-sm font-bold text-gray-700 mb-2">IP Address / Host</label>
                            <input type="text" name="host" value="{{ $setting->host }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500" placeholder="127.0.0.1">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Port Database</label>
                            <input type="text" name="port" value="{{ $setting->port }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500" placeholder="3306">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Nama Database</label>
                            <input type="text" name="database_name" value="{{ $setting->database_name }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500" placeholder="db_sekolah">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Username</label>
                            <input type="text" name="username" value="{{ $setting->username }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500" placeholder="root">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Password</label>
                            <input type="password" name="password" value="{{ $setting->password }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500" placeholder="********">
                        </div>
                    </div>

                    <div class="mt-8 flex justify-end">
                        <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white font-bold py-3 px-6 rounded-lg transition">
                            Simpan Konfigurasi
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-blue-50 border border-blue-100 rounded-2xl p-8 flex items-center justify-between">
                <div>
                    <h4 class="text-lg font-bold text-blue-900">Tes Koneksi & Tarik Data</h4>
                    <p class="text-sm text-blue-700 mt-1">Sistem akan mencoba login ke database di atas dan menyalin data siswa.</p>
                </div>
                <form action="{{ route('integrations.sync') }}" method="POST">
                    @csrf
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-lg shadow-lg hover:shadow-xl transition transform active:scale-95 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 animate-spin-slow" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                        SYNC SEKARANG
                    </button>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>