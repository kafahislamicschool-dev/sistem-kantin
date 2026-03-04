<!DOCTYPE html>
<title>Print Struk</title>
<style>
    body { width: 58mm; font-family: monospace; font-size: 12px; }
    .center { text-align: center; }
    hr { border-top: 1px dashed black; }
</style>
<body onload="window.print(); setTimeout(() => { window.close(); }, 1000);">
    <div class="center">
        <strong>KANTIN SEKOLAH</strong><br>
        {{ $transaction->invoice_code }}
    </div>
    <hr>
    Nama: {{ $transaction->student->name }}<br>
    Tgl : {{ $transaction->created_at->format('d/m/y H:i') }}
    <hr>
    @foreach($transaction->items as $item)
        {{ $item->qty }}x {{ $item->product->name }} <br>
        @ {{ number_format($item->price_at_transaction) }} = {{ number_format($item->qty * $item->price_at_transaction) }}<br>
    @endforeach
    <hr>
    <strong>TOTAL: Rp {{ number_format($transaction->total_amount) }}</strong><br>
    Sisa Saldo: Rp {{ number_format($transaction->student->wallet_balance) }}
    <hr>
    <div class="center">Terima Kasih</div>
</body>