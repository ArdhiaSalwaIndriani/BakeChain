@extends('errors.layout')

@section('code', '429')
@section('title', 'Terlalu banyak percobaan')
@section('message')
    Kamu terlalu sering mencoba. Tunggu {{ $exception->getHeaders()['Retry-After'] ?? 60 }} detik, lalu coba lagi.
@endsection