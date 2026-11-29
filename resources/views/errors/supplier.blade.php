<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terjadi Kesalahan</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #f5f7f6; color: #26332d; font-family: Arial, sans-serif; }
        .panel { width: 100%; max-width: 520px; padding: 36px; border: 1px solid #e3e9e5; border-radius: 18px; background: #fff; text-align: center; box-shadow: 0 12px 35px rgba(20, 50, 35, .07); }
        .code { margin: 0 0 12px; color: #c65c42; font-size: 13px; font-weight: 700; letter-spacing: 2px; }
        h1 { margin: 0 0 12px; font-size: 25px; }
        p { color: #66736b; line-height: 1.7; }
        .reference { margin: 22px 0; padding: 12px; border-radius: 9px; background: #f5f7f6; color: #66736b; font-size: 12px; overflow-wrap: anywhere; }
        a { display: inline-block; margin-top: 8px; padding: 12px 20px; border-radius: 9px; background: #246b4b; color: #fff; text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>
    <main class="panel">
        <p class="code">ERROR 500</p>
        <h1>Permintaan belum dapat diproses</h1>
        <p>{{ $message ?? 'Terjadi kendala saat memproses permintaan. Silakan coba kembali.' }}</p>
        @isset($reference)
            <div class="reference">Kode referensi: {{ $reference }}</div>
        @endisset
        <a href="{{ route('supplier.dashboard') }}">Kembali ke Dashboard</a>
    </main>
</body>
</html>
