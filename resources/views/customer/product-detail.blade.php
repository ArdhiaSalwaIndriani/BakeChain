<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Produk - BakeChain</title>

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
            padding: 18px 7%;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
        }

        header h2 {
            color: var(--primary);
            font-size: 24px;
            font-weight: 800;
        }

        .container {
            width: min(950px, calc(100% - 40px));
            margin: 35px auto;
        }

        .back {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 22px;
            color: var(--primary);
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
        }

        .back:hover {
            color: var(--primary-dark);
        }

        .detail-card {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            overflow: hidden;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: 0 4px 14px rgba(28, 25, 23, 0.04);
        }

        .product-image {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 350px;
            background: #f4e8e2;
            font-size: 100px;
        }

        .product-info {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 34px;
        }

        .label {
            margin-bottom: 12px;
            color: var(--primary);
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        h1 {
            margin-bottom: 16px;
            color: var(--text);
            font-size: 30px;
            font-weight: 800;
            line-height: 1.25;
            overflow-wrap: anywhere;
        }

        .price {
            margin-bottom: 15px;
            color: var(--primary);
            font-size: 26px;
            font-weight: 800;
        }

        .unit {
            display: inline-block;
            width: fit-content;
            margin-bottom: 23px;
            padding: 9px 13px;
            background: var(--soft-primary);
            border-radius: 8px;
            color: #6b3a31;
            font-size: 14px;
        }

        .description {
            margin-bottom: 25px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.8;
        }

        .button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            padding: 13px 16px;
            background: var(--primary);
            color: #ffffff;
            text-align: center;
            text-decoration: none;
            border: 1px solid var(--primary);
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            transition: background 0.2s ease, border-color 0.2s ease;
        }

        .button:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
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

            .container {
                width: calc(100% - 28px);
                margin: 26px auto;
            }

            .detail-card {
                grid-template-columns: 1fr;
            }

            .product-image {
                min-height: 220px;
                font-size: 82px;
            }

            .product-info {
                padding: 24px;
            }

            h1 {
                font-size: 25px;
            }

            .price {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>
    <header>
        <h2>BakeChain</h2>
    </header>

    <main class="container">
        <a href="{{ route('customer.products') }}" class="back">
            &larr; Kembali ke Katalog
        </a>

        <section class="detail-card">
            <div class="product-image" aria-label="Ilustrasi produk bakery" role="img">
                🥐
            </div>

            <div class="product-info">
                <p class="label">Detail Produk Bakery</p>

                <h1>{{ $product->nama_produk }}</h1>

                <p class="price">
                    Rp{{ number_format($product->harga, 0, ',', '.') }}
                </p>

                <p class="unit">
                    Satuan: {{ $product->satuan }}
                </p>

                <p class="description">
                    Produk {{ $product->nama_produk }} tersedia untuk dipesan
                    melalui BakeChain. Silakan lanjutkan pemesanan sesuai
                    kebutuhanmu.
                </p>

                <a href="{{ route('customer.cart') }}" class="button">
                    <form action="{{ route('customer.cart.add', $product->id) }}" method="POST">
                        @csrf

                        <label for="jumlah" style="display:block;margin-bottom:8px;font-size:14px;font-weight:700;">
                            Jumlah
                        </label>

                        <input
                            id="jumlah"
                            name="jumlah"
                            type="number"
                            min="1"
                            max="999"
                            value="{{ old('jumlah', 1) }}"
                            required
                            style="width:100%;padding:12px;margin-bottom:6px;border:1px solid #e7e5e4;border-radius:8px;"
                        >

                        @error('jumlah')
                            <p style="margin-bottom:10px;color:#b42318;font-size:13px;">{{ $message }}</p>
                        @enderror

                        <button type="submit" class="button" style="margin-top:10px;cursor:pointer;">
                            Tambah ke Keranjang
                        </button>
                    </form>
                </a>
            </div>
        </section>
    </main>

    <footer>
        &copy; {{ date('Y') }} BakeChain
    </footer>
</body>
</html>
