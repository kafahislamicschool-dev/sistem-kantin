<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Detail Transaksi
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            
            <div class="bg-white shadow-xl sm:rounded-2xl overflow-hidden border border-gray-100">
                
                <div class="bg-gray-800 p-6 text-white flex justify-between items-center">
                    <div>
                        <div class="text-gray-400 text-xs uppercase tracking-wider mb-1">Invoice Code</div>
                        <div class="text-2xl font-mono font-bold">{{ $transaction->invoice_code }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-green-400 font-bold border border-green-400 px-3 py-1 rounded uppercase text-xs">LUNAS</div>
                        <div class="text-gray-400 text-xs mt-2">{{ $transaction->created_at->format('d F Y, H:i') }}</div>
                    </div>
                </div>

                <div class="p-6 grid grid-cols-2 gap-4 border-b border-gray-100 bg-gray-50">
                    <div>
                        <div class="text-xs text-gray-500 uppercase mb-1">Siswa Pembeli</div>
                        <div class="font-bold text-gray-800">{{ $transaction->student->name }}</div>
                        <div class="text-sm text-gray-600">NIS: {{ $transaction->student->nis }} ({{ $transaction->student->schoolClass->name }})</div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs text-gray-500 uppercase mb-1">Kasir Bertugas</div>
                        <div class="font-bold text-gray-800">{{ $transaction->cashier->name }}</div>
                    </div>
                </div>

                <div class="p-6">
                    <h3 class="font-bold text-gray-800 mb-4">Rincian Item</h3>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-gray-500 border-b border-gray-200">
                                <th class="text-left py-2 font-medium">Produk</th>
                                <th class="text-center py-2 font-medium">Qty</th>
                                <th class="text-right py-2 font-medium">Harga</th>
                                <th class="text-right py-2 font-medium">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($transaction->items as $item)
                            <tr>
                                <td class="py-3 text-gray-800">{{ $item->product->name }}</td>
                                <td class="py-3 text-center text-gray-600">{{ $item->qty }}</td>
                                <td class="py-3 text-right text-gray-600">Rp {{ number_format(\App\Support\ReportMath::unitPrice($item), 0, ',', '.') }}</td>
                                <td class="py-3 text-right font-bold text-gray-800">Rp {{ number_format(\App\Support\ReportMath::lineTotal($item), 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="pt-6 text-right font-bold text-gray-800 text-lg">TOTAL BAYAR</td>
                                <td class="pt-6 text-right font-bold text-primary text-2xl">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="p-6 bg-gray-50 border-t border-gray-100 flex justify-end">
                    <a href="{{ route('transactions.index') }}" class="px-6 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 font-bold hover:bg-gray-50 transition">
                        Kembali ke Laporan
                    </a>
                    </div>

            </div>

        </div>
    </div>
</x-app-layout>