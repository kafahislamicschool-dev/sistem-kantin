<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Setoran - {{ $supplier->name }}</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 20px;
            font-size: 12px;
        }
        .container {
            max-width: 80mm; /* Ukuran standar kertas struk thermal */
            margin: 0 auto;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        .mb-2 { margin-bottom: 8px; }
        .mt-2 { margin-top: 8px; }
        .divider {
            border-top: 1px dashed #000;
            margin: 10px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 4px 0;
            vertical-align: top;
        }
        .print-btn {
            display: block;
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            background: #1A9BD5;
            color: white;
            text-align: center;
            text-decoration: none;
            font-family: Arial, sans-serif;
            font-weight: bold;
            border-radius: 5px;
            cursor: pointer;
            border: none;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
        }
    </style>
</head>
<body onload="window.print()">

    <div class="container">
        <button onclick="window.print()" class="print-btn no-print">Cetak Struk Sekarang</button>

        <div class="text-center mb-2">
            <h2 style="margin: 0;">SMART KANTIN</h2>
            <p style="margin: 5px 0 0 0;">Bukti Setoran Supplier</p>
        </div>
        
        <div class="divider"></div>

        <table style="width: 100%;">
            <tr>
                <td class="text-left font-bold" style="width: 35%;">Supplier</td>
                <td class="text-left">: {{ $supplier->name }}</td>
            </tr>
            <tr>
                <td class="text-left font-bold">Periode</td>
                <td class="text-left">: {{ $startDate->format('d/m/y') }} - {{ $endDate->format('d/m/y') }}</td>
            </tr>
            <tr>
                <td class="text-left font-bold">Dicetak</td>
                <td class="text-left">: {{ \Carbon\Carbon::now()->format('d/m/y H:i') }}</td>
            </tr>
        </table>

        <div class="divider"></div>

        {{-- Stempel status: tanpa ini, struk lama dan struk baru terlihat sama
             padahal yang satu sudah dibayar dan yang satu belum. --}}
        <div class="text-center" style="margin: 10px 0; padding: 8px; border: 2px solid #000;">
            <div style="font-size: 15px; font-weight: bold; letter-spacing: 2px;">
                {{ $totalBelumDibayar <= 0 ? 'LUNAS' : 'BELUM LUNAS' }}
            </div>
            @if($totalBelumDibayar > 0)
                <div style="font-size: 11px; margin-top: 3px;">
                    Sisa: Rp {{ number_format($totalBelumDibayar, 0, ',', '.') }}
                </div>
            @endif
        </div>

        <div class="divider"></div>

        <table>
            @forelse ($products as $prod)
                <tr>
                    <td colspan="3" class="text-left font-bold">{{ $prod['name'] }}</td>
                </tr>
                <tr>
                    <td class="text-left" style="width: 15%;">{{ $prod['qty'] }}x</td>
                    <td class="text-left">@ Rp {{ number_format($prod['qty'] > 0 ? $prod['setoran'] / $prod['qty'] : 0, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($prod['setoran'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center">Tidak ada data penjualan.</td>
                </tr>
            @endforelse
        </table>

        <div class="divider"></div>

        <table>
            <tr>
                <td class="text-left font-bold" style="font-size: 14px;">TOTAL QTY</td>
                <td class="text-right font-bold" style="font-size: 14px;">{{ $totalQty }} Item</td>
            </tr>
            <tr>
                <td class="text-left font-bold" style="font-size: 16px; padding-top: 10px;">TOTAL SETOR</td>
                <td class="text-right font-bold" style="font-size: 16px; padding-top: 10px;">Rp {{ number_format($totalSetoran, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="text-left">Sudah Dibayar</td>
                <td class="text-right">Rp {{ number_format($totalSudahDibayar, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="text-left font-bold">Masih Kurang</td>
                <td class="text-right font-bold">Rp {{ number_format($totalBelumDibayar, 0, ',', '.') }}</td>
            </tr>
        </table>

        @if($settlements->isNotEmpty())
            <div class="divider"></div>
            <div class="font-bold" style="margin-bottom: 4px;">Riwayat Pembayaran</div>
            @foreach($settlements as $s)
                <div style="font-size: 10px; margin-bottom: 4px;">
                    {{ $s->settled_at ? $s->settled_at->format('d/m/y H:i') : '-' }}
                    &middot; Rp {{ number_format((float) $s->amount, 0, ',', '.') }}
                    &middot; {{ $s->settled_by_name ?: 'Admin' }}
                    @if($s->note)
                        <br><span style="font-size: 9px;">{{ $s->note }}</span>
                    @endif
                </div>
            @endforeach
        @endif

        <div class="divider"></div>

        <div class="text-center mt-2">
            <p style="margin: 0;">Terima Kasih</p>
            <p style="margin: 5px 0 0 0; font-size: 10px;">-- Kasir SmartKantin --</p>
        </div>
    </div>

</body>
</html>