@extends('admin.layout')

@section('title', 'Tambah Pengguna')
@section('heading', 'Tambah Pengguna')
@section('subtitle', 'Buat akun baru untuk Pemilik UMKM, Supplier, Customer, atau Admin.')

@section('content')
    @include('admin.users._form', ['user' => null])
@endsection