@extends('admin.layout')

@section('title', 'Kelola Pengguna')
@section('heading', 'Kelola Pengguna')
@section('subtitle', 'Lihat dan kelola akun pengguna sistem BakeChain.')

@section('content')
<div class="panel">
    <form method="GET" action="{{ route('admin.users.index') }}" class="filters">
        <div class="field">
            <label for="q">Cari</label>
            <input type="text" id="q" name="q" value="{{ $search }}" placeholder="Nama atau email">
        </div>

        <div class="field">
            <label for="role">Role</label>
            <select id="role" name="role">
                <option value="">Semua role ({{ $totalAll }})</option>
                @foreach (\App\Models\User::ROLE_LABELS as $key => $label)
                    <option value="{{ $key }}" @selected($role === $key)>{{ $label }} ({{ $roleCounts[$key] }})</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="btn">Terapkan</button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-light">Reset</a>
        <a href="{{ route('admin.users.create') }}" class="btn push-right">+ Tambah Pengguna</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Pengguna</th>
                    <th>Role</th>
                    <th>Terdaftar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $index => $user)
                    @php
                        $isSelf = $user->id === auth()->id();
                        $poCount = (int) ($preOrderCounts[$user->id] ?? 0);
                        $deleteMessage = 'Hapus pengguna '.$user->name.'? Tindakan ini tidak dapat dibatalkan.'
                            .($poCount > 0 ? ' Pengguna ini memiliki '.$poCount.' Pre-Order yang ikut terhapus.' : '');
                    @endphp
                    <tr>
                        <td>{{ $users->firstItem() + $index }}</td>
                        <td>
                            <strong>{{ $user->name }}</strong>
                            @if ($isSelf)
                                <span class="self-tag">Kamu</span>
                            @endif
                            <small>{{ $user->email }}</small>
                        </td>
                        <td>
                            <span class="badge role-{{ $user->role }}">{{ $user->roleLabel() }}</span>
                            @unless ($user->is_active)
                                <span class="self-tag" style="background:#fef3f2;color:#b42318">Nonaktif</span>
                            @endunless
                        </td>>
                        <td>{{ $user->created_at?->locale('id')->translatedFormat('j F Y') ?? '-' }}</td>
                        <td>
                            <div class="row-actions">
                                <a class="link" href="{{ route('admin.users.show', $user) }}">Detail</a>
                                <a class="link" href="{{ route('admin.users.edit', $user) }}">Ubah</a>

                                <form action="{{ route('admin.users.destroy', $user) }}"
                                      method="POST"
                                      onsubmit="return confirm(@js($deleteMessage))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="btn btn-sm btn-danger"
                                            @disabled(! auth()->user()->can('delete', $user))
                                            @if ($isSelf) title="Kamu tidak bisa menghapus akunmu sendiri" @endif>
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty">
                            @if ($search !== '' || $role)
                                Tidak ada pengguna yang cocok dengan pencarian atau filter.
                            @else
                                Belum ada pengguna terdaftar.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('admin._pager', ['paginator' => $users])
</div>
@endsection