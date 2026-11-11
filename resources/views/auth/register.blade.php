@extends('layouts.auth')

@section('title', 'Daftar')
@section('subtitle', 'Buat akun mahasiswa untuk mulai mengelola keuangan.')

@section('content')
<form method="POST" action="{{ route('register.store') }}">
    @csrf
    <label for="name">Nama lengkap</label>
    <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" placeholder="Nama kamu">

    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="nama@email.com">

    <label for="password">Password</label>
    <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter">

    <label for="password_confirmation">Konfirmasi password</label>
    <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" placeholder="Ulangi password">

    <button class="btn" type="submit">Buat akun</button>
</form>
<p class="foot">Sudah punya akun? <a href="{{ route('login') }}">Login</a></p>
@endsection
