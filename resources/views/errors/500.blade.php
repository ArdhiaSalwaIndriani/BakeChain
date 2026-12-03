@extends('errors.layout')

@section('code', '500')
@section('title', 'Terjadi kesalahan pada server')
@section('message')
    {{ $message ?? 'Terjadi kendala saat memproses permintaan. Silakan coba kembali.' }}
@endsection

@section('detail')
    @isset($reference)
        <div class="reference">
            Kode referensi: <strong>{{ $reference }}</strong><br>
            <small>Sebutkan kode ini saat melapor ke pengelola sistem.</small>
        </div>
    @endisset
@endsection

@section('retry', '1')