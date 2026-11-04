<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Produk - BakeChain</title>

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
            --soft-primary: #f4e8e2;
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
            width: min(1150px, calc(100% - 40px));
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

        .search {
            margin-bottom: 25px;
        }

        .search input {
            width: 100%;
            padding: 13px 16px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            outline: none;
            color: var(--text);
            font-size: 14px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .search input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(169, 50, 38, 0.1);
        }

        .products {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 22px;
        }

        .product-card {
            overflow: hidden;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 4px 14px rgba(28, 25, 23, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(28, 25, 23, 0.08);
        }

        .product-image {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 155px;
            background: var(--soft-primary);
            font-size: 55px;
        }

        .product-info {
            padding: 20px;
        }

        .product-info h3 {
            margin-bottom: 10px;
            color: var(--text);
            font-size: 18px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .price {
            margin-bottom: 8px;
            color: var(--primary);
            font-size: 20px;
            font-weight: 800;
        }

        .unit {
            margin-bottom: 18px;
            color: var(--muted);
            font-size: 13px;
        }

        .button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            padding: 12px;
            background: var(--primary);
            color: #ffffff;
            border: 1px solid var(--primary);
            border-radius: 8px;
            text-align: center;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            transition: background 0.2s ease, border-color 0.2s ease;
        }

        .button:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .empty {
            grid-column: 1 / -1;
            padding: 35px 20px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            color: var(--muted);
            text-align: center;
        }

        .empty h3 {
            margin-bottom: 8px;
            color: var(--text);
            font-size: 18px;
        }

        .empty p {
            font-size: 14px;
            line-height: 1.7;
        }

        footer {
            margin-top: 40px;
            padding: 25px 20px;
            color: var(--muted);
            text-align: center;
            font-size: 13px;
        }

        @media (max-width: 600px) {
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

            .products {
                grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
                gap: 16px;
            }
        }

        @media (max-width: 420px) {
            .products {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <header>
        <h2>BakeChain</h2>

        <nav>
            <a href="{{ route('customer.dashboard') }}">Beranda</a>
            <a href="{{ route('customer.products') }}" class="active">Katalog Produk</a>
            <a href="{{ route('customer.orders') }}">Riwayat Pesanan</a>
        </nav>
    </header>

    <main class="container">
        <section class="heading">
            <h1>Katalog Produk</h1>
            <p>Temukan produk bakery yang kamu butuhkan dan pesan sesuai kebutuhanmu.</p>
        </section>

        <div class="search">
            <input
                type="text"
                id="searchProduct"
                placeholder="Cari nama produk..."
                aria-label="Cari nama produk"
            >
        </div>

        <section class="products" id="productList">
            @forelse ($products as $product)
                <article
                    class="product-card"
                    data-name="{{ strtolower($product->nama_produk) }}"
                >
                    <div class="product-image" aria-label="Ilustrasi produk bakery" role="img">
                        🥐
                    </div>

                    <div class="product-info">
                        <h3>{{ $product->nama_produk }}</h3>

                        <p class="price">
                            Rp{{ number_format($product->harga, 0, ',', '.') }}
                        </p>

                        <p class="unit">
                            Satuan: {{ $product->satuan }}
                        </p>

                        <a
                            href="{{ route('customer.products.show', $product->id) }}"
                            class="button"
                        >
                            Lihat Detail
                        </a>
                    </div>
                </article>
            @empty
                <div class="empty">
                    <h3>Belum Ada Produk</h3>
                    <p>Produk bakery belum tersedia saat ini.</p>
                </div>
            @endforelse
        </section>
    </main>

    <footer>
        &copy; {{ date('Y') }} BakeChain — Sistem Supply Chain Management UMKM Bakery
    </footer>

    <script>
        const searchInput = document.getElementById('searchProduct');

        searchInput.addEventListener('input', function () {
            const keyword = this.value.toLowerCase().trim();

            document.querySelectorAll('.product-card').forEach(function (card) {
                card.style.display = card.dataset.name.includes(keyword)
                    ? ''
                    : 'none';
            });
        });
    </script>
</body>
</html>
