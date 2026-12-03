@extends('pemilik.layout')

@section('title', 'Pre-Order')
@section('heading', 'Kelola Pre-Order')
@section('subtitle', 'Pantau pesanan pelanggan dan perbarui status pengerjaannya.')

@section('content')
<div class="owner-ops">
    @if(session('success'))
        <div class="owner-ops-notice">{{ session('success') }}</div>
    @endif
    @error('status')<div class="owner-ops-warning">{{ $message }}</div>@enderror

    <section class="owner-ops-card">
        <div class="owner-ops-card-heading">
            <div>
                <h2>Daftar Pre-Order</h2>
                <p>{{ count($orders) }} pesanan · ubah status sesuai perkembangan pesanan.</p>
                <p>Daftar ini mencakup pre-order Customer dan pesanan manual Pemilik.</p>
            </div>
        </div>
        <div class="owner-ops-table-wrap">
            <table class="owner-ops-table">
                <thead><tr><th>Pelanggan</th><th>Tanggal ambil</th><th>Produk</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse(collect($orders)->reverse() as $order)
                    @php $locked = in_array($order['status'], ['Selesai', 'Dibatalkan'], true); @endphp
                        <tr>
                            <td><strong>{{ $order['pelanggan'] }}</strong>
                                @if($order['catatan'])
                                    <br><small>{{ $order['catatan'] }}</small>
                                @endif
                            </td>
                            <td>{{ \Illuminate\Support\Carbon::parse($order['tanggal'])->format('d/m/Y') }}</td>
                            <td>{{ $order['produk'] }}<br><small>{{ number_format((int) $order['jumlah'], 0, ',', '.') }} pcs</small></td>
                            <td>Rp {{ number_format((float) $order['total'], 0, ',', '.') }}</td>
                            <td>
                                <form action="{{ route('pemilik.pesanan.status', $order['id']) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <label class="owner-ops-muted" for="status-{{ $order['id'] }}">Status</label>
                                    <select id="status-{{ $order['id'] }}" name="status" required @disabled($locked)>
                                        @foreach($statuses as $status)
                                            <option value="{{ $status }}" @selected($order['status'] === $status)>{{ $status }}</option>
                                        @endforeach
                                    </select>
                                    <button class="owner-ops-button" type="submit" @disabled($locked)>Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><p class="owner-ops-empty">Belum ada pre-order. Pesanan baru yang dicatat akan muncul di sini.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="owner-ops-actions">
            <a class="owner-ops-link-button owner-ops-button-secondary" href="{{ route('pemilik.dashboard') }}">Tambah pesanan manual</a>
        </div>
    </section>
</div>
@endsection
