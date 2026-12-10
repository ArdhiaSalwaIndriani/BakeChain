@extends('customer.layout')

@section('title', 'Dashboard Customer')
@section('subtitle', 'Temukan produk bakery dan pantau pesananmu.')

@section('content')
@php
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\DB;

    $customer = Auth::user();

    $orders = DB::table('pre_orders')
        ->where('user_id', $customer->id)
        ->orderByDesc('id')
        ->get();

    $totalOrders = $orders->count();

    $processingOrders = $orders->where('status', 'Diproses')->count();

    $completedOrders = $orders->where('status', 'Selesai')->count();

    $totalProducts = DB::table('produk')->where('is_active', true)->count();

    $products = DB::table('produk')
        ->orderBy('nama_produk')
        ->limit(4)
        ->get();
@endphp

<style>
    .customer-dashboard {
        font-family: 'Inter', sans-serif;
        color: #292323;
    }

    .customer-banner {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        margin-bottom: 18px;
        padding: 22px 24px;
        background: #B60000;
        color: white;
        box-shadow: 0 8px 20px rgba(122, 0, 0, .12);
    }

    .customer-banner span {
        font-size: 10px;
        font-weight: 600;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: #ffe3e3;
    }

    .customer-banner h2 {
        margin-top: 5px;
        font-size: 19px;
        font-weight: 700;
    }

    .customer-banner p {
        margin-top: 5px;
        color: #ffecec;
        font-size: 11px;
    }

    .banner-mark {
        width: 50px;
        height: 50px;
        display: grid;
        place-items: center;
        flex: none;
        border: 1px solid #ffffff65;
        font-size: 21px;
        font-weight: 700;
    }

    .customer-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .customer-stat {
        min-height: 112px;
        padding: 18px 17px;
        background: white;
        border: 1px solid #efdada;
        border-top: 3px solid #B60000;
        box-shadow: 0 4px 14px rgba(93, 0, 0, .04);
    }

    .customer-stat p {
        font-size: 11px;
        color: #756b6b;
        margin-bottom: 11px;
    }

    .customer-stat h3 {
        font-size: 27px;
        color: #8C0000;
        line-height: 1;
    }

    .customer-panel {
        padding: 19px;
        background: white;
        border: 1px solid #efdada;
        box-shadow: 0 5px 18px rgba(93, 0, 0, .045);
        margin-bottom: 18px;
    }

    .customer-panel-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
    }

    .customer-panel-heading h3 {
        color: #8C0000;
        font-size: 14px;
        margin: 0;
    }

    .customer-link {
        font-size: 11px;
        color: #8C0000;
        text-decoration: none;
        font-weight: 600;
    }

    .customer-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 36px;
        background: #B60000;
        color: white;
        border: 1px solid #B60000;
        padding: 0 14px;
        font: 500 11px 'Inter', sans-serif;
        text-decoration: none;
        cursor: pointer;
    }

    .customer-btn:hover {
        background: #8C0000;
        color: white;
    }

    .customer-table-wrap {
        overflow-x: auto;
    }

    .customer-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
    }

    .customer-table th {
        padding: 12px 10px;
        background: #fff2f2;
        text-align: left;
        font-weight: 600;
        color: #625959;
    }

    .customer-table td {
        padding: 15px 10px;
        border-bottom: 1px solid #eee;
    }

    .customer-status {
        display: inline-block;
        padding: 4px 7px;
        border: 1px solid #e7b2b2;
        background: #fff5f5;
        color: #8C0000;
        font-size: 10px;
        white-space: nowrap;
    }

    .customer-empty {
        text-align: center;
        color: #777;
        padding: 24px !important;
    }

    .customer-bottom-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0 16px;
    }

    .customer-product {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 14px 0;
        border-bottom: 1px solid #eee;
    }

    .customer-product-name {
        font-size: 12px;
        font-weight: 500;
    }

    .customer-product-description {
        font-size: 10px;
        color: #777;
        margin-top: 4px;
    }

    .customer-product-price {
        text-align: right;
        font-size: 12px;
        font-weight: 600;
        color: #8C0000;
    }

    .customer-note {
        padding: 11px 14px;
        margin-bottom: 16px;
        background: #fff2f2;
        border-left: 3px solid #B60000;
        color: #8C0000;
        font-size: 11px;
        line-height: 1.7;
    }

    @media (max-width:900px) {
        .customer-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .customer-bottom-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width:500px) {
        .customer-panel {
            padding: 13px;
        }

        .customer-stats {
            gap: 8px;
        }

        .customer-stat {
            min-height: 100px;
            padding: 14px 11px;
        }

        .customer-stat h3 {
            font-size: 23px;
        }

        .customer-panel-heading {
            flex-wrap: wrap;
        }

        .customer-banner {
            padding: 17px;
        }

        .customer-banner h2 {
            font-size: 16px;
        }

        .banner-mark {
            width: 40px;
            height: 40px;
        }
    }
