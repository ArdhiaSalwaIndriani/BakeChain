@extends('customer.layout')

@section('title', 'Checkout Pesanan')
@section('subtitle', 'Periksa pesananmu dan tentukan tanggal pengambilan produk.')

@push('styles')
<style>
    .order-line {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 15px;
        padding: 15px 0;
        border-bottom: 1px solid var(--border);
    }
    .order-line:first-of-type { padding-top: 0; }
    .order-line strong { font-size: 14px; overflow-wrap: anywhere; }
    .order-line .c-price { font-size: 14px; white-space: nowrap; }

    .order-total { display: flex; justify-content: space-between; align-items: center; gap: 15px; margin-top: 20px; font-weight: 700; }
    .order-total .c-price { font-size: 23px; text-align: right; }

    @media (max-width: 600px) {
        .order-line { flex-direction: column; gap: 6px; }
        .order-total { align-items: flex-start; flex-direction: column; }
        .order-total .c-price { text-align: left; }
    }
</style>
@endpush

@section('content')
    <a href="{{ route('customer.cart') }}" class="c-back">&larr; Kembali ke Keranjang</a>

    <form action="{{ route('customer.checkout.store') }}" method="POST">
        @csrf

        <section class="c-card">
            <h2>Ringkasan Pesanan</h2>

            @foreach ($cart as $item)
                <div class="order-line">
                    <div>
                        <strong>{{ $item['nama_produk'] }}</strong>
                        <p class="c-muted" style="margin-top:6px">
                            {{ $item['jumlah'] }} {{ $item['satuan'] }}
                            × Rp{{ number_format($item['harga'], 0, ',', '.') }}
                        </p>
                    </div>

                    <p class="c-price">Rp{{ number_format($item['harga'] * $item['jumlah'], 0, ',', '.') }}</p>
                </div>
            @endforeach

            <div class="order-total">
                <span>Total Pesanan</span>
                <span class="c-price">Rp{{ number_format($total, 0, ',', '.') }}</span>
            </div>
        </section>

        <section class="c-card c-field">
            <h2>Jadwal Pengambilan</h2>

            <label for="tanggal_pengambilan">Tanggal Pengambilan Produk</label>
            <input
                type="date"
                id="tanggal_pengambilan"
                name="tanggal_pengambilan"
                min="{{ now()->addDay()->toDateString() }}"
                value="{{ old('tanggal_pengambilan') }}"
                required
            >

            <p class="c-hint">
                Pilih tanggal pengambilan sesuai kebutuhan. Pastikan tanggal yang dipilih
                sesuai dengan jadwal yang tersedia dari pihak bakery.
            </p>
        </section>

        <button type="submit" class="c-btn c-btn-block">Buat Pesanan (Pre-Order)</button>
    </form>
@endsection