@extends('admin.layout')

@section('title', 'Ubah Pengguna')
@section('heading', 'Ubah Pengguna')
@section('subtitle', 'Perbarui informasi akun dan role pengguna.')

@section('content')
    @include('admin.users._form', ['user' => $user])
@endsection