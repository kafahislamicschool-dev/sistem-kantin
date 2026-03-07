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
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
            </div>
            <div>
                <h2 class="font-black text-xl text-gray-800 tracking-tight">Profil Pengguna</h2>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-0.5">Identitas & Keamanan Akun</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="w-full px-4 sm:px-6 lg:px-8 max-w-full">
            
            <div class="bg-gradient-to-br from-[#1A9BD5] to-blue-800 rounded-3xl shadow-xl p-8 flex items-center justify-between text-white relative overflow-hidden group opacity-0 animate-fade-in-up mb-8" style="animation-delay: 0.1s;">
                <div class="absolute top-0 right-0 w-40 h-40 bg-white opacity-10 rounded-full blur-2xl transform translate-x-10 -translate-y-10 group-hover:scale-110 transition-transform duration-700"></div>
                <div class="relative z-10 max-w-3xl">
                    <h3 class="text-2xl font-black tracking-tight mb-2">Halo, {{ $user->name }}!</h3>
                    <p class="text-sm text-blue-100 font-medium leading-relaxed">
                        Kelola informasi publik dan keamanan akun Anda di sini. Anda dapat mengubah foto profil, alamat email, serta memperbarui kata sandi untuk menjaga keamanan akun.
                    </p>
                </div>
                <div class="hidden md:block p-4 bg-white/20 rounded-2xl backdrop-blur-sm relative z-10 transform group-hover:-translate-y-2 transition-transform duration-300">
                    @if($user->avatar)
                        <img src="{{ asset('storage/' . $user->avatar) }}" class="h-16 w-16 rounded-xl object-cover shadow-md border-2 border-white/50" alt="Avatar">
                    @else
                        <svg class="h-16 w-16 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden opacity-0 animate-fade-in-up" style="animation-delay: 0.2s;">
                    <div class="p-8 border-b border-gray-100 bg-[#1A9BD5]/5 flex items-center gap-3">
                        <div class="p-2 bg-white rounded-lg shadow-sm text-[#1A9BD5]">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>
                        </div>
                        <h3 class="text-lg font-black text-gray-900 tracking-tight">Informasi Dasar</h3>
                    </div>
                    
                    <div class="p-8">
                        <form id="send-verification" method="post" action="{{ route('verification.send') }}">@csrf</form>
                        
                        <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-6">
                            @csrf
                            @method('patch')

                            <div class="flex flex-col sm:flex-row items-center gap-6 p-6 bg-gray-50 rounded-2xl border-2 border-dashed border-gray-200 hover:border-[#1A9BD5] transition-colors">
                                <div class="relative group">
                                    <div class="w-24 h-24 rounded-2xl overflow-hidden bg-white shadow-sm border-2 border-white flex items-center justify-center">
                                        @if($user->avatar)
                                            <img src="{{ asset('storage/' . $user->avatar) }}" class="w-full h-full object-cover" alt="Profile Avatar">
                                        @else
                                            <span class="text-3xl font-black text-gray-300">{{ substr($user->name, 0, 1) }}</span>
                                        @endif
                                    </div>
                                    <div class="absolute inset-0 bg-black/40 rounded-2xl flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none">
                                        <svg class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                    </div>
                                </div>
                                <div class="flex-1 w-full">
                                    <label class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-2">Foto Profil</label>
                                    <input type="file" name="avatar" accept="image/*" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:uppercase file:tracking-widest file:bg-[#1A9BD5]/10 file:text-[#1A9BD5] hover:file:bg-[#1A9BD5] hover:file:text-white cursor-pointer transition-all">
                                    <p class="text-[10px] text-gray-400 mt-2 font-bold uppercase">Disarankan rasio kotak 1:1 (Maks 2MB)</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-2">Nama Lengkap</label>
                                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="w-full rounded-2xl border-gray-200 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-3 px-4 font-bold text-gray-800 shadow-sm bg-gray-50 focus:bg-white transition-colors" required>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-2">Email Akses</label>
                                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="w-full rounded-2xl border-gray-200 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-3 px-4 font-bold text-gray-800 shadow-sm bg-gray-50 focus:bg-white transition-colors" required>
                                </div>
                            </div>

                            <div class="flex justify-end pt-4">
                                <button type="submit" class="bg-[#1A9BD5] hover:bg-blue-600 text-white font-black py-3 px-8 rounded-2xl shadow-md transition-all duration-300 hover:shadow-lg hover:-translate-y-0.5 flex items-center gap-2 text-sm tracking-wide">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                    SIMPAN PROFIL
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden opacity-0 animate-fade-in-up" style="animation-delay: 0.3s;">
                    <div class="p-8 border-b border-gray-100 bg-rose-50/50 flex items-center gap-3">
                        <div class="p-2 bg-white rounded-lg shadow-sm text-rose-500">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                        </div>
                        <h3 class="text-lg font-black text-gray-900 tracking-tight">Ubah Kata Sandi</h3>
                    </div>
                    
                    <div class="p-8">
                        <form method="post" action="{{ route('password.update') }}" class="space-y-6">
                            @csrf
                            @method('put')

                            <div>
                                <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-2">Password Saat Ini</label>
                                <input type="password" name="current_password" class="w-full rounded-2xl border-gray-200 focus:border-rose-500 focus:ring focus:ring-rose-500 focus:ring-opacity-20 py-3 px-4 font-bold text-gray-800 shadow-sm bg-gray-50 focus:bg-white transition-colors">
                                <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2 text-rose-500 text-xs font-bold" />
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-2">Password Baru</label>
                                    <input type="password" name="password" class="w-full rounded-2xl border-gray-200 focus:border-rose-500 focus:ring focus:ring-rose-500 focus:ring-opacity-20 py-3 px-4 font-bold text-gray-800 shadow-sm bg-gray-50 focus:bg-white transition-colors">
                                    <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2 text-rose-500 text-xs font-bold" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-2">Konfirmasi Password Baru</label>
                                    <input type="password" name="password_confirmation" class="w-full rounded-2xl border-gray-200 focus:border-rose-500 focus:ring focus:ring-rose-500 focus:ring-opacity-20 py-3 px-4 font-bold text-gray-800 shadow-sm bg-gray-50 focus:bg-white transition-colors">
                                    <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2 text-rose-500 text-xs font-bold" />
                                </div>
                            </div>

                            <div class="flex justify-end pt-4">
                                <button type="submit" class="bg-gray-800 hover:bg-black text-white font-black py-3 px-8 rounded-2xl shadow-md transition-all duration-300 hover:shadow-lg hover:-translate-y-0.5 flex items-center gap-2 text-sm tracking-wide">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    UPDATE SANDI
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        @if(session('success'))
            Swal.fire({ icon: 'success', title: 'Pembaruan Berhasil!', text: '{{ session('success') }}', timer: 3000, showConfirmButton: false, toast: true, position: 'top-end', customClass: { popup: 'rounded-2xl shadow-lg border border-gray-100' } });
        @endif
        @if(session('status') === 'password-updated')
            Swal.fire({ icon: 'success', title: 'Sandi Diperbarui!', text: 'Kata sandi akun Anda berhasil diganti.', timer: 3000, showConfirmButton: false, toast: true, position: 'top-end', customClass: { popup: 'rounded-2xl shadow-lg border border-gray-100' } });
        @endif
    </script>
</x-app-layout>