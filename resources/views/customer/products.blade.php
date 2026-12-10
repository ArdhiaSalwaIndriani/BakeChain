@extends('customer.layout')

@section('title', 'Katalog Produk')
@section('subtitle', 'Temukan produk bakery yang kamu butuhkan dan pesan sesuai kebutuhanmu.')

@push('styles')
<style>
    .catalog-search { margin-bottom: 24px; }
    .catalog-search input {
        width: 100%;
        padding: 13px 16px;
        border: 1px solid var(--border);
        border-radius: 12px;
        background: var(--surface);
        font-size: 14px;
    }
    .catalog-search input:focus { outline: 0; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(169, 29, 42, .1); }

    .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 22px; }

    .product-card {
        overflow: hidden;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 16px;
        box-shadow: 0 4px 14px rgba(28, 25, 23, .04);
        transition: transform .2s, box-shadow .2s;
    }
    .product-card:hover { transform: translateY(-4px); box-shadow: 0 8px 20px rgba(28, 25, 23, .08); }
    .product-card.is-inactive { opacity: .88; background: #fafbfc; }
    .product-card.is-inactive:hover { transform: none; box-shadow: 0 4px 14px rgba(28, 25, 23, .04); }

    .product-thumb { display: flex; align-items: center; justify-content: center; height: 150px; background: #f4e8e2; font-size: 55px; }
    .product-body { padding: 20px; }
    .product-body h3 { margin-bottom: 10px; font-size: 18px; font-weight: 700; overflow-wrap: anywhere; }
    .product-body .c-price { margin-bottom: 6px; font-size: 20px; }
    .product-body .c-muted { margin-bottom: 16px; }
    .product-unavailable-badge {
        display: inline-block;
        margin-bottom: 10px;
        padding: 4px 10px;
        border-radius: 999px;
        background: #fef3f2;
        color: #b42318;
        font-size: 12px;
        font-weight: 700;
    }
    .product-unavailable-note {
        margin-bottom: 14px;
        padding: 10px 12px;
        border-radius: 10px;
        background: #fef3f2;
        border: 1px solid #fecdca;
        color: #b42318;
        font-size: 12px;
        line-height: 1.5;
    }
    .c-btn-disabled,
    .c-btn-disabled:hover {
        background: #e4e7ec;
        border-color: #d0d5dd;
        color: #667085;
        cursor: not-allowed;
    }
</style>
@endpush

@section('content')
    <div class="catalog-search">
        <input type="text" id="searchProduct" placeholder="Cari nama produk..." aria-label="Cari nama produk">
    </div>

    <section class="product-grid" id="productList">
        @forelse ($products as $product)
            @php $isActive = (bool) ($product->is_active ?? true); @endphp
            <article class="product-card {{ $isActive ? '' : 'is-inactive' }}" data-name="{{ strtolower($product->nama_produk) }}">
                <div class="product-thumb" role="img" aria-label="Ilustrasi produk bakery">🥐</div>

                <div class="product-body">
                    <h3>{{ $product->nama_produk }}</h3>
                    @if (! $isActive)
                        <span class="product-unavailable-badge">Produk Nonaktif</span>
                    @endif
                    <p class="c-price">Rp{{ number_format($product->harga, 0, ',', '.') }}</p>
                    <p class="c-muted">Satuan: {{ $product->satuan }}</p>

                    @if ($isActive)
                        <a href="{{ route('customer.products.show', $product->id) }}" class="c-btn c-btn-block">Lihat Detail</a>
                    @else
                        <p class="product-unavailable-note">Produk ini sedang dinonaktifkan oleh toko dan tidak dapat dipesan saat ini.</p>
                        <button type="button" class="c-btn c-btn-block c-btn-disabled" disabled>Tidak Dapat Dipesan</button>
                    @endif
                </div>
            </article>
        @empty
            <div class="c-card c-empty" style="grid-column: 1 / -1">
                <h3>Belum Ada Produk</h3>
                <p class="c-muted">Produk bakery belum tersedia saat ini.</p>
            </div>
        @endforelse
    </section>

    <p id="noResult" class="c-muted" hidden style="text-align:center;margin-top:20px">Produk yang dicari tidak ditemukan.</p>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('searchProduct');
        const cards = document.querySelectorAll('.product-card');
        const empty = document.getElementById('noResult');

        input.addEventListener('input', function () {
            const keyword = this.value.toLowerCase().trim();
            let visible = 0;

            cards.forEach(function (card) {
                const match = card.dataset.name.includes(keyword);
                card.hidden = !match;
                visible += match ? 1 : 0;
            });

            empty.hidden = cards.length === 0 || visible > 0;
        });
    });
</script>
@endpush