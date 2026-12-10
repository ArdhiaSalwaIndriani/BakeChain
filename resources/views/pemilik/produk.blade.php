@extends('pemilik.layout')

@section('title', 'Produk Bakery')
@section('heading', 'Kelola Produk Bakery')
@section('subtitle', 'Atur produk, harga jual, satuan, dan resep bahan baku.')

@section('content')
@php
    $formIngredients = old('bahan', $product['bahan'] ?? [['material_id' => '', 'jumlah' => '']]);
@endphp

<div class="owner-ops">
    <div class="owner-ops-toolbar">
        <p>Produk bakery aktif dapat langsung dipesan Customer. Produk nonaktif akan menampilkan keterangan tidak tersedia di halaman Customer.</p>
        <span>{{ count($products) }} produk terdaftar</span>
    </div>

    @if(session('success'))
        <div class="owner-ops-notice">{{ session('success') }}</div>
    @endif
    @error('produk')<div class="owner-ops-warning">{{ $message }}</div>@enderror
    @error('bahan')<div class="owner-ops-warning">{{ $message }}</div>@enderror

    @if(count($materials) === 0)
        <div class="owner-ops-warning">
            Tambahkan bahan baku terlebih dahulu agar resep produk dapat digunakan untuk pengelolaan FEFO.
            <a class="owner-ops-text-link" href="{{ route('pemilik.bahan-baku.index') }}">Kelola bahan baku</a>
        </div>
    @endif

    <section class="owner-ops-card">
        <div class="owner-ops-card-heading">
            <div>
                <h2>{{ $product ? 'Ubah Produk' : 'Tambah Produk' }}</h2>
                <p>Resep menentukan bahan yang dipakai dan diambil dari batch terdekat kedaluwarsanya.</p>
            </div>
        </div>

        <form action="{{ $product ? route('pemilik.produk.update', $product['id']) : route('pemilik.produk.store') }}" method="POST">
            @csrf
            @if($product)
                @method('PUT')
            @endif

            <div class="owner-ops-fields">
                <div class="owner-ops-field">
                    <label for="nama">Nama produk *</label>
                    <input id="nama" name="nama" maxlength="100" value="{{ old('nama', $product['nama'] ?? '') }}" required>
                    @error('nama')<p class="owner-ops-error">{{ $message }}</p>@enderror
                </div>
                <div class="owner-ops-field">
                    <label for="kategori">Kategori *</label>
                    <input id="kategori" name="kategori" maxlength="100" value="{{ old('kategori', $product['kategori'] ?? '') }}" placeholder="Roti, kue, pastry..." required>
                    @error('kategori')<p class="owner-ops-error">{{ $message }}</p>@enderror
                </div>
                <div class="owner-ops-field">
                    <label for="harga">Harga jual (Rp) *</label>
                    <input id="harga" name="harga" type="number" min="0" max="999999999" step="1" value="{{ old('harga', $product['harga'] ?? '') }}" required>
                    @error('harga')<p class="owner-ops-error">{{ $message }}</p>@enderror
                </div>
                <div class="owner-ops-field">
                    <label for="satuan">Satuan jual *</label>
                    <select id="satuan" name="satuan" required>
                        @foreach(['pcs', 'loyang', 'box', 'pack'] as $unit)
                            <option value="{{ $unit }}" @selected(old('satuan', $product['satuan'] ?? 'pcs') === $unit)>{{ $unit }}</option>
                        @endforeach
                    </select>
                    @error('satuan')<p class="owner-ops-error">{{ $message }}</p>@enderror
                </div>
                <div class="owner-ops-field owner-ops-field-wide">
                    <label for="is_active">Status produk *</label>
                    @php $selectedStatus = (string) old('is_active', ($product['is_active'] ?? true) ? '1' : '0'); @endphp
                    <select id="is_active" name="is_active" required>
                        <option value="1" @selected($selectedStatus === '1')>Aktif (Dapat dipesan Customer)</option>
                        <option value="0" @selected($selectedStatus === '0')>Nonaktif (Tidak dapat dipesan Customer)</option>
                    </select>
                    @error('is_active')<p class="owner-ops-error">{{ $message }}</p>@enderror
                </div>
                <div class="owner-ops-field owner-ops-field-wide">
                    <label>Resep bahan per satu produk *</label>
                    <div id="ingredientRows">
                        @foreach($formIngredients as $index => $ingredient)
                            <div class="owner-ops-ingredient-row">
                                <div class="owner-ops-field">
                                    <label for="material-{{ $index }}">Bahan baku</label>
                                    <select id="material-{{ $index }}" name="bahan[{{ $index }}][material_id]" required>
                                        <option value="">Pilih bahan</option>
                                        @foreach($materials as $material)
                                            <option value="{{ $material['id'] }}" @selected(($ingredient['material_id'] ?? '') === $material['id'])>{{ $material['nama'] }} ({{ $material['satuan'] }})</option>
                                        @endforeach
                                    </select>
                                    @error("bahan.$index.material_id")<p class="owner-ops-error">{{ $message }}</p>@enderror
                                </div>
                                <div class="owner-ops-field">
                                    <label for="quantity-{{ $index }}">Jumlah per produk</label>
                                    <input id="quantity-{{ $index }}" name="bahan[{{ $index }}][jumlah]" type="number" min="0.001" max="999999" step="0.001" value="{{ old("bahan.$index.jumlah", $ingredient['jumlah'] ?? '') }}" required>
                                    @error("bahan.$index.jumlah")<p class="owner-ops-error">{{ $message }}</p>@enderror
                                </div>
                                <button class="owner-ops-button owner-ops-button-secondary remove-ingredient" type="button" aria-label="Hapus bahan">Hapus</button>
                            </div>
                        @endforeach
                    </div>
                    <button class="owner-ops-button owner-ops-button-secondary" id="addIngredient" type="button">Tambah bahan resep</button>
                </div>
            </div>

            <div class="owner-ops-actions">
                <button class="owner-ops-button" type="submit" @disabled(count($materials) === 0)>{{ $product ? 'Simpan Perubahan' : 'Tambah Produk' }}</button>
                @if($product)
                    <a class="owner-ops-link-button owner-ops-button-secondary" href="{{ route('pemilik.produk.index') }}">Batal</a>
                @endif
            </div>
        </form>
    </section>

    <section class="owner-ops-card">
        <div class="owner-ops-card-heading">
            <div>
                <h2>Daftar Produk</h2>
                <p>Produk dengan resep dapat dipilih pada pencatatan produksi.</p>
            </div>
        </div>
        <div class="owner-ops-table-wrap">
            <table class="owner-ops-table">
                <thead>
                    <tr><th>Produk</th><th>Resep</th><th>Harga</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse($products as $item)
                        <tr>
                            <td><strong>{{ $item['nama'] }}</strong><br><small>{{ $item['kategori'] }} · per {{ $item['satuan'] }}</small></td>
                            <td>
                                @foreach($item['bahan'] as $ingredient)
                                    <span class="owner-ops-badge">{{ $ingredient['material_nama'] }} · {{ rtrim(rtrim(number_format((float) $ingredient['jumlah'], 3, '.', ''), '0'), '.') }} {{ $ingredient['satuan'] }}</span>
                                @endforeach
                            </td>
                            <td>Rp {{ number_format((float) $item['harga'], 0, ',', '.') }}</td>
                            <td>
                                @if($item['is_active'])
                                    <span class="owner-ops-badge owner-ops-badge-success">Aktif</span>
                                @else
                                    <span class="owner-ops-badge owner-ops-badge-danger">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="owner-ops-actions">
                                    <a class="owner-ops-text-link" href="{{ route('pemilik.produk.edit', $item['id']) }}">Ubah</a>
                                    <form action="{{ route('pemilik.produk.status', $item['id']) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button class="owner-ops-text-link" type="submit">{{ $item['is_active'] ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </form>
                                    <form action="{{ route('pemilik.produk.destroy', $item['id']) }}" method="POST" onsubmit="return confirm('Hapus produk ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="owner-ops-text-link" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><p class="owner-ops-empty">Belum ada produk bakery.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<template id="ingredientTemplate">
    <div class="owner-ops-ingredient-row">
        <div class="owner-ops-field">
            <label>Bahan baku</label>
            <select name="bahan[__INDEX__][material_id]" required>
                <option value="">Pilih bahan</option>
                @foreach($materials as $material)
                    <option value="{{ $material['id'] }}">{{ $material['nama'] }} ({{ $material['satuan'] }})</option>
                @endforeach
            </select>
        </div>
        <div class="owner-ops-field">
            <label>Jumlah per produk</label>
            <input name="bahan[__INDEX__][jumlah]" type="number" min="0.001" max="999999" step="0.001" required>
        </div>
        <button class="owner-ops-button owner-ops-button-secondary remove-ingredient" type="button">Hapus</button>
    </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const rows = document.getElementById('ingredientRows');
    const template = document.getElementById('ingredientTemplate');
    let nextIndex = {{ count($formIngredients) }};

    document.getElementById('addIngredient').addEventListener('click', function () {
        rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', nextIndex++));
    });

    rows.addEventListener('click', function (event) {
        if (event.target.closest('.remove-ingredient') && rows.children.length > 1) {
            event.target.closest('.owner-ops-ingredient-row').remove();
        }
    });
});
</script>
@endsection
