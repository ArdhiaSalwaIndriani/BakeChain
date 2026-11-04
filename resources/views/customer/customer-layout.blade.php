<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard')</title>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >
    <link rel="stylesheet" href="{{ asset('css/bakechain-ui.css') }}">

    <style>
        :root {
            --primary: #a91d2a;
            --primary-dark: #8c0000;
            --text: #202938;
            --muted: #667085;
            --background: #f5f7fa;
            --surface: #ffffff;
            --border: #e6e9ef;
            --soft-primary: #fff1f2;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
        }

        body {
            min-height: 100vh;
            background: var(--background);
            color: var(--text);
            font-size: 15px;
            line-height: 1.6;
        }

        .topbar {
            position: relative;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 16px 5%;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
        }

        .brand {
            color: var(--primary);
            font-size: 21px;
            font-weight: 800;
            text-decoration: none;
            white-space: nowrap;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 22px;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: #554747;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: var(--primary);
        }

        .logout-form {
            display: inline;
        }

        .logout-btn {
            padding: 9px 14px;
            background: var(--primary);
            color: #ffffff;
            border: 1px solid var(--primary);
            border-radius: 10px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 700;
            transition: background 0.2s ease;
        }

        .logout-btn:hover {
            background: var(--primary-dark);
        }

        .customer-menu-toggle {
            display: none;
            width: 42px;
            height: 42px;
            background: var(--primary);
            color: #ffffff;
            border: 0;
            border-radius: 10px;
            cursor: pointer;
            font-size: 22px;
        }

        .page-container {
            width: 90%;
            max-width: 1200px;
            margin: 30px auto;
        }

        .page-heading {
            margin-bottom: 22px;
        }

        .page-heading h1 {
            color: var(--text);
            font-size: clamp(23px, 2vw, 32px);
            font-weight: 800;
            letter-spacing: -0.6px;
            line-height: 1.3;
        }

        .page-heading p {
            margin-top: 6px;
            color: var(--muted);
            font-size: 14px;
        }

        /* Gaya umum untuk komponen dashboard */
        .sidebar {
            background: var(--surface);
            border-right: 1px solid var(--border);
            box-shadow: 0 0 24px rgba(23, 32, 51, 0.03);
        }

        .section-title {
            background: transparent;
            color: #7b8493;
            border: 0;
            border-radius: 12px;
        }

        .menu-link,
        .btn,
        .btn-red,
        .button {
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            border-radius: 12px;
        }

        .menu-link.active {
            background: var(--soft-primary);
            color: var(--primary);
            border: 0;
        }

        .main {
            background: var(--background);
        }

        .topbar-title {
            padding-left: 0;
            border: 0;
        }

        .topbar h1 {
            color: var(--text);
            font-size: clamp(25px, 2vw, 32px);
        }

        .topbar p {
            color: var(--muted);
            font-size: 14px;
        }

        .dashboard-page,
        .admin-dashboard,
        .customer-dashboard {
            color: var(--text);
            font-family: 'Inter', sans-serif;
        }

        .dashboard-banner,
        .admin-banner,
        .customer-banner {
            padding: 28px 30px;
            background: linear-gradient(115deg, #8f1824, #b82b37);
            border-radius: 22px;
            box-shadow: 0 12px 30px rgba(148, 30, 43, 0.1);
        }

        .dashboard-banner h2,
        .admin-banner h2,
        .customer-banner h2 {
            font-size: 24px;
        }

        .stats,
        .admin-stats,
        .customer-stats {
            gap: 18px;
        }

        .stat,
        .admin-stat,
        .customer-stat,
        .panel,
        .admin-panel,
        .customer-panel,
        .dashboard-card,
        .card,
        .form-card,
        .summary-card,
        .chart-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(24, 34, 48, 0.03);
        }

        .stat,
        .admin-stat,
        .customer-stat {
            min-height: 128px;
            padding: 22px;
        }

        .stat p,
        .admin-stat p,
        .customer-stat p {
            color: var(--muted);
            font-size: 13px;
        }

        .stat h3,
        .admin-stat h3,
        .customer-stat h3 {
            color: var(--text);
            font-size: 32px;
        }

        .panel,
        .admin-panel,
        .customer-panel {
            padding: 24px;
        }

        .panel-heading h3,
        .admin-panel-heading h3,
        .customer-panel-heading h3 {
            color: var(--text);
            font-size: 17px;
        }

        .order-status,
        .badge {
            padding: 6px 10px;
            border: 0;
            border-radius: 999px;
            font-size: 12px;
        }

        table {
            font-size: 14px;
        }

        th {
            background: #f8f9fb;
            color: var(--muted);
            font-size: 12px;
        }

        td,
        th {
            padding: 14px 13px;
            border-color: #edf0f4;
        }

        input,
        select,
        textarea {
            min-height: 44px;
            border-radius: 12px;
            font-size: 14px;
        }

        @media (max-width: 900px) {
            .stats,
            .admin-stats,
            .customer-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .topbar {
                flex-direction: row;
                align-items: center;
                padding: 12px 5%;
            }

            .customer-menu-toggle {
                display: block;
                order: 3;
            }

            .nav-links {
                position: absolute;
                z-index: 100;
                top: calc(100% + 1px);
                right: 0;
                left: 0;
                display: none;
                align-items: stretch;
                flex-direction: column;
                gap: 0;
                padding: 12px 5% 16px;
                background: var(--surface);
                border-bottom: 1px solid var(--border);
                box-shadow: 0 12px 24px rgba(0, 0, 0, 0.04);
            }

            .nav-links.open {
                display: flex;
            }

            .nav-links a {
                padding: 12px 0;
            }

            .nav-links .logout-btn {
                margin-top: 6px;
                padding: 10px 14px;
            }

            .page-container {
                width: 92%;
                margin: 22px auto;
            }

            .page-heading h1 {
                font-size: 23px;
            }

            .dashboard-banner,
            .admin-banner,
            .customer-banner {
                padding: 22px;
            }
        }

        @media (max-width: 560px) {
            .stats,
            .admin-stats,
            .customer-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <header class="topbar">
        <a href="{{ route('customer.dashboard') }}" class="brand">
            BakeChain
        </a>

        <button
            class="customer-menu-toggle"
            type="button"
            aria-label="Buka menu"
            aria-expanded="false"
            aria-controls="customerNav"
        >
            ☰
        </button>

        <nav class="nav-links" id="customerNav">
            <a href="{{ route('customer.dashboard') }}">Dashboard</a>
            <a href="{{ route('customer.products') }}">Katalog Produk</a>
            <a href="{{ route('customer.cart') }}">Keranjang</a>
            <a href="{{ route('customer.orders') }}">Pesanan Saya</a>

            <form action="{{ route('logout') }}" method="POST" class="logout-form">
                @csrf
                <button type="submit" class="logout-btn">Keluar</button>
            </form>
        </nav>
    </header>

    <main class="page-container">
        <div class="page-heading">
            <h1>@yield('title', 'Dashboard Customer')</h1>
            <p>@yield('subtitle', 'Selamat datang di BakeChain.')</p>
        </div>

        @yield('content')
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const menuButton = document.querySelector('.customer-menu-toggle');
            const navigation = document.querySelector('#customerNav');

            if (!menuButton || !navigation) {
                return;
            }

            menuButton.addEventListener('click', function () {
                const isOpen = navigation.classList.toggle('open');

                menuButton.setAttribute('aria-expanded', String(isOpen));
                menuButton.textContent = isOpen ? '×' : '☰';
            });

            navigation.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    navigation.classList.remove('open');
                    menuButton.setAttribute('aria-expanded', 'false');
                    menuButton.textContent = '☰';
                });
            });
        });
    </script>
</body>
</html>
