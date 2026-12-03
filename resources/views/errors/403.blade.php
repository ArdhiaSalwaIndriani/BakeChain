@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses ditolak')
@section('message')
    @php
        $raw = $exception->getMessage();
        // Pesan bawaan Laravel berbahasa Inggris diganti pesan umum Indonesia.
        $custom = ($raw === '' || $raw === 'This action is unauthorized.') ? null : $raw;
    @endphp
    {{ $custom ?? 'Kamu tidak memiliki izin untuk melakukan aksi ini.' }}
@endsection