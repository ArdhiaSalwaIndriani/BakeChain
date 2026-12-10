@extends('customer.layout')

@section('title', 'Detail Produk')
@section('subtitle', 'Periksa produk sebelum menambahkannya ke keranjang.')

@push('styles')
<style>
    .detail-card {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        overflow: hidden;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 16px;
        box-shadow: 0 4px 14px rgba(28, 25, 23, .04);
    }
    .detail-thumb { display: flex; align-items: center; justify-content: center; min-height: 340px; background: #f4e8e2; font-size: 100px; }
    .detail-info { display: flex; flex-direction: column; justify-content: center; padding: 34px; }
    .detail-label { margin-bottom: 12px; color: var(--primary); font-size: 12px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; }
    .detail-info h2 { margin-bottom: 16px; font-size: 28px; font-weight: 800; line-height: 1.25; overflow-wrap: anywhere; }
    .detail-price { margin-bottom: 14px; font-size: 26px; }
    .detail-unit {
        display: inline-block;
        width: fit-content;
        margin-bottom: 20px;
        padding: 9px 13px;
        border-radius: 8px;
        background: var(--soft-primary);
        color: #6b3a31;
        font-size: 14px;
    }
    .detail-desc { margin-bottom: 24px; }
    .detail-unavailable-alert {
        margin-bottom: 18px;
        padding: 13px 15px;
        border-radius: 12px;
        background: #fef3f2;
        border: 1px solid #fecdca;
        color: #b42318;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.6;
    }
    .c-btn-disabled,
    .c-btn-disabled:hover {
        background: #e4e7ec;
        border-color: #d0d5dd;
        color: #667085;
        cursor: not-allowed;
    }

    @media (max-width: 650px) {
        .detail-card { grid-template-columns: 1fr; }
        .detail-thumb { min-height: 200px; font-size: 80px; }
        .detail-info { padding: 24px; }
        .detail-info h2 { font-size: 24px; }
    }
</style>
@endpush

@section('content')
    <a href="{{ route('customer.products') }}" class="c-back">&larr; Kembali ke Katalog</a>

    <section class="detail-card">
        <div class="detail-thumb" role="img" aria-label="Ilustrasi produk bakery">🥐</div>

        <div class="detail-info">
            <p class="detail-label">{{ $product->kategori ?: 'Produk Bakery' }}</p>

            <h2>{{ $product->nama_produk }}</h2>

            <p class="c-price detail-price">Rp{{ number_format($product->harga, 0, ',', '.') }}</p>

            <p class="detail-unit">Satuan: {{ $product->satuan }}</p>

            <p class="c-muted detail-desc">
                {{ $product->deskripsi ?: 'Produk '.$product->nama_produk.' tersedia untuk dipesan melalui BakeChain. Silakan lanjutkan pemesanan sesuai kebutuhanmu.' }}
            </p>

            @if ($product->is_active ?? true)
                <form action="{{ route('customer.cart.add', $product->id) }}" method="POST" class="c-field">
                    @csrf

                    <label for="jumlah">Jumlah</label>
                    <input id="jumlah" name="jumlah" type="number" min="1" max="999" value="{{ old('jumlah', 1) }}" required>

                    <button type="submit" class="c-btn c-btn-block" style="margin-top:14px">Tambah ke Keranjang</button>
                </form>
            @else
                <div class="detail-unavailable-alert">
                    Produk Sedang Dinonaktifkan: Produk ini sedang tidak tersedia dari pemilik toko sehingga tidak dapat dipesan saat ini.
                </div>
                <button type="button" class="c-btn c-btn-block c-btn-disabled" disabled>Tidak Dapat Dipesan</button>
            @endif
        </div>
    </section>
@endsection