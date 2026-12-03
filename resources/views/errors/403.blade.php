@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses ditolak')
@section('message')
    @php
        $raw = $exception->getMessage();
        $custom = ($raw === '' || $raw === 'This action is unauthorized.') ? null : $raw;
    @endphp
    {{ $custom ?? 'Kamu tidak memiliki izin untuk melakukan aksi ini.' }}
@endsection