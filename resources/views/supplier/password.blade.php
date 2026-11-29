@extends('supplier.layout')

@section('title', 'Ubah Password')

@section('heading', 'Ubah Password')

@section('subtitle', 'Perbarui password akun Supplier untuk menjaga keamanan akun.')

@section('content')
    <div class="panel" style="max-width:650px">
        <div class="panel-heading">
            <h3>Keamanan Akun</h3>
        </div>

        @if ($errors->any())
            <div class="alert alert-error">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('supplier.password.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="field" style="margin-bottom:16px">
                <label for="current_password">Password Lama</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                @error('current_password')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field" style="margin-bottom:16px">
                <label for="password">Password Baru</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                @error('password')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field" style="margin-bottom:20px">
                <label for="password_confirmation">Konfirmasi Password Baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            </div>

            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <a class="btn btn-light" href="{{ route('supplier.profil') }}">Kembali</a>
                <button class="btn" type="submit">Simpan Password</button>
            </div>
        </form>
    </div>
@endsection
