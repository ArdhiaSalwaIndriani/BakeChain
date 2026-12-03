<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang - BakeChain</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bakechain-ui.css') }}">

    <style>
        :root {
            --primary: #a93226;
            --primary-dark: #85271e;
            --background: #f5f6f8;
            --surface: #ffffff;
            --text: #292524;
            --muted: #78716c;
            --border: #e7e5e4;
            --soft-primary: #fff0e9;
            --danger-bg: #fde8e7;
            --danger-text: #b42318;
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
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            padding: 18px 7%;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
        }

        header h2 {
            color: var(--primary);
            font-size: 24px;
            font-weight: 800;
        }

        nav {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        nav a {
            color: var(--muted);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        nav a:hover,
        nav a.active {
            color: var(--primary);
        }

        .container {
            width: min(1050px, calc(100% - 40px));
            margin: 36px auto;
        }

        .heading {
            margin-bottom: 25px;
        }

        .heading h1 {
            margin-bottom: 9px;
            color: var(--text);
            font-size: 30px;
            font-weight: 800;
        }

        .heading p {
            color: var(--muted);
            font-size: 14px;
            line-height: 1.7;
        }

        .cart-box {
            padding: 24px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 4px 14px rgba(28, 25, 23, 0.04);
        }

        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 20px 0;
            border-bottom: 1px solid var(--border);
        }

        .cart-item:first-child {
            padding-top: 0;
        }

        .item-name {
            margin-bottom: 8px;
            color: var(--text);
            font-size: 17px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .muted {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
        }

        .item-subtotal {
            margin-top: 8px;
            color: var(--primary);
            font-size: 14px;
            font-weight: 700;
        }

        .quantity-form {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 10px;
        }

        .quantity-form label {
            color: var(--muted);
            font-size: 13px;
            font-weight: 600;
        }

        input[type="number"] {
            width: 78px;
            padding: 9px 10px;
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 7px;
            font-size: 14px;
            outline: none;
        }

        input[type="number"]:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(169, 50, 38, 0.1);
        }

        .summary {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 24px;
        }

        .total {
            margin-top: 5px;
            color: var(--primary);
            font-size: 23px;
            font-weight: 800;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 25px;
        }

        .button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            padding: 12px 18px;
            border: 1px solid transparent;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
            line-height: 1.4;
            text-align: center;
            text-decoration: none;
            transition: background 0.2s ease, border-color 0.2s ease;
        }

        .primary {
            background: var(--primary);
            color: #ffffff;
            border-color: var(--primary);
        }

        .primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .secondary {
            background: var(--soft-primary);
            color: var(--primary);
            border-color: #f3d8ce;
        }

        .secondary:hover {
            background: #f9e1d8;
        }

        .danger {
            background: var(--danger-bg);
            color: var(--danger-text);
            border-color: #f8d2d0;
        }

        .danger:hover {
            background: #fbd8d6;
        }

        .empty {
            padding: 38px 15px;
            color: var(--muted);
            text-align: center;
        }

        .empty h3 {
            margin-bottom: 10px;
            color: var(--text);
            font-size: 19px;
        }

        .empty p {
            font-size: 14px;
            line-height: 1.7;
        }

        .empty-action {
            margin-top: 20px;
        }

        footer {
            margin-top: 30px;
            padding: 25px 20px;
            color: var(--muted);
            text-align: center;
            font-size: 13px;
        }

        @media (max-width: 650px) {
            header {
                padding: 18px 20px;
            }

            nav {
                gap: 12px;
            }

            .container {
                width: calc(100% - 28px);
                margin: 26px auto;
            }

            .heading h1 {
                font-size: 25px;
            }

            .cart-box {
                padding: 18px;
            }

            .cart-item {
                align-items: stretch;
                flex-direction: column;
                gap: 14px;
            }

            .cart-item > div:last-child {
                width: 100%;
            }

            .quantity-form {
                align-items: center;
            }

            .summary {
                flex-direction: column;
            }

            .actions {
                flex-direction: column;
            }

            .actions .button {
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <header>
        <h2>BakeChain</h2>

        <nav>
            <a href="{{ route('customer.dashboard') }}">Beranda</a>
            <a href="{{ route('customer.products') }}">Katalog Produk</a>
            <a href="{{ route('customer.orders') }}">Riwayat Pesanan</a>
        </nav>
    </header>

    <main class="container">
        <section class="heading">
            <h1>Keranjang Saya</h1>
            <p>Periksa kembali produk dan jumlah pesanan sebelum melanjutkan.</p>
        </section>
                @if (session('success'))
            <div style="margin-bottom:18px;padding:14px 16px;border-radius:10px;background:#e4f5e8;color:#24753a;font-size:14px;">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div style="margin-bottom:18px;padding:14px 16px;border-radius:10px;background:#fde8e7;color:#b42318;font-size:14px;">
                <ul style="margin-left:18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="cart-box">
            @if (count($cart) > 0)
                @foreach ($cart as $id => $item)
                    <article class="cart-item">
                        <div>
                            <p class="item-name">
                                {{ $item['nama_produk'] }}
                            </p>

                            <p class="muted">
                                Harga:
                                Rp{{ number_format($item['harga'], 0, ',', '.') }}
                                / {{ $item['satuan'] }}
                            </p>

                            <p class="item-subtotal">
                                Subtotal:
                                Rp{{ number_format($item['harga'] * $item['jumlah'], 0, ',', '.') }}
                            </p>
                        </div>

                        <div>
                            <form
                                action="{{ route('customer.cart.update', $id) }}"
                                method="POST"
                                class="quantity-form"
                            >
                                @csrf
                                @method('PATCH')

                                <label for="jumlah-{{ $id }}">Jumlah</label>

                                <input
                                    id="jumlah-{{ $id }}"
                                    type="number"
                                    name="jumlah"
                                    min="1"
                                    max="999"
                                    value="{{ $item['jumlah'] }}"
                                    required
                                >

                                <button class="button secondary" type="submit">
                                    Ubah
                                </button>
                            </form>

                            <form
                                action="{{ route('customer.cart.remove', $id) }}"
                                method="POST"
                                style="margin-top: 10px;"
                            >
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="button danger">
                                    Hapus Produk
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach

                <div class="summary">
                    <div>
                        <p class="muted">Total sementara</p>
                        <p class="total">
                            Rp{{ number_format($total, 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                <div class="actions">
                    <a href="{{ route('customer.products') }}" class="button secondary">
                        + Tambah Produk
                    </a>

                    <a href="{{ route('customer.checkout') }}" class="button primary">
                        Lanjut ke Checkout
                    </a>
                </div>
            @else
                <div class="empty">
                    <h3>Keranjang Masih Kosong</h3>
                    <p>Yuk, pilih produk bakery yang kamu butuhkan!</p>

                    <div class="empty-action">
                        <a href="{{ route('customer.products') }}" class="button primary">
                            Lihat Katalog Produk
                        </a>
                    </div>
                </div>
            @endif
        </section>
    </main>

    <footer>
        &copy; {{ date('Y') }} BakeChain
    </footer>
</body>
</html>
