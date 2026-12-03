@php
    // Dibungkus rescue(): halaman error tidak boleh ikut error (misalnya sesi belum aktif).
    $user = rescue(fn () => auth()->user(), null, false);

    $homeUrl = $user
        ? route(\App\Models\User::DASHBOARD_ROUTES[$user->role] ?? 'login')
        : route('login');

    $homeLabel = $user ? 'Kembali ke Dashboard' : 'Ke Halaman Login';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · @yield('title') | BakeChain</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #f5f7fa;
            color: #202938;
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
        }

        .card {
            width: 100%;
            max-width: 520px;
            padding: 40px 36px;
            border: 1px solid #e6e9ef;
            border-radius: 22px;
            background: #fff;
            text-align: center;
            box-shadow: 0 12px 35px rgba(24, 34, 48, .06);
        }

        .brand { margin-bottom: 26px; color: #a91d2a; font-size: 22px; font-weight: 800; letter-spacing: -.5px; }
        .brand span { color: #d98790; }
        .code { color: #a91d2a; font-size: 64px; font-weight: 800; line-height: 1; letter-spacing: -2px; }
        h1 { margin: 14px 0 10px; font-size: 22px; font-weight: 800; }
        .message { color: #667085; font-size: 14px; }

        .reference {
            margin-top: 22px;
            padding: 12px 14px;
            border-radius: 12px;
            background: #f8f9fb;
            color: #667085;
            font-size: 12px;
            overflow-wrap: anywhere;
        }
        .reference strong { color: #202938; }

        .actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-top: 28px; }

        .btn {
            display: inline-block;
            padding: 12px 20px;
            border: 1px solid #a91d2a;
            border-radius: 12px;
            background: #a91d2a;
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
        }
        .btn:hover { background: #8f1824; }
        .btn-light { background: #fff; color: #a91d2a; }
        .btn-light:hover { background: #fff1f2; }
    </style>
</head>
<body>
    <main class="card">
        <div class="brand">BakeChain<span>.</span></div>

        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p class="message">@yield('message')</p>

        @yield('detail')

        <div class="actions">
            <a class="btn" href="{{ $homeUrl }}">{{ $homeLabel }}</a>

            @hasSection('retry')
                <a class="btn btn-light" href="{{ url()->previous() }}">Coba lagi</a>
            @endif
        </div>
    </main>
</body>
</html>