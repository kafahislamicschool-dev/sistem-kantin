<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Halaman Pembayaran — Kantin Kaffah</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background:#f3f4f6; margin:0; }
        .wrap { max-width: 420px; margin: 2.5rem auto; padding: 0 1rem; }
        .card { background:#fff; border-radius:1.25rem; padding:1.25rem; box-shadow:0 4px 14px rgba(0,0,0,.08); }
        .note { text-align:center; color:#6b7280; font-size:.8rem; margin:0 0 1rem; }
        iframe { width:100%; min-height:720px; border:0; border-radius:.75rem; }
        a.back { display:block; text-align:center; margin-top:1rem; color:#157AE3; font-size:.8rem; }
    </style>
</head>
<body>
    <div class="wrap">
        <p class="note">Order: {{ $paymentId }} — pilih channel pembayaran di bawah.</p>
        <div class="card">
            {{-- Iframe Embed Kit Espay: URL dibangun server-side sesuai algoritma
                 SGOSignature.getIframeURL (signature = SHA1(paymentId + '590' + key)).
                 Ini menghindari kegagalan JS eksternal yang menyebabkan white screen. --}}
            <iframe src="{{ $iframeUrl }}" scrolling="auto" frameborder="0"
                allow="payment; clipboard-write"></iframe>
        </div>
        <a class="back" href="{{ $backUrl }}">← Kembali ke Riwayat Topup</a>
    </div>
</body>
</html>
