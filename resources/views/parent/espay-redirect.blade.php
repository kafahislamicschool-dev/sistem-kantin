<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Mengarahkan ke Pembayaran — Kantin Kaffah</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background:#f3f4f6; display:flex; align-items:center; justify-content:center; min-height:100vh; margin:0; }
        .card { background:#fff; border-radius:1.25rem; padding:2rem; text-align:center; box-shadow:0 4px 14px rgba(0,0,0,.08); }
        .spinner { width:2.5rem; height:2.5rem; border:3px solid #e5e7eb; border-top-color:#1A9BD5; border-radius:50%; margin:0 auto 1rem; animation:spin 1s linear infinite; }
        @keyframes spin { to { transform:rotate(360deg); } }
        h1 { font-size:1rem; color:#111827; margin:0 0 .25rem; }
        p { font-size:.8rem; color:#6b7280; margin:0 0 1.25rem; }
        button { background:#1A9BD5; color:#fff; border:0; border-radius:.75rem; padding:.6rem 1.25rem; font-weight:700; font-size:.8rem; cursor:pointer; }
    </style>
</head>
<body>
    <div class="card">
        <div class="spinner"></div>
        <h1>Mengarahkan ke halaman pembayaran…</h1>
        <p>Order: {{ $paymentId }}</p>
        <noscript>
            <form method="POST" action="{{ $kitUrl }}/receiving/payment">
                <input type="hidden" name="key" value="{{ $key }}">
                <input type="hidden" name="payment_id" value="{{ $paymentId }}">
                <button type="submit">Lanjut ke Pembayaran</button>
            </form>
        </noscript>
    </div>
    <form id="payForm" method="POST" action="{{ $kitUrl }}/receiving/payment">
        <input type="hidden" name="key" value="{{ $key }}">
        <input type="hidden" name="payment_id" value="{{ $paymentId }}">
    </form>
    <script>
        document.getElementById('payForm').submit();
    </script>
</body>
</html>
