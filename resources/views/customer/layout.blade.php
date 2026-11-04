<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard')</title>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >
    <link rel="stylesheet" href="{{ asset('css/bakechain-ui.css') }}">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f5f7fa;
            color: #202938;
            font-size: 15px;
            line-height: 1.6;
        }

        a {
            color: inherit;
        }

        .topbar {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 16px 5%;
            background: #fff;
            border-bottom: 1px solid #e6e9ef;
        }

        .brand {
            color: #a91d2a;
            font-size: 21px;
            font-weight: 700;
            text-decoration: none;
        }

        .customer-menu-toggle {
            display: none;
            width: 42px;
            height: 42px;
            border: 0;
            border-radius: 12px;
            background: #a91d2a;
            color: #fff;
            font-size: 22px;
            cursor: pointer;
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
            font-weight: 500;
            text-decoration: none;
        }

        .nav-links a:hover {
            color: #a91d2a;
        }

        .logout-form {
            display: inline;
        }

        .logout-btn {
            padding: 9px 14px;
            border: 1px solid #a91d2a;
            border-radius: 12px;
            background: #a91d2a;
            color: #fff;
            font: inherit;
            font-size: 14px;
            cursor: pointer;
        }

        .page-container {
            width: 90%;
            max-width: 1200px;
            margin: 30px auto;
            background: #fff;
        }

        .page-heading {
            margin-bottom: 22px;
        }

        .page-heading h1 {
            color: #202938;
            font-size: clamp(25px, 2vw, 32px);
            font-weight: 700;
            letter-spacing: -0.6px;
        }

        .page-heading p {
            margin-top: 6px;
            color: #667085;
            font-size: 14px;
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
                top: calc(100% + 1px);
                left: 0;
                right: 0;
                z-index: 100;
                display: none;
                align-items: stretch;
                flex-direction: column;
                gap: 0;
                padding: 16px 5%;
                background: #fff;
                border-bottom: 1px solid #e6e9ef;
                box-shadow: 0 12px 24px #0000000d;
            }

            .nav-links.open {
                display: flex;
            }

            .nav-links a,
            .nav-links .logout-btn {
                padding: 12px 0;
            }

            .page-container {
                width: 92%;
                margin: 22px auto;
            }

            .page-heading h1 {
                font-size: 23px;
            }
        }

        @media (max-width: 560px) {
            .page-heading h1 {
                font-size: 21px;
            }
        }
    </style>

    @stack('styles')
</head>

<body>
    <header class="topbar">
        <a href="{{ route('customer.dashboard') }}" class="brand">BakeChain</a>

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
            const button = document.querySelector('.customer-menu-toggle');
            const nav = document.querySelector('#customerNav');

            if (button && nav) {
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
            }
        });
    </script>

    @stack('scripts')
</body>
</html>
