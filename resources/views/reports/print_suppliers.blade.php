<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Keuntungan Semua Supplier</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #333; margin: 0; padding: 20px; font-size: 12px; }
        .container { max-width: 1000px; margin: 0 auto; padding: 20px; background: #fff; border: 1px solid #ddd; }
        .header { text-align: center; margin-bottom: 24px; border-bottom: 2px solid #1A9BD5; padding-bottom: 10px; }
        .header h2 { margin: 0; color: #1A9BD5; font-size: 22px; text-transform: uppercase; }
        .header p { margin: 5px 0 0 0; color: #666; }
        .info-table { width: 100%; margin-bottom: 18px; }
        .info-table td { padding: 3px 0; font-size: 13px; }
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .data-table th, .data-table td { border: 1px solid #ddd; padding: 7px 8px; text-align: left; }
        .data-table th { background-color: #f8f9fa; font-weight: bold; color: #555; text-transform: uppercase; font-size: 10px; letter-spacing: .3px; }
        .data-table td.number { text-align: right; font-family: monospace; font-size: 12px; }
        .data-table td.center { text-align: center; }
        .sup-row td { background: #eef7fb; font-weight: bold; color: #146c94; }
        .prod-row td:first-child { padding-left: 22px; color: #555; }
        .sub-row td { background: #fafafa; font-weight: bold; }
        .grand-row td { background: #e8f4f8; font-weight: bold; font-size: 13px; color: #1A9BD5; border-top: 2px solid #1A9BD5; }
        .badge { display: inline-block; padding: 1px 7px; border-radius: 4px; font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: .3px; }
        .badge-paid { background: #e6f7ec; color: #1a7f38; border: 1px solid #b7e4c7; }
        .badge-partial { background: #fff6e5; color: #a5680b; border: 1px solid #f3ddb0; }
        .badge-unpaid { background: #fdeaec; color: #b02a37; border: 1px solid #f5c2c7; }
        .section-title { font-size: 12px; font-weight: bold; color: #1A9BD5; text-transform: uppercase; letter-spacing: .5px; margin: 22px 0 8px 0; }
        .summary-box { width: 380px; margin-left: auto; border: 1px solid #ddd; border-radius: 6px; overflow: hidden; }
        .summary-row { display: flex; justify-content: space-between; padding: 8px 10px; border-bottom: 1px solid #eee; }
        .summary-row:last-child { border-bottom: none; }
        .summary-row.total { background-color: #e8f4f8; font-weight: bold; font-size: 14px; color: #1A9BD5; }
        .muted { color: #888; }
        .print-btn { display: block; width: 100%; padding: 14px; background: #1A9BD5; color: white; text-align: center; text-decoration: none; font-weight: bold; border-radius: 5px; cursor: pointer; border: none; margin-bottom: 20px; font-size: 15px; }
        .footnote { font-size: 10px; color: #999; margin-top: 8px; }
        @media print {
            .no-print { display: none !important; }
            .container { border: none; padding: 0; max-width: none; }
            body { padding: 0; }
            .sup-row td, .grand-row td, .sub-row td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .badge { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="container">
        <button onclick="window.print()" class="print-btn no-print">🖨️ Cetak Rekap Semua Supplier</button>

        <div class="header">
            <h2>Laporan Keuntungan Semua Supplier</h2>
            <p>Rekap Hak Setoran Mitra &amp; Bagian Keuntungan Sekolah</p>
        </div>

        <table class="info-table">
            <tr>
                <td style="width: 150px; font-weight: bold;">Periode Transaksi</td>
                <td>: <strong>{{ $startDate->format('d/m/Y') }} s/d {{ $endDate->format('d/m/Y') }}</strong></td>
                <td style="width: 110px; font-weight: bold;">Tanggal Cetak</td>
                <td>: {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Jumlah Mitra</td>
                <td>: {{ $totals['suppliers'] }} supplier</td>
                <td style="font-weight: bold;">Pencetak</td>
                <td>: Admin Kantin</td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 30%;">Supplier / Produk</th>
                    <th style="text-align: center; width: 9%;">Terjual</th>
                    <th style="text-align: center; width: 9%;">Sisa Stok</th>
                    <th style="text-align: right; width: 11%;">H. Jual</th>
                    <th style="text-align: right; width: 12%;">Hak Supplier</th>
                    <th style="text-align: right; width: 12%;">Laba Sekolah</th>
                    <th style="text-align: center; width: 11%;">Status Bayar</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($suppliers as $supId => $sup)
                    {{-- Baris induk: ringkasan per supplier --}}
                    <tr class="sup-row">
                        <td>{{ $sup['name'] }}</td>
                        <td class="center">{{ $sup['total_qty'] }} unit</td>
                        <td class="center">{{ $sup['stock'] }} unit</td>
                        <td class="number">—</td>
                        <td class="number">Rp {{ number_format($sup['total_setoran'], 0, ',', '.') }}</td>
                        <td class="number">Rp {{ number_format($sup['total_margin'], 0, ',', '.') }}</td>
                        <td class="center">
                            @if($sup['total_setoran'] <= 0)
                                <span class="badge badge-paid">Tidak Ada Tagihan</span>
                            @elseif($sup['unpaid'] <= 0)
                                <span class="badge badge-paid">Lunas</span>
                            @elseif($sup['paid'] > 0)
                                <span class="badge badge-partial">Sebagian</span>
                            @else
                                <span class="badge badge-unpaid">Belum Bayar</span>
                            @endif
                        </td>
                    </tr>

                    {{-- Baris produk: termasuk yang belum terjual --}}
                    @foreach($sup['products'] as $prod)
                        <tr class="prod-row">
                            <td>{{ $prod['name'] }}</td>
                            <td class="center">
                                @if($prod['qty'] > 0)
                                    {{ $prod['qty'] }} unit
                                @else
                                    <span class="muted">0</span>
                                @endif
                            </td>
                            <td class="center {{ $prod['stock'] > 0 ? '' : 'muted' }}">{{ $prod['stock'] }} unit</td>
                            <td class="number">Rp {{ number_format($prod['price_sell'], 0, ',', '.') }}</td>
                            <td class="number">Rp {{ number_format($prod['setoran'], 0, ',', '.') }}</td>
                            <td class="number">Rp {{ number_format($prod['margin'], 0, ',', '.') }}</td>
                            <td class="center muted" style="font-size: 10px;">
                                @if($prod['qty'] <= 0)
                                    Belum terjual
                                @elseif($prod['unpaid'] <= 0)
                                    Lunas
                                @elseif($prod['paid'] > 0)
                                    Sebagian
                                @else
                                    Belum bayar
                                @endif
                            </td>
                        </tr>
                    @endforeach

                    {{-- Sub-total per supplier --}}
                    <tr class="sub-row">
                        <td style="text-align: right;">Sub-total {{ $sup['name'] }}</td>
                        <td class="center">{{ $sup['total_qty'] }} unit</td>
                        <td class="center">{{ $sup['stock'] }} unit</td>
                        <td class="number">—</td>
                        <td class="number">Rp {{ number_format($sup['total_setoran'], 0, ',', '.') }}</td>
                        <td class="number">Rp {{ number_format($sup['total_margin'], 0, ',', '.') }}</td>
                        <td class="center muted" style="font-size: 10px;">
                            @if($sup['unpaid'] > 0)
                                Kurang Rp {{ number_format($sup['unpaid'], 0, ',', '.') }}
                            @elseif($sup['total_setoran'] > 0)
                                Lunas
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 30px; color: #999;">
                            Belum ada produk titipan supplier pada sistem.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if(count($suppliers) > 0)
                <tfoot>
                    <tr class="grand-row">
                        <td>SUB-TOTAL KESELURUHAN SUPPLIER</td>
                        <td class="center">{{ $totals['total_qty'] }} unit</td>
                        <td class="center">{{ $totals['stock'] }} unit</td>
                        <td class="number">—</td>
                        <td class="number">Rp {{ number_format($totals['total_setoran'], 0, ',', '.') }}</td>
                        <td class="number">Rp {{ number_format($totals['total_margin'], 0, ',', '.') }}</td>
                        <td class="center"></td>
                    </tr>
                </tfoot>
            @endif
        </table>

        <div class="section-title">Ringkasan Keuangan Periode</div>
        <div class="summary-box">
            <div class="summary-row">
                <span>Total Barang Titipan Terjual</span>
                <strong>{{ $totals['total_qty'] }} unit</strong>
            </div>
            <div class="summary-row muted">
                <span>Sisa stok titipan saat ini</span>
                <span>{{ $totals['stock'] }} unit</span>
            </div>
            <div class="summary-row">
                <span>Total Omset (Uang Siswa)</span>
                <span>Rp {{ number_format($totals['total_omset'], 0, ',', '.') }}</span>
            </div>
            <div class="summary-row">
                <span>Total Hak Supplier</span>
                <span>Rp {{ number_format($totals['total_setoran'], 0, ',', '.') }}</span>
            </div>
            <div class="summary-row total">
                <span>Total Laba Sekolah dari Titipan</span>
                <span>Rp {{ number_format($totals['total_margin'], 0, ',', '.') }}</span>
            </div>
            <div class="summary-row" style="color: #1a7f38;">
                <span>Sudah Dibayar ke Supplier</span>
                <span>Rp {{ number_format($totals['paid'], 0, ',', '.') }}</span>
            </div>
            <div class="summary-row" style="color: {{ $totals['unpaid'] > 0 ? '#b02a37' : '#1a7f38' }};">
                <span>Masih Harus Dibayar</span>
                <span>Rp {{ number_format($totals['unpaid'], 0, ',', '.') }}</span>
            </div>
        </div>
        <div style="clear: both;"></div>

        <p class="footnote">
            Catatan: "Sisa Stok" adalah jumlah stok produk saat dokumen ini dicetak, bukan stok pada akhir periode laporan.
            Angka "Terjual", "Hak Supplier", dan "Laba Sekolah" hanya menghitung transaksi berstatus sukses pada periode di atas.
            Produk dengan 0 unit terjual tetap ditampilkan agar sisa barang titipan terlihat.
        </p>

        <p style="text-align: center; margin-top: 40px; font-size: 10px; color: #999;">
            -- Dokumen ini adalah Laporan Internal Sekolah dan tidak untuk diberikan kepada Supplier --
        </p>
    </div>
</body>
</html>
