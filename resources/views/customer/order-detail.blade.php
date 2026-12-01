<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan - BakeChain</title>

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

        .container {
            width: 90%;
            max-width: 1000px;
            margin: 30px auto;
        }

        .back {
            display: inline-block;
            margin-bottom: 25px;
            color: #a91d2a;
            font-weight: 600;
            text-decoration: none;
        }

        .back:hover {
            text-decoration: underline;
        }

        .heading {
            margin-bottom: 25px;
        }

        .heading h1 {
            margin-bottom: 8px;
            color: #202938;
            font-size: clamp(25px, 2vw, 32px);
            font-weight: 700;
            letter-spacing: -0.6px;
        }

        .muted {
            color: #667085;
            font-size: 14px;
            line-height: 1.8;
        }

        .panel {
            margin-bottom: 20px;
            padding: 24px;
            border: 1px solid #e6e9ef;
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 5px 20px #18223007;
        }

        .panel h2 {
            margin-bottom: 20px;
            color: #202938;
            font-size: 17px;
            font-weight: 700;
        }

        .order-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
        }

        .code {
            margin-bottom: 8px;
            color: #202938;
            font-size: 20px;
            font-weight: 800;
        }

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 999px;
            background: #fff7e6;
            color: #9a6700;
            font-size: 12px;
            font-weight: 700;
        }

        .status.selesai {
            background: #ecfdf3;
            color: #027a48;
        }

        .status.ditolak,
        .status.dibatalkan {
            background: #fef3f2;
            color: #b42318;
        }

        .status.diproses,
        .status.dikonfirmasi {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-top: 25px;
        }

        .info-label {
            margin-bottom: 8px;
            color: #667085;
            font-size: 13px;
        }

        .info-value {
            color: #202938;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 550px;
            border-collapse: collapse;
            font-size: 14px;
        }

        th,
        td {
            padding: 14px 13px;
            border-bottom: 1px solid #edf0f4;
            text-align: left;
        }

        th {
            background: #f8f9fb;
            color: #667085;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        td {
            color: #344054;
        }

        .number {
            text-align: right;
            white-space: nowrap;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 22px;
            padding-top: 15px;
            border-top: 1px solid #edf0f4;
            font-weight: 700;
        }

        .total {
            color: #a91d2a;
            font-size: 23px;
        }

        .note {
            padding: 15px;
            border-left: 4px solid #a91d2a;
            border-radius: 12px;
            background: #fff;
            color: #475467;
            font-size: 14px;
            line-height: 1.7;
            box-shadow: 0 5px 20px #18223007;
        }

        footer {
            margin-top: 20px;
            padding: 25px;
            color: #667085;
            font-size: 13px;
            text-align: center;
        }

        @media (max-width: 700px) {
            .container {
                width: 92%;
                margin: 22px auto;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .heading h1 {
                font-size: 23px;
            }

            .panel {
                padding: 18px;
            }
        }

        @media (max-width: 560px) {
            .heading h1 {
                font-size: 21px;
            }

            .total {
                font-size: 19px;
            }
        }
    </style>
</head>

<body>
    <header class="topbar">
        <a href="{{ route('customer.dashboard') }}" class="brand">BakeChain</a>
    </header>

    <main class="container">
        <a href="{{ route('customer.orders') }}" class="back">
            &larr; Kembali ke Riwayat Pesanan
        </a>

        <div class="heading">
            <h1>Detail Pesanan</h1>
            <p class="muted">Periksa informasi dan status Pre-Order kamu.</p>
        </div>

        <section class="panel">
            <div class="order-header">
                <div>
                    <p class="code">PO: {{ $order->kode_po }}</p>

                    <p class="muted">
                        Tanggal pesan:
                        {{ \Carbon\Carbon::parse($order->tanggal_pesan)->format('d M Y') }}
                    </p>
                </div>

                @php
                    $status = strtolower($order->status ?? 'menunggu');
                    $statusClass = str_replace(' ', '-', $status);
                @endphp

                <span class="status {{ $statusClass }}">
                    {{ ucfirst(str_replace('_', ' ', $order->status ?? 'menunggu')) }}
                </span>
            </div>

            <div class="info-grid">
                <div>
                    <p class="info-label">Nama Pemesan</p>
                    <p class="info-value">
                        {{ $order->nama_pelanggan }}
                    </p>
                </div>

                <div>
                    <p class="info-label">Tanggal Pengambilan</p>
                    <p class="info-value">
                        {{ \Carbon\Carbon::parse($order->tanggal_pengambilan)->format('d M Y') }}
                    </p>
                </div>
            </div>
        </section>

        <section class="panel">
            <h2>Rincian Produk</h2>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Produk</th>
                            <th class="number">Harga Satuan</th>
                            <th class="number">Jumlah</th>
                            <th class="number">Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($order->details as $detail)
                            <tr>
                                <td>
                                    {{ $detail->nama_produk ?: ($detail->produk->nama_produk ?? 'Produk') }}
                                </td>

                                <td class="number">
                                    Rp{{ number_format($detail->harga, 0, ',', '.') }}
                                </td>

                                <td class="number">
                                    {{ $detail->jumlah }}
                                </td>

                                <td class="number">
                                    Rp{{ number_format($detail->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="total-row">
                <span>Total Pesanan</span>

                <span class="total">
                    Rp{{ number_format($order->total_harga, 0, ',', '.') }}
                </span>
            </div>
        </section>

        <div class="note">
            <strong>Informasi:</strong>
            Status pesanan akan berubah sesuai proses pengelolaan Pre-Order oleh
            pihak bakery. Pastikan kamu memperhatikan tanggal pengambilan yang
            tertera pada detail pesanan.
        </div>
    </main>

    <footer>
        &copy; {{ date('Y') }} BakeChain
    </footer>
</body>
</html>
