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
        iframe { width:100%; min-height:640px; border:0; border-radius:.75rem; }
    </style>
</head>
<body>
    <div class="wrap">
        <p class="note">Order: {{ $paymentId }} — pilih channel pembayaran di bawah.</p>
        <div class="card">
            <iframe id="sgoplus-iframe"
                sandbox="allow-same-origin allow-scripts allow-top-navigation allow-forms"
                src="" scrolling="no" frameborder="0"></iframe>
        </div>
        <noscript>
            <p class="note">JavaScript tidak aktif. Pembayaran online membutuhkan JavaScript.</p>
        </noscript>
    </div>
    <script type="text/javascript" src="{{ $jsUrl }}"></script>
    <script type="text/javascript">
        window.onload = function () {
            var data = {
                key: {{ json_encode($key) }},
                paymentId: {{ json_encode($paymentId) }},
                backUrl: {{ json_encode($backUrl) }}
            };
            var sgoPlusIframe = document.getElementById("sgoplus-iframe");
            if (sgoPlusIframe !== null) sgoPlusIframe.src = SGOSignature.getIframeURL(data);
            SGOSignature.receiveForm();
        };
    </script>
</body>
</html>