</style>

<div class="customer-dashboard">

    <div class="customer-banner">
        <div>
            <span>BAKECHAIN · CUSTOMER</span>
            <h2>Selamat datang, {{ $customer->name }}</h2>
            <p>Pantau pesanan dan temukan produk bakery favoritmu.</p>
        </div>

        <div class="banner-mark" aria-hidden="true">B.</div>
    </div>

    <div class="customer-stats">
        <div class="customer-stat">
            <p>Total Pre-Order</p>
            <h3>{{ $totalOrders }}</h3>
        </div>

        <div class="customer-stat">
            <p>Pesanan Diproses</p>
            <h3>{{ $processingOrders }}</h3>
        </div>

        <div class="customer-stat">
            <p>Pesanan Selesai</p>
            <h3>{{ $completedOrders }}</h3>
        </div>

        <div class="customer-stat">
            <p>Produk Tersedia</p>
            <h3>{{ $totalProducts }}</h3>
        </div>
    </div>

    <div class="customer-panel">
        <div class="customer-panel-heading">
            <h3>Pre-Order Terbaru</h3>

            <a href="#katalog" class="customer-link">
                Lihat katalog
            </a>
        </div>

        <div class="customer-table-wrap">
            <table class="customer-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode PO</th>
                        <th>Tanggal Pesan</th>
                        <th>Pengambilan</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($orders->take(5) as $index => $order)
                        <tr>
                            <td>{{ $index + 1 }}</td>

                            <td>
                                {{ $order->kode_po }}
                            </td>

                            <td>
                                {{ \Illuminate\Support\Carbon::parse($order->tanggal_pesan)->format('d/m/Y') }}
                            </td>

                            <td>
                                {{ $order->tanggal_pengambilan
                                    ? \Illuminate\Support\Carbon::parse($order->tanggal_pengambilan)->format('d/m/Y')
                                    : '-' }}
                            </td>

                            <td>
                                Rp {{ number_format((float) $order->total_harga, 0, ',', '.') }}
                            </td>

                            <td>
                                <span class="customer-status">
                                    {{ ucfirst(str_replace('_', ' ', $order->status ?? 'menunggu')) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="customer-empty">
                                Kamu belum memiliki pre-order.
                                Produk bakery bisa kamu lihat di bawah.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="customer-bottom-grid">

        <div class="customer-panel" id="katalog">
            <div class="customer-panel-heading">
                <h3>Katalog Produk Bakery</h3>
            </div>

            @forelse ($products as $product)
                <div class="customer-product">
                    <div>
                        <div class="customer-product-name">
                            {{ $product->nama_produk }}
                            @if (! ($product->is_active ?? true))
                                <span class="customer-status" style="margin-left:6px">Tidak Tersedia (Dinonaktifkan)</span>
                            @endif
                        </div>

                        <div class="customer-product-description">
                            Satuan: {{ $product->satuan ?? 'pcs' }}
                            @if (! ($product->is_active ?? true))
                                · Produk sedang dinonaktifkan dan tidak dapat dipesan
                            @endif
                        </div>
                    </div>

                    <div class="customer-product-price">
                        Rp {{ number_format((float) $product->harga, 0, ',', '.') }}
                    </div>
                </div>
            @empty
                <p class="customer-product-description">
                    Belum ada produk yang tersedia.
                </p>
            @endforelse

            <p class="customer-product-description" style="margin-top:14px">
                Daftar produk diambil dari data produk BakeChain.
            </p>
        </div>

        <div class="customer-panel">
            <div class="customer-panel-heading">
                <h3>Informasi Pemesanan</h3>
            </div>

            <div class="customer-product">
                <div>
                    <div class="customer-product-name">
                        Buat Pre-Order
                    </div>

                    <div class="customer-product-description">
                        Pilih produk dan jumlah pesanan.
                    </div>
                </div>

                <span style="font-size:20px">🛒</span>
            </div>

            <div class="customer-product">
                <div>
                    <div class="customer-product-name">
                        Tentukan Pengambilan
                    </div>

                    <div class="customer-product-description">
                        Pilih tanggal pengambilan pesanan.
                    </div>
                </div>

                <span style="font-size:20px">📅</span>
            </div>

            <div class="customer-product">
                <div>
                    <div class="customer-product-name">
                        Pantau Status Pesanan
                    </div>

                    <div class="customer-product-description">
                        Periksa kode PO dan status pesananmu.
                    </div>
                </div>

                <span style="font-size:20px">📦</span>
            </div>

            <p class="customer-product-description" style="margin-top:14px;line-height:1.8">
                Pastikan tanggal pengambilan sesuai sebelum menyelesaikan pre-order.
            </p>
        </div>

    </div>
</div>

@endsection
