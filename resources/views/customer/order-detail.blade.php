@extends('customer.layout')

@section('title', 'Detail Pesanan')
@section('subtitle', 'Periksa informasi dan status Pre-Order kamu.')

@push('styles')
<style>
    .od-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 15px; flex-wrap: wrap; }
    .od-code { margin-bottom: 6px; font-size: 20px; font-weight: 800; }
    .od-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; margin-top: 24px; }
    .od-grid .c-muted { margin-bottom: 6px; }
    .od-grid strong { overflow-wrap: anywhere; }

    .od-total { display: flex; justify-content: space-between; gap: 15px; margin-top: 22px; padding-top: 15px; border-top: 1px solid #edf0f4; font-weight: 700; }
    .od-total .c-price { font-size: 23px; }

    .od-note {
        padding: 15px;
        border-left: 4px solid var(--primary);
        border-radius: 12px;
        background: var(--surface);
        color: #475467;
        font-size: 14px;
        line-height: 1.7;
        box-shadow: 0 5px 20px rgba(24, 34, 48, .03);
    }

    @media (max-width: 700px) {
        .od-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
    @php $status = $order->status ?? 'menunggu'; @endphp

    <a href="{{ route('customer.orders') }}" class="c-back">&larr; Kembali ke Pesanan Saya</a>

    <section class="c-card">
        <div class="od-header">
            <div>
                <p class="od-code">PO: {{ $order->kode_po }}</p>
                <p class="c-muted">Tanggal pesan: {{ \Carbon\Carbon::parse($order->tanggal_pesan)->format('d M Y') }}</p>
            </div>

            <span class="c-badge st-{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</span>
        </div>

        <div class="od-grid">
            <div>
                <p class="c-muted">Nama Pemesan</p>
                <strong>{{ $order->nama_pelanggan }}</strong>
            </div>

            <div>
                <p class="c-muted">Tanggal Pengambilan</p>
                <strong>{{ \Carbon\Carbon::parse($order->tanggal_pengambilan)->format('d M Y') }}</strong>
            </div>
        </div>
    </section>

    <section class="c-card">
        <h2>Rincian Produk</h2>

        <div class="c-table-wrap">
            <table class="c-table">
                <thead>
                    <tr>
                        <th>Nama Produk</th>
                        <th class="c-num">Harga Satuan</th>
                        <th class="c-num">Jumlah</th>
                        <th class="c-num">Subtotal</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($order->details as $detail)
                        <tr>
                            <td>{{ $detail->nama_produk ?: ($detail->produk->nama_produk ?? 'Produk') }}</td>
                            <td class="c-num">Rp{{ number_format($detail->harga, 0, ',', '.') }}</td>
                            <td class="c-num">{{ $detail->jumlah }}</td>
                            <td class="c-num">Rp{{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="od-total">
            <span>Total Pesanan</span>
            <span class="c-price">Rp{{ number_format($order->total_harga, 0, ',', '.') }}</span>
        </div>
    </section>

    <div class="od-note">
        <strong>Informasi:</strong>
        Status pesanan akan berubah sesuai proses pengelolaan Pre-Order oleh pihak bakery.
        Pastikan kamu memperhatikan tanggal pengambilan yang tertera pada detail pesanan.
    </div>
@endsection