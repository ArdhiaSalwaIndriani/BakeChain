@extends('pemilik.layout')

@section('title', 'Stok Bahan')
@section('heading', 'Monitoring Stok Bahan')
@section('subtitle', 'Pantau persediaan, batas minimum, dan batch yang mendekati kedaluwarsa.')

@section('content')
@php
    $stockRows = collect($materials)->map(function (array $material) use ($batches): array {
        $materialBatches = collect($batches)->where('material_id', $material['id']);
        $available = $materialBatches
            ->filter(fn (array $batch): bool => filled($batch['tanggal_kedaluwarsa'])
                && $batch['tanggal_kedaluwarsa'] >= now()->toDateString())
            ->sum(fn (array $batch): float => (float) ($batch['jumlah_sisa'] ?? $batch['jumlah']));

        return [
            'material' => $material,
            'available' => $available,
            'batch_count' => $materialBatches
                ->filter(fn (array $batch): bool => filled($batch['tanggal_kedaluwarsa'])
                    && $batch['tanggal_kedaluwarsa'] >= now()->toDateString()
                    && (float) ($batch['jumlah_sisa'] ?? $batch['jumlah']) > 0)
                ->count(),
            'is_low' => $available <= (float) $material['stok_minimum'],
        ];
    });
    $lowStockCount = $stockRows->where('is_low', true)->count();
    $nearExpiryBatches = collect($batches)
        ->filter(fn (array $batch): bool => (float) ($batch['jumlah_sisa'] ?? $batch['jumlah']) > 0
            && filled($batch['tanggal_kedaluwarsa'])
            && $batch['tanggal_kedaluwarsa'] <= now()->addDays(30)->toDateString())
        ->sortBy('tanggal_kedaluwarsa')
        ->values();
    $expiredCount = $nearExpiryBatches->filter(
        fn (array $batch): bool => $batch['tanggal_kedaluwarsa'] < now()->toDateString()
    )->count();
@endphp

<div class="owner-ops">
    <div class="owner-ops-grid">
        <div class="owner-ops-stat"><span>Jenis bahan</span><strong>{{ count($materials) }}</strong></div>
        <div class="owner-ops-stat"><span>Bahan di bawah minimum</span><strong>{{ $lowStockCount }}</strong></div>
        <div class="owner-ops-stat"><span>Batch kedaluwarsa</span><strong>{{ $expiredCount }}</strong></div>
        <div class="owner-ops-stat"><span>Batch kedaluwarsa ≤ 30 hari</span><strong>{{ $nearExpiryBatches->count() }}</strong></div>
    </div>

    <section class="owner-ops-card">
        <div class="owner-ops-card-heading">
            <div>
                <h2>Ringkasan Persediaan</h2>
                <p>Stok yang dapat digunakan dihitung dari sisa batch yang belum kedaluwarsa.</p>
            </div>
            <a class="owner-ops-link-button owner-ops-button-secondary" href="{{ route('pemilik.batch.index') }}">Kelola batch</a>
        </div>
        <div class="owner-ops-table-wrap">
            <table class="owner-ops-table">
                <thead><tr><th>Bahan baku</th><th>Stok tersedia</th><th>Stok minimum</th><th>Batch dapat digunakan</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($stockRows as $row)
                        <tr>
                            <td><strong>{{ $row['material']['nama'] }}</strong><br><small>{{ $row['material']['kategori'] }}</small></td>
                            <td>{{ rtrim(rtrim(number_format($row['available'], 3, ',', '.'), '0'), ',') }} {{ $row['material']['satuan'] }}</td>
                            <td>{{ number_format((float) $row['material']['stok_minimum'], 0, ',', '.') }} {{ $row['material']['satuan'] }}</td>
                            <td>{{ $row['batch_count'] }}</td>
                            <td>
                                @if($row['is_low'])
                                    <span class="owner-ops-badge owner-ops-badge-danger">Stok menipis</span>
                                @else
                                    <span class="owner-ops-badge owner-ops-badge-success">Aman</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><p class="owner-ops-empty">Belum ada bahan baku. <a class="owner-ops-text-link" href="{{ route('pemilik.bahan-baku.index') }}">Tambah bahan baku</a></p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="owner-ops-card">
        <div class="owner-ops-card-heading">
            <div>
                <h2>Monitoring Kedaluwarsa</h2>
                <p>Daftar diurutkan menurut tanggal kedaluwarsa terdekat untuk membantu penerapan FEFO.</p>
            </div>
            <a class="owner-ops-text-link" href="{{ route('pemilik.produksi.index') }}">Catat produksi</a>
        </div>
        <div class="owner-ops-table-wrap">
            <table class="owner-ops-table">
                <thead><tr><th>Kode batch</th><th>Bahan</th><th>Sisa stok</th><th>Kedaluwarsa</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($nearExpiryBatches as $batch)
                        @php($expired = $batch['tanggal_kedaluwarsa'] < now()->toDateString())
                        <tr>
                            <td><strong>{{ $batch['kode_batch'] }}</strong></td>
                            <td>{{ $batch['material_nama'] }}</td>
                            <td>{{ rtrim(rtrim(number_format((float) ($batch['jumlah_sisa'] ?? $batch['jumlah']), 3, ',', '.'), '0'), ',') }} {{ $batch['satuan'] }}</td>
                            <td>{{ $batch['tanggal_kedaluwarsa'] ? \Illuminate\Support\Carbon::parse($batch['tanggal_kedaluwarsa'])->format('d/m/Y') : 'Belum diisi' }}</td>
                            <td>
                                <span class="owner-ops-badge {{ $expired ? 'owner-ops-badge-danger' : 'owner-ops-badge-warning' }}">
                                    {{ !$batch['tanggal_kedaluwarsa'] ? 'Tanggal belum diisi' : ($expired ? 'Kedaluwarsa' : 'Prioritaskan FEFO') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><p class="owner-ops-empty">Tidak ada batch yang mendekati kedaluwarsa.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
