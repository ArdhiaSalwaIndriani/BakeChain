@extends('customer.layout')

@section('title', 'Keranjang Saya')
@section('subtitle', 'Periksa kembali produk dan jumlah pesanan sebelum melanjutkan.')

@push('styles')
<style>
    .cart-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        padding: 20px 0;
        border-bottom: 1px solid var(--border);
    }
    .cart-item:first-child { padding-top: 0; }
    .cart-name { margin-bottom: 6px; font-size: 17px; font-weight: 700; overflow-wrap: anywhere; }
    .cart-subtotal { margin-top: 6px; font-size: 14px; }

    .cart-controls { display: flex; flex-direction: column; gap: 10px; align-items: flex-end; }
    .cart-qty { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .cart-qty label { color: var(--muted); font-size: 13px; font-weight: 600; }
    .cart-qty input {
        width: 80px;
        padding: 9px 10px;
        border: 1px solid var(--border);
        border-radius: 10px;
        font-size: 14px;
    }
    .cart-qty input:focus { outline: 0; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(169, 29, 42, .1); }

    .cart-total { margin-top: 24px; }
    .cart-total strong { display: block; margin-top: 4px; color: var(--primary); font-size: 23px; font-weight: 800; }
    .cart-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 24px; }
    .cart-inactive-note {
        margin-top: 8px;
        padding: 8px 10px;
        border-radius: 8px;
        background: #fef3f2;
        border: 1px solid #fecdca;
        color: #b42318;
        font-size: 12px;
        font-weight: 600;
    }
    .c-btn-disabled,
    .c-btn-disabled:hover {
        background: #e4e7ec;
        border-color: #d0d5dd;
        color: #667085;
        cursor: not-allowed;
    }

    @media (max-width: 650px) {
        .cart-item { align-items: stretch; flex-direction: column; gap: 14px; }
        .cart-controls { align-items: stretch; }
        .cart-actions { flex-direction: column; }
        .cart-actions .c-btn { width: 100%; }
    }
</style>
@endpush

@section('content')
    <section class="c-card">
        @if (count($cart) > 0)
            @foreach ($cart as $id => $item)
                <article class="cart-item">
                    <div>
                        <p class="cart-name">{{ $item['nama_produk'] }}</p>

                        <p class="c-muted">
                            Harga: Rp{{ number_format($item['harga'], 0, ',', '.') }} / {{ $item['satuan'] }}
                        </p>

                        <p class="c-price cart-subtotal">
                            Subtotal: Rp{{ number_format($item['harga'] * $item['jumlah'], 0, ',', '.') }}
                        </p>

                        @if (! ($item['is_active'] ?? true))
                            <p class="cart-inactive-note">
                                Produk ini sedang dinonaktifkan oleh toko dan tidak dapat dipesan. Hapus produk untuk melanjutkan checkout.
                            </p>
                        @endif
                    </div>

                    <div class="cart-controls">
                        @if ($item['is_active'] ?? true)
                            <form action="{{ route('customer.cart.update', $id) }}" method="POST" class="cart-qty">
                                @csrf
                                @method('PATCH')

                                <label for="jumlah-{{ $id }}">Jumlah</label>
                                <input id="jumlah-{{ $id }}" type="number" name="jumlah" min="1" max="999" value="{{ $item['jumlah'] }}" required>
                                <button class="c-btn c-btn-light" type="submit">Ubah</button>
                            </form>
                        @endif

                        <form action="{{ route('customer.cart.remove', $id) }}" method="POST">
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="c-btn c-btn-danger">Hapus Produk</button>
                        </form>
                    </div>
                </article>
            @endforeach

            <div class="cart-total">
                <p class="c-muted">Total sementara</p>
                <strong>Rp{{ number_format($total, 0, ',', '.') }}</strong>
            </div>

            <div class="cart-actions">
                <a href="{{ route('customer.products') }}" class="c-btn c-btn-light">+ Tambah Produk</a>
                @if ($hasInactiveItems ?? false)
                    <button type="button" class="c-btn c-btn-disabled" disabled>Hapus Produk Nonaktif untuk Checkout</button>
                @else
                    <a href="{{ route('customer.checkout') }}" class="c-btn">Lanjut ke Checkout</a>
                @endif
            </div>
        @else
            <div class="c-empty">
                <h3>Keranjang Masih Kosong</h3>
                <p class="c-muted">Yuk, pilih produk bakery yang kamu butuhkan!</p>
                <a href="{{ route('customer.products') }}" class="c-btn">Lihat Katalog Produk</a>
            </div>
        @endif
    </section>
@endsection