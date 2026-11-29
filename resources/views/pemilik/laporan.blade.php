@extends('pemilik.layout')

@section('title', 'Laporan Operasional')
@section('heading', 'Laporan Operasional')
@section('subtitle', 'Ringkasan persediaan, pembelian, produksi, dan pesanan.')

@section('content')
@php
    $lowStock = collect($materials)->filter(function (array $material) use ($batches): bool {
        $stock = collect($batches)
            ->where('material_id', $material['id'])
            ->filter(fn (array $batch): bool => filled($batch['tanggal_kedaluwarsa'])
                && $batch['tanggal_kedaluwarsa'] >= now()->toDateString())
            ->sum(fn (array $batch): float => (float) ($batch['jumlah_sisa'] ?? $batch['jumlah']));

        return $stock <= (float) $material['stok_minimum'];
    });
    $purchaseTotal = collect($purchases)->sum(
        fn (array $purchase): float => (float) ($purchase['total_estimasi'] ?? 0)
    );
    $orderStatuses = collect($orders)->countBy('status');
@endphp

<div class="owner-ops">
    <div class="owner-ops-toolbar">
        <p>Ringkasan berdasarkan data operasional di database.</p>
        <span>Diperbarui {{ now()->format('d/m/Y H:i') }}</span>
    </div>

    <div class="owner-ops-grid">
        <div class="owner-ops-stat"><span>Jenis bahan baku</span><strong>{{ count($materials) }}</strong></div>
        <div class="owner-ops-stat"><span>Stok di bawah minimum</span><strong>{{ $lowStock->count() }}</strong></div>
        <div class="owner-ops-stat"><span>Nilai estimasi pembelian</span><strong>Rp {{ number_format($purchaseTotal, 0, ',', '.') }}</strong></div>
        <div class="owner-ops-stat"><span>Jumlah produksi</span><strong>{{ number_format(collect($productions)->sum('jumlah'), 0, ',', '.') }}</strong></div>
    </div>

    <section class="owner-ops-card">
        <div class="owner-ops-card-heading">
            <div>
                <h2>Ringkasan Pre-Order</h2>
                <p>{{ count($orders) }} pesanan pelanggan</p>
            </div>
            <a class="owner-ops-text-link" href="{{ route('pemilik.pesanan.index') }}">Kelola pre-order</a>
        </div>
        <div class="owner-ops-grid">
            @forelse($orderStatuses as $status => $total)
                <div class="owner-ops-stat"><span>{{ $status }}</span><strong>{{ $total }}</strong></div>
            @empty
                <p class="owner-ops-empty">Belum ada pesanan untuk diringkas.</p>
            @endforelse
        </div>
        <p class="owner-ops-muted">Estimasi pembelian hanya menjumlahkan catatan yang memiliki harga per unit.</p>
    </section>

    <section class="owner-ops-card">
        <div class="owner-ops-card-heading">
            <div>
                <h2>Bahan yang Perlu Diperhatikan</h2>
                <p>Stok dihitung dari jumlah sisa batch.</p>
            </div>
            <a class="owner-ops-text-link" href="{{ route('pemilik.stok.index') }}">Buka monitoring stok</a>
        </div>
        <div class="owner-ops-table-wrap">
            <table class="owner-ops-table">
                <thead><tr><th>Bahan</th><th>Stok tersedia</th><th>Stok minimum</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($lowStock as $material)
                        @php
                            $stock = collect($batches)
                                ->where('material_id', $material['id'])
                                ->filter(fn (array $batch): bool => filled($batch['tanggal_kedaluwarsa'])
                                    && $batch['tanggal_kedaluwarsa'] >= now()->toDateString())
                                ->sum(fn (array $batch): float => (float) ($batch['jumlah_sisa'] ?? $batch['jumlah']));
                        @endphp
                        <tr>
                            <td><strong>{{ $material['nama'] }}</strong></td>
                            <td>{{ number_format($stock, 3, ',', '.') }} {{ $material['satuan'] }}</td>
                            <td>{{ number_format((float) $material['stok_minimum'], 0, ',', '.') }} {{ $material['satuan'] }}</td>
                            <td><span class="owner-ops-badge owner-ops-badge-danger">Stok menipis</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><p class="owner-ops-empty">Tidak ada bahan di bawah stok minimum.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
