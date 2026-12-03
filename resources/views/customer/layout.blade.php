<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Customer') | BakeChain</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bakechain-ui.css') }}">

    <style>
        :root {
            --primary: #a91d2a;
            --primary-dark: #8c1420;
            --text: #202938;
            --muted: #667085;
            --background: #f5f7fa;
            --surface: #ffffff;
            --border: #e6e9ef;
            --soft-primary: #fff1f2;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        [hidden] { display: none !important; }

        body {
            min-height: 100vh;
            background: var(--background);
            color: var(--text);
            font-size: 15px;
            line-height: 1.6;
        }

        /* ===== Header (dipakai semua halaman Customer) ===== */
        .site-header {
            position: relative;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 14px 5%;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
        }

        .site-brand {
            color: var(--primary);
            font-size: 21px;
            font-weight: 800;
            text-decoration: none;
            white-space: nowrap;
        }

        .site-nav { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }

        .site-nav a {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            border-radius: 10px;
            color: #554747;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: background .2s, color .2s;
        }

        .site-nav a:hover,
        .site-nav a.active { background: var(--soft-primary); color: var(--primary); }

        .cart-count {
            min-width: 20px;
            padding: 0 6px;
            border-radius: 999px;
            background: var(--primary);
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            line-height: 20px;
            text-align: center;
        }

        .site-logout-form { margin-left: 8px; }

        .site-logout {
            padding: 9px 16px;
            border: 1px solid var(--primary);
            border-radius: 10px;
            background: var(--primary);
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: background .2s;
        }
        .site-logout:hover { background: var(--primary-dark); }

        .customer-menu-toggle {
            display: none;
            width: 42px;
            height: 42px;
            border: 0;
            border-radius: 10px;
            background: var(--primary);
            color: #fff;
            font-size: 22px;
            cursor: pointer;
        }

        /* ===== Isi halaman ===== */
        .page-container { width: 90%; max-width: 1200px; margin: 30px auto; }
        .page-heading { margin-bottom: 22px; }
        .page-heading h1 { font-size: clamp(23px, 2vw, 32px); font-weight: 800; letter-spacing: -.6px; line-height: 1.3; }
        .page-heading p { margin-top: 6px; color: var(--muted); font-size: 14px; }

        .site-footer { margin-top: 30px; padding: 25px 20px; color: var(--muted); text-align: center; font-size: 13px; }

        /* ===== Komponen bersama (awalan c- agar tidak bentrok dengan bakechain-ui.css) ===== */
        .c-alert { margin-bottom: 18px; padding: 14px 16px; border-radius: 12px; font-size: 14px; }
        .c-alert ul { margin-left: 18px; }
        .c-alert-success { background: #ecfdf3; border: 1px solid #abefc6; color: #067647; }
        .c-alert-error { background: #fef3f2; border: 1px solid #fecdca; color: #b42318; }

        .c-card {
            margin-bottom: 20px;
            padding: 24px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: 0 5px 20px rgba(24, 34, 48, .03);
        }
        .c-card h2 { margin-bottom: 18px; font-size: 17px; font-weight: 700; }

        .c-muted { color: var(--muted); font-size: 13px; line-height: 1.7; }
        .c-price { color: var(--primary); font-weight: 800; }

        .c-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 18px;
            border: 1px solid var(--primary);
            border-radius: 12px;
            background: var(--primary);
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            transition: background .2s;
        }
        .c-btn:hover { background: var(--primary-dark); }
        .c-btn-light { background: var(--soft-primary); border-color: #f3d3d6; color: var(--primary); }
        .c-btn-light:hover { background: #ffe1e5; }
        .c-btn-danger { background: #fef3f2; border-color: #fecdca; color: #b42318; }
        .c-btn-danger:hover { background: #fee4e2; }
        .c-btn-block { width: 100%; }

        .c-back {
            display: inline-flex;
            margin-bottom: 20px;
            color: var(--primary);
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
        }
        .c-back:hover { text-decoration: underline; }

        .c-field label { display: block; margin-bottom: 8px; font-size: 14px; font-weight: 700; }
        .c-field input {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: var(--surface);
            font-size: 14px;
        }
        .c-field input:focus { outline: 0; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(169, 29, 42, .1); }
        .c-hint { margin-top: 8px; color: var(--muted); font-size: 13px; line-height: 1.7; }

        .c-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 999px;
            background: #fff7e6;
            color: #9a6700;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }
        .c-badge.st-diproses,
        .c-badge.st-siap_diambil { background: #eff6ff; color: #1d4ed8; }
        .c-badge.st-selesai { background: #ecfdf3; color: #027a48; }
        .c-badge.st-dibatalkan { background: #fef3f2; color: #b42318; }

        .c-empty { padding: 40px 16px; text-align: center; }
        .c-empty h3 { margin-bottom: 8px; font-size: 19px; }
        .c-empty .c-btn { margin-top: 18px; }

        .c-table-wrap { overflow-x: auto; }
        .c-table { width: 100%; min-width: 520px; border-collapse: collapse; font-size: 14px; text-align: left; }
        .c-table th { background: #f8f9fb; color: var(--muted); font-size: 12px; white-space: nowrap; }
        .c-table td, .c-table th { border-bottom: 1px solid #edf0f4; }
        .c-num { text-align: right !important; white-space: nowrap; }

        @media (max-width: 760px) {
            .customer-menu-toggle { display: block; order: 3; }

            .site-nav {
                position: absolute;
                z-index: 100;
                top: 100%;
                right: 0;
                left: 0;
                display: none;
                flex-direction: column;
                align-items: stretch;
                gap: 2px;
                padding: 12px 5% 16px;
                background: var(--surface);
                border-bottom: 1px solid var(--border);
                box-shadow: 0 12px 24px rgba(0, 0, 0, .05);
            }
            .site-nav.open { display: flex; }
            .site-nav a { padding: 12px; }
            .site-logout-form { margin: 8px 0 0; }
            .site-logout { width: 100%; padding: 12px; }
            .page-container { width: 92%; margin: 22px auto; }
        }
    </style>

    @stack('styles')
</head>

<body>
    @php $cartCount = count(session('cart', [])); @endphp

    <header class="site-header">
        <a href="{{ route('customer.dashboard') }}" class="site-brand">BakeChain</a>

        <button class="customer-menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="customerNav">☰</button>

        <nav class="site-nav" id="customerNav">
            <a href="{{ route('customer.dashboard') }}" class="{{ request()->routeIs('customer.dashboard') ? 'active' : '' }}">Dashboard</a>
            <a href="{{ route('customer.products') }}" class="{{ request()->routeIs('customer.products*') ? 'active' : '' }}">Katalog Produk</a>
            <a href="{{ route('customer.cart') }}" class="{{ request()->routeIs('customer.cart*', 'customer.checkout*') ? 'active' : '' }}">
                Keranjang
                @if ($cartCount > 0)
                    <span class="cart-count">{{ $cartCount }}</span>
                @endif
            </a>
            <a href="{{ route('customer.orders') }}" class="{{ request()->routeIs('customer.orders*') ? 'active' : '' }}">Pesanan Saya</a>

            <form action="{{ route('logout') }}" method="POST" class="site-logout-form">
                @csrf
                <button type="submit" class="site-logout">Keluar</button>
            </form>
        </nav>
    </header>

    <main class="page-container">
        <div class="page-heading">
            <h1>@yield('title', 'Dashboard Customer')</h1>
            <p>@yield('subtitle', 'Selamat datang di BakeChain.')</p>
        </div>

        @if (session('success'))
            <div class="c-alert c-alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="c-alert c-alert-error">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        &copy; {{ date('Y') }} BakeChain — Sistem Supply Chain Management UMKM Bakery
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const button = document.querySelector('.customer-menu-toggle');
            const nav = document.querySelector('#customerNav');

            if (!button || !nav) {
                return;
            }

            button.addEventListener('click', function () {
                const isOpen = nav.classList.toggle('open');

                button.setAttribute('aria-expanded', String(isOpen));
                button.textContent = isOpen ? '×' : '☰';
            });

            nav.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    nav.classList.remove('open');
                    button.setAttribute('aria-expanded', 'false');
                    button.textContent = '☰';
                });
            });
        });
    </script>
    @include('partials.idle-timer')
    @stack('scripts')
</body>
</html>