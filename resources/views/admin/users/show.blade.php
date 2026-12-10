@extends('admin.layout')

@section('title', 'Detail Pengguna')
@section('heading', 'Detail Pengguna')
@section('subtitle', 'Informasi akun pengguna yang terdaftar di BakeChain.')

@section('content')
@php
    $isSelf = $user->id === auth()->id();
    $deleteMessage = 'Hapus pengguna '.$user->name.'? Tindakan ini tidak dapat dibatalkan.'
        .(($preOrderCount ?? 0) > 0 ? ' Pengguna ini memiliki '.$preOrderCount.' Pre-Order yang ikut terhapus.' : '');
    $fmt = fn ($date) => $date ? $date->locale('id')->translatedFormat('j F Y H:i') : '-';
@endphp

<div class="panel">
    <div class="panel-heading">
        <h3>
            {{ $user->name }}
            @if ($isSelf)
                <span class="self-tag">Kamu</span>
            @endif
        </h3>
        <span class="badge role-{{ $user->role }}">{{ $user->roleLabel() }}</span>
    </div>

    <dl class="kv">
        <dt>ID Pengguna</dt>
        <dd>#{{ $user->id }}</dd>

        <dt>Nama Lengkap</dt>
        <dd>{{ $user->name }}</dd>

        <dt>Email</dt>
        <dd>{{ $user->email }}</dd>

        <dt>Role</dt>
        <dd>{{ $user->roleLabel() }}</dd>
        
        <dt>Status Akun</dt>
        <dd>
            @if ($user->is_active)
                <span class="badge" style="background:#ecfdf3;color:#027a48">Aktif</span>
            @else
                <span class="badge" style="background:#fef3f2;color:#b42318">Nonaktif</span>
            @endif
        </dd>

        <dt>Terdaftar Pada</dt>
        <dd>{{ $fmt($user->created_at) }}</dd>

        <dt>Terakhir Diperbarui</dt>
        <dd>{{ $fmt($user->updated_at) }}</dd>

        @if ($preOrderCount !== null)
            <dt>Total Pre-Order</dt>
            <dd>{{ $preOrderCount }} pesanan</dd>
        @endif
        
    </dl>

    <div class="actions">
        <a class="btn btn-light" href="{{ route('admin.users.index') }}">← Kembali</a>
        <a class="btn" href="{{ route('admin.users.edit', $user) }}">Ubah Pengguna</a>

        <form action="{{ route('admin.users.destroy', $user) }}"
              method="POST"
              onsubmit="return confirm(@js($deleteMessage))">
            @csrf
            @method('DELETE')
            <button type="submit"
                    class="btn btn-danger"
                    @disabled(! auth()->user()->can('delete', $user))
                    @if ($isSelf) title="Kamu tidak bisa menghapus akunmu sendiri" @endif>
                Hapus Pengguna
            </button>
        </form>
    </div>
</div>
@endsection