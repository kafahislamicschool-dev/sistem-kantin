<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Instalasi - Smart Kantin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen selection:bg-[#1A9BD5] selection:text-white p-4">

    <div class="max-w-xl w-full bg-white rounded-3xl shadow-xl overflow-hidden border border-gray-100">
        <div class="bg-gradient-to-r from-[#1A9BD5] to-blue-700 p-8 text-center text-white relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 bg-white opacity-10 rounded-full blur-xl transform translate-x-10 -translate-y-10"></div>
            <h1 class="text-3xl font-black tracking-tight relative z-10">Setup Smart Kantin</h1>
            <p class="text-blue-100 text-sm mt-2 font-medium relative z-10">Selesaikan konfigurasi server dalam 1 menit.</p>
        </div>

        <div class="p-8">
            <form id="installForm" class="space-y-5">
                @csrf
                
                <div>
                    <label class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-1">Nama Aplikasi / Sekolah</label>
                    <input type="text" name="app_name" value="Kantin Pintar Kaffah" required class="w-full rounded-xl border-gray-200 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-3 px-4 font-bold text-gray-800 bg-gray-50 shadow-sm">
                </div>

                <div class="p-4 bg-blue-50/50 rounded-2xl border border-blue-100/50 space-y-4">
                    <h3 class="text-xs font-black text-[#1A9BD5] uppercase tracking-widest flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" /></svg>
                        Konfigurasi Database
                    </h3>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">Host</label>
                            <input type="text" name="db_host" value="127.0.0.1" class="w-full rounded-xl border-gray-200 py-2.5 px-3 font-bold text-sm bg-white shadow-sm">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">Port</label>
                            <input type="text" name="db_port" value="3306" class="w-full rounded-xl border-gray-200 py-2.5 px-3 font-bold text-sm bg-white shadow-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">Nama Database</label>
                        <input type="text" name="db_name" value="sistem_kantin" required class="w-full rounded-xl border-gray-200 py-2.5 px-3 font-bold text-sm bg-white shadow-sm">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">Username DB</label>
                            <input type="text" name="db_user" value="root" required class="w-full rounded-xl border-gray-200 py-2.5 px-3 font-bold text-sm bg-white shadow-sm">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">Password DB</label>
                            <input type="password" name="db_pass" placeholder="Kosongkan jika tidak ada" class="w-full rounded-xl border-gray-200 py-2.5 px-3 font-bold text-sm bg-white shadow-sm">
                        </div>
                    </div>
                </div>

                <div class="pt-4">
                    <button type="submit" id="btnSubmit" class="w-full flex justify-center items-center gap-2 bg-[#1A9BD5] hover:bg-blue-600 text-white font-black py-4 px-4 rounded-xl shadow-lg shadow-blue-500/30 transition-all duration-300 hover:-translate-y-1 tracking-widest text-sm uppercase">
                        <span>Mulai Instalasi</span>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('installForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            let btn = document.getElementById('btnSubmit');
            let originalText = btn.innerHTML;
            
            btn.innerHTML = `<svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> MEMPROSES DATABASE...`;
            btn.disabled = true;
            btn.classList.add('opacity-50', 'cursor-not-allowed');

            let formData = new FormData(this);

            fetch("{{ route('installer.setup') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': formData.get('_token'),
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Instalasi Selesai!',
                        text: 'Sistem siap digunakan. Akun Admin Default telah dibuat.',
                        confirmButtonColor: '#1A9BD5',
                        allowOutsideClick: false
                    }).then(() => {
                        window.location.href = data.redirect;
                    });
                } else {
                    Swal.fire('Gagal!', data.message, 'error');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                    btn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            })
            .catch(error => {
                Swal.fire('Server Error!', 'Terjadi kesalahan sistem.', 'error');
                btn.innerHTML = originalText;
                btn.disabled = false;
                btn.classList.remove('opacity-50', 'cursor-not-allowed');
            });
        });
    </script>
</body>
</html>