@extends('pemilik.layout')

@section('title', 'Riwayat')
@section('heading', 'Riwayat Operasional')
@section('subtitle', 'Tinjau kembali catatan pembelian bahan dan kegiatan produksi.')

@section('content')
<div class="owner-ops">
    <section class="owner-ops-card">
        <div class="owner-ops-card-heading">
            <div>
                <h2>Riwayat Pembelian Bahan</h2>
                <p>{{ count($purchases) }} catatan pembelian</p>
            </div>
            <a class="owner-ops-text-link" href="{{ route('pemilik.pembelian.index') }}">Kelola pembelian</a>
        </div>
        <div class="owner-ops-table-wrap">
            <table class="owner-ops-table">
                <thead><tr><th>Tanggal</th><th>Bahan</th><th>Supplier</th><th>Jumlah</th><th>Estimasi</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse(collect($purchases)->sortByDesc('tanggal') as $purchase)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($purchase['tanggal'])->format('d/m/Y') }}</td>
                            <td><strong>{{ $purchase['material_nama'] }}</strong></td>
                            <td>{{ $purchase['supplier_nama'] }}</td>
                            <td>{{ number_format((float) $purchase['jumlah'], 0, ',', '.') }} {{ $purchase['satuan'] }}</td>
                            <td>{{ ($purchase['total_estimasi'] ?? null) === null ? '-' : 'Rp '.number_format((float) $purchase['total_estimasi'], 0, ',', '.') }}</td>
                            <td><span class="owner-ops-badge">{{ $purchase['status'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><p class="owner-ops-empty">Belum ada pembelian yang dicatat.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="owner-ops-card">
        <div class="owner-ops-card-heading">
            <div>
                <h2>Riwayat Produksi</h2>
                <p>{{ count($productions) }} catatan produksi</p>
            </div>
            <a class="owner-ops-text-link" href="{{ route('pemilik.produksi.index') }}">Kelola produksi</a>
        </div>
        <div class="owner-ops-table-wrap">
            <table class="owner-ops-table">
                <thead><tr><th>Tanggal</th><th>Produk</th><th>Jumlah hasil</th><th>Bahan yang digunakan</th></tr></thead>
                <tbody>
                    @forelse(collect($productions)->sortByDesc('tanggal') as $production)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($production['tanggal'])->format('d/m/Y') }}</td>
                            <td><strong>{{ $production['produk_nama'] }}</strong></td>
                            <td>{{ number_format((int) $production['jumlah'], 0, ',', '.') }}</td>
                            <td>
                                @foreach($production['bahan_terpakai'] as $used)
                                    <span class="owner-ops-badge">{{ $used['material_nama'] }} · {{ $used['kode_batch'] }} · {{ rtrim(rtrim(number_format((float) $used['jumlah'], 3, ',', '.'), '0'), ',') }} {{ $used['satuan'] }}</span>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><p class="owner-ops-empty">Belum ada produksi yang dicatat.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
