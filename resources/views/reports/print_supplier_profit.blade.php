<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laba Internal - {{ $supplier->name }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #333; margin: 0; padding: 20px; font-size: 13px; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; background: #fff; border: 1px solid #ddd; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #1A9BD5; padding-bottom: 10px; }
        .header h2 { margin: 0; color: #1A9BD5; font-size: 24px; text-transform: uppercase; }
        .header p { margin: 5px 0 0 0; color: #666; }
        .info-table { width: 100%; margin-bottom: 20px; }
        .info-table td { padding: 4px 0; font-size: 14px; }
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .data-table th, .data-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .data-table th { background-color: #f8f9fa; font-weight: bold; color: #555; text-transform: uppercase; font-size: 12px; }
        .data-table td.number { text-align: right; font-family: monospace; font-size: 14px; }
        .data-table tr:nth-child(even) { background-color: #fdfdfd; }
        .summary-box { float: right; width: 300px; border: 1px solid #ddd; border-radius: 8px; overflow: hidden; }
        .summary-row { display: flex; justify-content: space-between; padding: 10px; border-bottom: 1px solid #ddd; }
        .summary-row.total { background-color: #e8f4f8; font-weight: bold; font-size: 16px; color: #1A9BD5; border-bottom: none; }
        .clear { clear: both; }
        .print-btn { display: block; width: 100%; padding: 15px; background: #1A9BD5; color: white; text-align: center; text-decoration: none; font-weight: bold; border-radius: 5px; cursor: pointer; border: none; margin-bottom: 20px; font-size: 16px; }
        @media print { .no-print { display: none !important; } .container { border: none; padding: 0; } }
    </style>
</head>
<body>
    <div class="container">
        <button onclick="window.print()" class="print-btn no-print">🖨️ Cetak Laporan Internal Ini</button>

        <div class="header">
            <h2>LAPORAN LABA KANTIN SEKOLAH</h2>
            <p>Rincian Pendapatan Internal dari Produk Mitra Supplier</p>
        </div>

        <table class="info-table">
            <tr>
                <td style="width: 150px; font-weight: bold;">Nama Supplier</td>
                <td>: <strong>{{ $supplier->name }}</strong></td>
                <td style="width: 100px; font-weight: bold;">Tanggal Cetak</td>
                <td>: {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Periode Transaksi</td>
                <td>: {{ $startDate->format('d/m/Y') }} s/d {{ $endDate->format('d/m/Y') }}</td>
                <td style="font-weight: bold;">Pencetak</td>
                <td>: Admin Kantin</td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Nama Produk</th>
                    <th style="text-align: center;">Terjual</th>
                    <th style="text-align: right;">H. Modal</th>
                    <th style="text-align: right;">H. Jual</th>
                    <th style="text-align: right;">Untung / Item</th>
                    <th style="text-align: right; background: #e8f4f8;">Total Keuntungan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $prod)
                    @php
                        $qty = (int) ($prod['qty'] ?? 0);
                        $setoran = (float) ($prod['setoran'] ?? 0);
                        $omset = (float) ($prod['omset'] ?? 0);
                        $margin = (float) ($prod['margin'] ?? 0);
                        $modalPerItem = $qty > 0 ? $setoran / $qty : 0;
                        $jualPerItem = $qty > 0 ? $omset / $qty : 0;
                        $marginPerItem = $qty > 0 ? $margin / $qty : 0;
                    @endphp
                    <tr>
                        <td style="font-weight: bold; color: #333;">{{ $prod['name'] }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $qty }}</td>
                        <td class="number text-gray-500">Rp {{ number_format($modalPerItem, 0, ',', '.') }}</td>
                        <td class="number">Rp {{ number_format($jualPerItem, 0, ',', '.') }}</td>
                        <td class="number" style="color: #28a745;">+ Rp {{ number_format($marginPerItem, 0, ',', '.') }}</td>
                        <td class="number" style="background: #e8f4f8; font-weight: bold; color: #1A9BD5;">Rp {{ number_format($margin, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 30px; color: #999;">Belum ada data penjualan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="summary-box">
            <div class="summary-row">
                <span>Total Barang Terjual</span>
                <strong>{{ $totalQty }} Item</strong>
            </div>
            <div class="summary-row text-gray-500">
                <span>Total Modal (Hak Supplier)</span>
                <span>Rp {{ number_format($totalModal, 0, ',', '.') }}</span>
            </div>
            <div class="summary-row">
                <span>Total Omset (Uang Siswa)</span>
                <span>Rp {{ number_format($totalOmset, 0, ',', '.') }}</span>
            </div>
            <div class="summary-row total">
                <span>Laba Bersih Sekolah</span>
                <span>Rp {{ number_format($totalLaba, 0, ',', '.') }}</span>
            </div>
            <div class="summary-row text-gray-500">
                <span>Sudah Dibayar ke Supplier</span>
                <span>Rp {{ number_format($totalPaid ?? 0, 0, ',', '.') }}</span>
            </div>
            <div class="summary-row">
                <span>Masih Kurang</span>
                <span>Rp {{ number_format($totalUnpaid ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="clear"></div>
        
        <p style="text-align: center; margin-top: 50px; font-size: 11px; color: #999;">-- Dokumen ini adalah Laporan Internal Sekolah dan tidak untuk diberikan kepada Supplier --</p>
    </div>
</body>
</html>