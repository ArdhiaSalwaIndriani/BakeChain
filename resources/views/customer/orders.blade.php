@extends('customer.layout')

@section('title', 'Pesanan Saya')
@section('subtitle', 'Pantau pesanan Pre-Order dan statusnya melalui halaman ini.')

@push('styles')
<style>
    .order-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 15px;
        flex-wrap: wrap;
        padding-bottom: 17px;
        border-bottom: 1px solid var(--border);
    }
    .order-code { margin-bottom: 6px; font-size: 17px; font-weight: 700; }

    .order-info { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; padding: 20px 0; }
    .order-info .c-muted { margin-bottom: 6px; }
    .order-info strong { font-size: 15px; overflow-wrap: anywhere; }

    .order-foot {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
        padding-top: 17px;
        border-top: 1px solid var(--border);
    }
    .order-foot .c-price { margin-top: 4px; font-size: 20px; }

    @media (max-width: 650px) {
        .order-info { grid-template-columns: 1fr; gap: 14px; }
        .order-foot { align-items: stretch; }
        .order-foot .c-btn { width: 100%; }
    }
</style>
@endpush

@section('content')
    @forelse ($orders as $order)
        @php $status = $order->status ?? 'menunggu'; @endphp

        <article class="c-card">
            <div class="order-head">
                <div>
                    <p class="order-code">Kode PO: {{ $order->kode_po }}</p>
                    <p class="c-muted">Tanggal pesan: {{ \Carbon\Carbon::parse($order->tanggal_pesan)->format('d M Y') }}</p>
                </div>

                <span class="c-badge st-{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</span>
            </div>

            <div class="order-info">
                <div>
                    <p class="c-muted">Tanggal Pengambilan</p>
                    <strong>{{ \Carbon\Carbon::parse($order->tanggal_pengambilan)->format('d M Y') }}</strong>
                </div>

                <div>
                    <p class="c-muted">Jumlah Jenis Produk</p>
                    <strong>{{ $order->details->count() }} produk</strong>
                </div>

                <div>
                    <p class="c-muted">Total Pesanan</p>
                    <strong>Rp{{ number_format($order->total_harga, 0, ',', '.') }}</strong>
                </div>
            </div>

            <div class="order-foot">
                <div>
                    <p class="c-muted">Total harga</p>
                    <p class="c-price">Rp{{ number_format($order->total_harga, 0, ',', '.') }}</p>
                </div>

                <a href="{{ route('customer.orders.show', $order->id) }}" class="c-btn">Lihat Detail Pesanan</a>
            </div>
        </article>
    @empty
        <section class="c-card c-empty">
            <h3>Belum Ada Riwayat Pesanan</h3>
            <p class="c-muted">Pesanan yang kamu buat akan muncul di halaman ini.</p>
            <a href="{{ route('customer.products') }}" class="c-btn">Lihat Katalog Produk</a>
        </section>
    @endforelse
@endsection