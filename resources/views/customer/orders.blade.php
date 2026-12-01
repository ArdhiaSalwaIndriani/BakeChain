<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan - BakeChain</title>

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
            --success-bg: #e4f5e8;
            --success-text: #24753a;
            --danger-bg: #fde8e7;
            --danger-text: #b42318;
            --warning-bg: #fff0e0;
            --warning-text: #9a5b00;
            --info-bg: #e8efff;
            --info-text: #3155a4;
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
            width: min(1100px, calc(100% - 40px));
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

        .order-card {
            margin-bottom: 18px;
            padding: 24px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 4px 14px rgba(28, 25, 23, 0.04);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            flex-wrap: wrap;
            padding-bottom: 17px;
            border-bottom: 1px solid var(--border);
        }

        .order-code {
            margin-bottom: 8px;
            color: var(--text);
            font-size: 17px;
            font-weight: 700;
        }

        .muted {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
        }

        .status {
            display: inline-block;
            padding: 8px 12px;
            border-radius: 20px;
            background: var(--warning-bg);
            color: var(--warning-text);
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status.selesai {
            background: var(--success-bg);
            color: var(--success-text);
        }

        .status.ditolak,
        .status.dibatalkan {
            background: var(--danger-bg);
            color: var(--danger-text);
        }

        .status.diproses,
        .status.dikonfirmasi {
            background: var(--info-bg);
            color: var(--info-text);
        }

        .order-info {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            padding: 20px 0;
        }

        .info-label {
            margin-bottom: 7px;
            color: var(--muted);
            font-size: 13px;
        }

        .info-value {
            color: var(--text);
            font-size: 15px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .order-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            padding-top: 17px;
            border-top: 1px solid var(--border);
        }

        .total {
            margin-top: 5px;
            color: var(--primary);
            font-size: 20px;
            font-weight: 800;
        }

        .button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            padding: 12px 18px;
            background: var(--primary);
            color: #ffffff;
            text-decoration: none;
            border: 1px solid var(--primary);
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            transition: background 0.2s ease, border-color 0.2s ease;
        }

        .button:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .empty {
            padding: 45px 20px;
            background: var(--surface);
            text-align: center;
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 4px 14px rgba(28, 25, 23, 0.04);
        }

        .empty h3 {
            margin-bottom: 10px;
            color: var(--text);
            font-size: 19px;
        }

        .empty p {
            margin-bottom: 20px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.7;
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
                width: min(100% - 28px, 1100px);
                margin: 26px auto;
            }

            .heading h1 {
                font-size: 25px;
            }

            .order-card {
                padding: 18px;
            }

            .order-info {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .order-footer {
                align-items: stretch;
            }

            .order-footer .button {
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
            <a href="{{ route('customer.cart') }}">Keranjang</a>
        </nav>
    </header>

    <main class="container">
        <section class="heading">
            <h1>Riwayat Pesanan</h1>
            <p>Pantau pesanan Pre-Order dan statusnya melalui halaman ini.</p>
        </section>

        @forelse ($orders as $order)
            @php
                $status = strtolower($order->status ?? 'menunggu');
                $statusClass = str_replace(' ', '-', $status);
            @endphp

            <article class="order-card">
                <div class="order-header">
                    <div>
                        <p class="order-code">
                            Kode PO: {{ $order->kode_po }}
                        </p>

                        <p class="muted">
                            Tanggal pesan:
                            {{ \Carbon\Carbon::parse($order->tanggal_pesan)->format('d M Y') }}
                        </p>
                    </div>

                    <span class="status {{ $statusClass }}">
                        {{ ucfirst(str_replace('_', ' ', $order->status ?? 'menunggu')) }}
                    </span>
                </div>

                <div class="order-info">
                    <div>
                        <p class="info-label">Tanggal Pengambilan</p>
                        <p class="info-value">
                            {{ \Carbon\Carbon::parse($order->tanggal_pengambilan)->format('d M Y') }}
                        </p>
                    </div>

                    <div>
                        <p class="info-label">Jumlah Jenis Produk</p>
                        <p class="info-value">
                            {{ $order->details->count() }} produk
                        </p>
                    </div>

                    <div>
                        <p class="info-label">Total Pesanan</p>
                        <p class="info-value">
                            Rp{{ number_format($order->total_harga, 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                <div class="order-footer">
                    <div>
                        <p class="muted">Total harga</p>
                        <p class="total">
                            Rp{{ number_format($order->total_harga, 0, ',', '.') }}
                        </p>
                    </div>

                    <a
                        href="{{ route('customer.orders.show', $order->id) }}"
                        class="button"
                    >
                        Lihat Detail Pesanan
                    </a>
                </div>
            </article>
        @empty
            <section class="empty">
                <h3>Belum Ada Riwayat Pesanan</h3>
                <p>Pesanan yang kamu buat akan muncul di halaman ini.</p>

                <a href="{{ route('customer.products') }}" class="button">
                    Lihat Katalog Produk
                </a>
            </section>
        @endforelse
    </main>

    <footer>
        &copy; {{ date('Y') }} BakeChain
    </footer>
</body>
</html>
