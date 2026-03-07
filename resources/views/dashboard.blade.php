<x-app-layout>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="p-2 bg-[#1A9BD5] rounded-xl text-white shadow-md">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                </div>
                <div>
                    <h2 class="font-black text-xl text-gray-800 tracking-tight">Pusat Komando</h2>
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-0.5">Statistik Hari Ini & Aktivitas Sistem</p>
                </div>
            </div>
            
            <div class="hidden sm:flex items-center gap-2 px-4 py-2 bg-blue-50 border border-blue-100 rounded-xl text-blue-600 font-bold text-xs shadow-sm">
                <span class="relative flex h-3 w-3">
                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                  <span class="relative inline-flex rounded-full h-3 w-3 bg-[#1A9BD5]"></span>
                </span>
                Data Real-Time
            </div>
        </div>
    </x-slot>

    <style>
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in-up { animation: fadeInUp 0.4s ease-out forwards; }
        
        /* Desain Garis Timeline */
        .timeline-line::before {
            content: ''; position: absolute; left: 0.75rem; top: 0; bottom: 0;
            width: 2px; background: #f1f5f9; z-index: 0;
        }
    </style>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="w-full px-4 sm:px-6 lg:px-8 max-w-full">
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden opacity-0 animate-fade-in-up hover:shadow-lg transition-all duration-300" style="animation-delay: 0.1s;">
                    <div class="p-6 bg-gradient-to-br from-indigo-50 to-white">
                        <div class="flex justify-between items-start mb-4">
                            <div class="p-2 bg-indigo-100 text-indigo-600 rounded-xl">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                            </div>
                            <span class="text-[10px] font-black uppercase tracking-widest text-indigo-400">Barang Sekolah</span>
                        </div>
                        <h3 class="text-2xl font-black text-gray-800 tracking-tight">Rp {{ number_format($schoolOwnProductNetProfit, 0, ',', '.') }}</h3>
                        <p class="text-xs font-bold text-gray-500 mt-1">Laba Bersih Hari Ini</p>
                    </div>
                    <div class="px-6 py-4 bg-gray-50/50 border-t border-gray-100 space-y-2 text-xs font-bold text-gray-500">
                        <div class="flex justify-between"><span>Omzet:</span> <span class="text-gray-900">Rp {{ number_format($schoolOwnProductSales, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between"><span>Modal (HPP):</span> <span class="text-rose-500">-Rp {{ number_format($schoolOwnProductCapital, 0, ',', '.') }}</span></div>
                    </div>
                </div>

                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden opacity-0 animate-fade-in-up hover:shadow-lg transition-all duration-300" style="animation-delay: 0.2s;">
                    <div class="p-6 bg-gradient-to-br from-amber-50 to-white">
                        <div class="flex justify-between items-start mb-4">
                            <div class="p-2 bg-amber-100 text-amber-600 rounded-xl">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                            </div>
                            <span class="text-[10px] font-black uppercase tracking-widest text-amber-500">Titipan Supplier</span>
                        </div>
                        <h3 class="text-2xl font-black text-gray-800 tracking-tight">Rp {{ number_format($schoolProfitFromConsignment, 0, ',', '.') }}</h3>
                        <p class="text-xs font-bold text-gray-500 mt-1">Komisi / Fee Sekolah</p>
                    </div>
                    <div class="px-6 py-4 bg-gray-50/50 border-t border-gray-100 space-y-2 text-xs font-bold text-gray-500">
                        <div class="flex justify-between"><span>Penjualan:</span> <span class="text-gray-900">Rp {{ number_format($consignmentSales, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between"><span>Wajib Setor:</span> <span class="text-rose-500">-Rp {{ number_format($totalToSupplier, 0, ',', '.') }}</span></div>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-[#1A9BD5] to-blue-800 rounded-3xl shadow-xl overflow-hidden relative group opacity-0 animate-fade-in-up" style="animation-delay: 0.3s;">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-white opacity-10 rounded-full blur-2xl transform translate-x-10 -translate-y-10 group-hover:scale-110 transition-transform duration-700"></div>
                    <div class="p-6 relative z-10">
                        <div class="flex justify-between items-start mb-4">
                            <div class="p-2 bg-white/20 text-white rounded-xl backdrop-blur-sm">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </div>
                            <span class="text-[10px] font-black uppercase tracking-widest text-blue-200">Uang Laci Kasir Fisik</span>
                        </div>
                        <h3 class="text-4xl font-black text-white tracking-tighter mb-1">Rp {{ number_format($todayIncome, 0, ',', '.') }}</h3>
                        <p class="text-xs font-bold text-blue-100 flex items-center gap-1.5">
                            Total Keuntungan Bersih: <span class="text-yellow-300 text-sm tracking-wide">Rp {{ number_format($netSchoolProfit, 0, ',', '.') }}</span>
                        </p>
                    </div>
                </div>

            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                
                <div class="lg:col-span-2 bg-white rounded-3xl shadow-sm border border-gray-100 p-6 opacity-0 animate-fade-in-up" style="animation-delay: 0.4s;">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
                        <div>
                            <h3 class="text-lg font-black text-gray-900 tracking-tight">Tren Pemasukan Kantin</h3>
                            <p class="text-xs font-bold text-gray-400">Statistik transaksi sukses berdasarkan waktu</p>
                        </div>
                        
                        <div class="flex bg-gray-100 p-1 rounded-xl">
                            <button id="btnWeekly" onclick="updateChart('weekly')" class="px-4 py-1.5 text-xs font-black rounded-lg bg-white text-[#1A9BD5] shadow-sm transition-all">7 Hari Terakhir</button>
                            <button id="btnYearly" onclick="updateChart('yearly')" class="px-4 py-1.5 text-xs font-black rounded-lg text-gray-500 hover:text-gray-800 transition-all">Tahun Ini</button>
                        </div>
                    </div>
                    
                    <div id="salesChart" class="w-full h-80"></div>
                </div>

                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 opacity-0 animate-fade-in-up flex flex-col" style="animation-delay: 0.5s;">
                    <div class="flex items-center gap-2 mb-6">
                        <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
                        <h3 class="text-lg font-black text-gray-900 tracking-tight">Log Aktivitas Live</h3>
                    </div>

                    <div class="relative timeline-line flex-1 overflow-y-auto pr-2" style="max-height: 320px;">
                        @forelse($recentActivities as $act)
                            <div class="relative pl-8 mb-6 group">
                                @if($act['type'] == 'transaction')
                                    <div class="absolute left-0 top-1 w-6 h-6 rounded-full bg-emerald-100 border-4 border-white flex items-center justify-center z-10 group-hover:scale-110 transition-transform">
                                        <div class="w-2 h-2 bg-emerald-500 rounded-full"></div>
                                    </div>
                                @elseif($act['type'] == 'topup')
                                    <div class="absolute left-0 top-1 w-6 h-6 rounded-full bg-blue-100 border-4 border-white flex items-center justify-center z-10 group-hover:scale-110 transition-transform">
                                        <div class="w-2 h-2 bg-blue-500 rounded-full"></div>
                                    </div>
                                @else
                                    <div class="absolute left-0 top-1 w-6 h-6 rounded-full bg-purple-100 border-4 border-white flex items-center justify-center z-10 group-hover:scale-110 transition-transform">
                                        <div class="w-2 h-2 bg-purple-500 rounded-full"></div>
                                    </div>
                                @endif

                                <div>
                                    <div class="flex justify-between items-end mb-0.5">
                                        <h4 class="text-sm font-black text-gray-800">{{ $act['title'] }}</h4>
                                        <span class="text-[10px] font-bold text-gray-400">{{ $act['time_human'] }}</span>
                                    </div>
                                    <p class="text-xs text-gray-500 font-medium leading-relaxed">{{ $act['desc'] }}</p>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-gray-400 py-10 font-bold text-xs">Belum ada aktivitas di sistem hari ini.</div>
                        @endforelse
                    </div>
                </div>

            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                <div class="bg-white shadow-sm rounded-3xl p-6 border border-gray-100 opacity-0 animate-fade-in-up" style="animation-delay: 0.6s;">
                    <h3 class="text-lg font-black text-gray-900 tracking-tight mb-5 flex items-center gap-2">
                        🔥 Produk Terlaris Hari Ini
                    </h3>
                    <div class="space-y-3">
                        @forelse($topProducts as $top)
                        <div class="flex items-center justify-between p-4 bg-gray-50 hover:bg-blue-50/50 rounded-2xl border border-transparent hover:border-blue-100 transition-colors group">
                            <div class="flex items-center gap-4">
                                <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-white text-gray-400 font-black text-sm shadow-sm group-hover:text-[#1A9BD5] transition-colors">
                                    #{{ $loop->iteration }}
                                </div>
                                <div>
                                    <p class="font-black text-gray-800 text-sm">{{ $top->product->name }}</p>
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-0.5">{{ $top->product->type == 'own_stock' ? 'Milik Sekolah' : 'Titipan Supplier' }}</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="font-black text-[#1A9BD5] text-lg leading-none">{{ $top->total_qty }}<span class="text-xs ml-0.5">x</span></p>
                                <p class="text-[10px] text-gray-400 uppercase font-bold tracking-widest">Terjual</p>
                            </div>
                        </div>
                        @empty
                            <p class="text-center text-gray-400 py-8 font-bold text-xs">Belum ada data penjualan hari ini.</p>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white shadow-sm rounded-3xl p-6 border border-rose-100 opacity-0 animate-fade-in-up" style="animation-delay: 0.7s;">
                    <h3 class="text-lg font-black text-rose-600 tracking-tight mb-5 flex items-center gap-2">
                        ⚠️ Peringatan Stok Kritis
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-rose-50/50 rounded-t-xl">
                                <tr>
                                    <th class="px-4 py-3 text-left text-[10px] font-black text-rose-400 uppercase tracking-widest rounded-tl-xl">Barang di Gudang</th>
                                    <th class="px-4 py-3 text-center text-[10px] font-black text-rose-400 uppercase tracking-widest">Sisa</th>
                                    <th class="px-4 py-3 text-right text-[10px] font-black text-rose-400 uppercase tracking-widest rounded-tr-xl">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @forelse($lowStockProducts as $low)
                                <tr class="hover:bg-rose-50/30 transition-colors">
                                    <td class="px-4 py-4 whitespace-nowrap text-sm font-bold text-gray-800">{{ $low->name }}</td>
                                    <td class="px-4 py-4 whitespace-nowrap text-center">
                                        <span class="px-3 py-1 rounded-lg text-xs font-black shadow-sm {{ $low->stock <= 2 ? 'bg-rose-500 text-white' : 'bg-orange-100 text-orange-700' }}">
                                            {{ $low->stock }} Pcs
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-right">
                                        <a href="{{ route('products.edit', $low->id) }}" class="inline-flex items-center gap-1 text-rose-600 hover:text-rose-800 text-xs font-black uppercase tracking-widest bg-rose-50 hover:bg-rose-100 px-3 py-1.5 rounded-lg transition-colors">
                                            Restok
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-10 text-center">
                                        <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-emerald-50 text-emerald-500 mb-2 shadow-sm">
                                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                        </div>
                                        <p class="text-gray-500 font-bold text-xs">Semua stok barang di gudang aman.</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Tarik data dari Controller (JSON)
            const rawChartData = {!! $chartData !!};
            
            // Konfigurasi Default Grafik (Premium Style)
            const options = {
                chart: {
                    type: 'area',
                    height: 320,
                    fontFamily: 'inherit',
                    toolbar: { show: false },
                    zoom: { enabled: false },
                    animations: {
                        enabled: true,
                        easing: 'easeinout',
                        speed: 800,
                        animateGradually: { enabled: true, delay: 150 },
                        dynamicAnimation: { enabled: true, speed: 350 }
                    }
                },
                series: [{ name: 'Pemasukan', data: rawChartData.weekly.data }],
                xaxis: { 
                    categories: rawChartData.weekly.labels,
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                    labels: { style: { colors: '#94a3b8', fontWeight: 700 } }
                },
                yaxis: {
                    labels: {
                        style: { colors: '#94a3b8', fontWeight: 700 },
                        formatter: function (value) { return "Rp " + value.toLocaleString("id-ID"); }
                    }
                },
                dataLabels: { enabled: false },
                stroke: { curve: 'smooth', width: 3, colors: ['#1A9BD5'] },
                fill: {
                    type: 'gradient',
                    gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.05, stops: [0, 90, 100], colorStops: [{ offset: 0, color: '#1A9BD5', opacity: 0.4 }, { offset: 100, color: '#1A9BD5', opacity: 0.01 }] }
                },
                tooltip: {
                    theme: 'light',
                    y: { formatter: function (val) { return "Rp " + val.toLocaleString("id-ID"); } }
                },
                grid: { borderColor: '#f1f5f9', strokeDashArray: 4, yaxis: { lines: { show: true } } }
            };

            // Render Grafik
            const chart = new ApexCharts(document.querySelector("#salesChart"), options);
            chart.render();

            // Fungsi Toggle Filter (Weekly vs Yearly)
            window.updateChart = function(type) {
                const btnWeekly = document.getElementById('btnWeekly');
                const btnYearly = document.getElementById('btnYearly');

                if (type === 'weekly') {
                    btnWeekly.className = 'px-4 py-1.5 text-xs font-black rounded-lg bg-white text-[#1A9BD5] shadow-sm transition-all';
                    btnYearly.className = 'px-4 py-1.5 text-xs font-black rounded-lg text-gray-500 hover:text-gray-800 transition-all';
                    chart.updateSeries([{ data: rawChartData.weekly.data }]);
                    chart.updateOptions({ xaxis: { categories: rawChartData.weekly.labels } });
                } else {
                    btnYearly.className = 'px-4 py-1.5 text-xs font-black rounded-lg bg-white text-[#1A9BD5] shadow-sm transition-all';
                    btnWeekly.className = 'px-4 py-1.5 text-xs font-black rounded-lg text-gray-500 hover:text-gray-800 transition-all';
                    chart.updateSeries([{ data: rawChartData.yearly.data }]);
                    chart.updateOptions({ xaxis: { categories: rawChartData.yearly.labels } });
                }
            }
        });
    </script>
</x-app-layout>