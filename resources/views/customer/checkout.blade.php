<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - BakeChain</title>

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
            --danger: #b42318;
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
            width: min(900px, calc(100% - 40px));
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

        h1 {
            margin-bottom: 9px;
            color: var(--text);
            font-size: 30px;
            font-weight: 800;
        }

        .intro {
            margin-bottom: 25px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.7;
        }

        .panel {
            margin-bottom: 20px;
            padding: 25px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 4px 14px rgba(28, 25, 23, 0.04);
        }

        .panel h2 {
            margin-bottom: 20px;
            color: var(--text);
            font-size: 19px;
            font-weight: 700;
        }

        .error-panel {
            color: var(--danger);
        }

        .error-list {
            margin: 10px 0 0 20px;
            font-size: 14px;
            line-height: 1.8;
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid var(--border);
        }

        .order-item:first-of-type {
            padding-top: 0;
        }

        .order-item strong {
            color: var(--text);
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .muted {
            margin-top: 7px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.7;
        }

        .price {
            color: var(--primary);
            font-size: 14px;
            font-weight: 700;
            white-space: nowrap;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-top: 20px;
            font-size: 16px;
            font-weight: 700;
        }

        .total {
            color: var(--primary);
            font-size: 23px;
            font-weight: 800;
            text-align: right;
        }

        label {
            display: block;
            margin-bottom: 10px;
            color: var(--text);
            font-size: 14px;
            font-weight: 700;
        }

        input[type="date"] {
            width: 100%;
            padding: 13px;
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 9px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        input[type="date"]:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(169, 50, 38, 0.1);
        }

        .hint {
            margin-top: 9px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.7;
        }

        .error {
            margin-top: 8px;
            color: var(--danger);
            font-size: 13px;
        }

        .button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            padding: 14px 18px;
            background: var(--primary);
            color: #ffffff;
            border: 1px solid var(--primary);
            border-radius: 9px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
            text-align: center;
            text-decoration: none;
            transition: background 0.2s ease, border-color 0.2s ease;
        }

        .button:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        footer {
            margin-top: 20px;
            padding: 25px 20px;
            color: var(--muted);
            text-align: center;
            font-size: 13px;
        }

        @media (max-width: 600px) {
            header {
                padding: 18px 20px;
            }

            .container {
                width: calc(100% - 28px);
                margin: 26px auto;
            }

            h1 {
                font-size: 25px;
            }

            .panel {
                padding: 20px;
            }

            .order-item {
                flex-direction: column;
                gap: 8px;
            }

            .total-row {
                align-items: flex-start;
                flex-direction: column;
            }

            .total {
                text-align: left;
            }
        }
    </style>
</head>

<body>
    <header>
        <h2>BakeChain</h2>
    </header>

    <main class="container">
        <a href="{{ route('customer.cart') }}" class="back">
            &larr; Kembali ke Keranjang
        </a>

        <h1>Checkout Pesanan</h1>

        <p class="intro">
            Periksa pesananmu dan tentukan tanggal pengambilan produk.
        </p>

        @if ($errors->any())
            <div class="panel error-panel">
                <strong>Periksa kembali data berikut:</strong>

                <ul class="error-list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('customer.checkout.store') }}" method="POST">
            @csrf

            <section class="panel">
                <h2>Ringkasan Pesanan</h2>

                @foreach ($cart as $item)
                    <div class="order-item">
                        <div>
                            <strong>{{ $item['nama_produk'] }}</strong>

                            <p class="muted">
                                {{ $item['jumlah'] }} {{ $item['satuan'] }}
                                × Rp{{ number_format($item['harga'], 0, ',', '.') }}
                            </p>
                        </div>

                        <p class="price">
                            Rp{{ number_format($item['harga'] * $item['jumlah'], 0, ',', '.') }}
                        </p>
                    </div>
                @endforeach

                <div class="total-row">
                    <span>Total Pesanan</span>

                    <span class="total">
                        Rp{{ number_format($total, 0, ',', '.') }}
                    </span>
                </div>
            </section>

            <section class="panel">
                <h2>Jadwal Pengambilan</h2>

                <label for="tanggal_pengambilan">
                    Tanggal Pengambilan Produk
                </label>

                <input
                    type="date"
                    id="tanggal_pengambilan"
                    name="tanggal_pengambilan"
                    min="{{ date('Y-m-d', strtotime('+1 day')) }}"
                    value="{{ old('tanggal_pengambilan') }}"
                    required
                >

                <p class="hint">
                    Pilih tanggal pengambilan sesuai kebutuhan. Pastikan tanggal
                    yang dipilih sesuai dengan jadwal yang tersedia dari pihak bakery.
                </p>

                @error('tanggal_pengambilan')
                    <p class="error">{{ $message }}</p>
                @enderror
            </section>

            <button type="submit" class="button">
                Buat Pesanan (Pre-Order)
            </button>
        </form>
    </main>

    <footer>
        &copy; {{ date('Y') }} BakeChain
    </footer>
</body>
</html>
