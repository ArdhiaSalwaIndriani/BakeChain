@extends('pemilik.layout')

@section('title', 'Produksi')
@section('heading', 'Kelola Produksi')
@section('subtitle', 'Catat hasil produksi dan gunakan stok batch dengan urutan FEFO.')

@section('content')
<div class="owner-ops">
    @if(session('success'))
        <div class="owner-ops-notice">{{ session('success') }}</div>
    @endif
    @error('stok')<div class="owner-ops-warning">{{ $message }}</div>@enderror
    @error('produk_id')<div class="owner-ops-warning">{{ $message }}</div>@enderror

    @if(count($products) === 0)
        <div class="owner-ops-warning">
            Tambahkan produk beserta resep bahan bakunya sebelum mencatat produksi.
            <a class="owner-ops-text-link" href="{{ route('pemilik.produk.index') }}">Kelola produk bakery</a>
        </div>
    @endif

    <section class="owner-ops-card">
        <div class="owner-ops-card-heading">
            <div>
                <h2>Catat Produksi Baru</h2>
                <p>Sistem akan menghitung kebutuhan resep dan mengurangi batch yang tanggal kedaluwarsanya paling dekat.</p>
            </div>
        </div>
        <form action="{{ route('pemilik.produksi.store') }}" method="POST">
            @csrf
            <div class="owner-ops-fields">
                <div class="owner-ops-field">
                    <label for="produk_id">Produk *</label>
                    <select id="produk_id" name="produk_id" required>
                        <option value="">Pilih produk</option>
                        @foreach($products as $product)
                            <option value="{{ $product['id'] }}" @selected(old('produk_id') === $product['id'])>
                                {{ $product['nama'] }}{{ empty($product['bahan']) ? ' (belum ada resep)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="owner-ops-field">
                    <label for="jumlah">Jumlah hasil produksi *</label>
                    <input id="jumlah" name="jumlah" type="number" min="1" max="999999" step="1" value="{{ old('jumlah') }}" required>
                </div>
                <div class="owner-ops-field">
                    <label for="tanggal">Tanggal produksi *</label>
                    <input id="tanggal" name="tanggal" type="date" max="{{ now()->toDateString() }}" value="{{ old('tanggal', now()->toDateString()) }}" required>
                </div>
                <div class="owner-ops-field">
                    <label for="catatan">Catatan</label>
                    <input id="catatan" name="catatan" maxlength="255" value="{{ old('catatan') }}" placeholder="Catatan proses produksi">
                </div>
            </div>
            <div class="owner-ops-actions">
                <button class="owner-ops-button" type="submit" @disabled(count($products) === 0)>Simpan Produksi</button>
                <a class="owner-ops-link-button owner-ops-button-secondary" href="{{ route('pemilik.stok.index') }}">Lihat stok bahan</a>
            </div>
        </form>
    </section>

    <section class="owner-ops-card">
        <div class="owner-ops-card-heading">
            <div>
                <h2>Riwayat Produksi</h2>
                <p>{{ count($productions) }} catatan produksi</p>
            </div>
        </div>
        <div class="owner-ops-table-wrap">
            <table class="owner-ops-table">
                <thead><tr><th>Tanggal</th><th>Produk</th><th>Jumlah</th><th>Bahan dan batch terpakai (FEFO)</th></tr></thead>
                <tbody>
                    @forelse(collect($productions)->reverse() as $production)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($production['tanggal'])->format('d/m/Y') }}</td>
                            <td><strong>{{ $production['produk_nama'] }}</strong></td>
                            <td>{{ number_format((int) $production['jumlah'], 0, ',', '.') }}</td>
                            <td>
                                @foreach($production['bahan_terpakai'] as $used)
                                    <span class="owner-ops-badge">{{ $used['material_nama'] }} · {{ $used['kode_batch'] }} · {{ rtrim(rtrim(number_format((float) $used['jumlah'], 3, ',', '.'), '0'), ',') }} {{ $used['satuan'] }}</span>
                                @endforeach
                                @if($production['catatan'])
                                    <br><small>{{ $production['catatan'] }}</small>
                                @endif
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
