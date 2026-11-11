<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Customer | BakeChain</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            background: #fff7f0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            color: #39251f;
        }

        .card {
            width: 100%;
            max-width: 440px;
            background: white;
            padding: 36px;
            border-radius: 20px;
            box-shadow: 0 10px 35px #542b2015;
        }

        .logo {
            text-align: center;
            color: #a52d32;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #88756d;
            font-size: 13px;
            margin-bottom: 28px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #e8d8ce;
            border-radius: 10px;
            outline: none;
            font: inherit;
            font-size: 13px;
            margin-bottom: 17px;
        }

        input:focus { border-color: #a52d32; }

        button {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 10px;
            background: #a52d32;
            color: white;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }

        button:hover { background: #842328; }

        .footer {
            text-align: center;
            font-size: 13px;
            margin-top: 20px;
            color: #88756d;
        }

        a { color: #a52d32; text-decoration: none; font-weight: 600; }

        .error {
            background: #fff0f0;
            color: #a52d32;
            padding: 12px;
            border-radius: 8px;
            font-size: 12px;
            margin-bottom: 18px;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo">BakeChain 🍞</div>
        <p class="subtitle">Buat akun untuk mulai memesan produk bakery</p>

        @if ($errors->any())
            <div class="error">
                <ul style="padding-left: 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('customer.register.store') }}" method="POST">
            @csrf

            <label for="name">Nama Lengkap</label>
            <input type="text" id="name" name="name"
                   value="{{ old('name') }}"
                   placeholder="Masukkan nama lengkap"
                   autocomplete="name" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email"
                   value="{{ old('email') }}"
                   placeholder="nama@email.com"
                   autocomplete="email" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   placeholder="Minimal 8 karakter"
                   autocomplete="new-password" required>

            <label for="password_confirmation">Konfirmasi Password</label>
            <input type="password" id="password_confirmation"
                   name="password_confirmation"
                   placeholder="Ulangi password"
                   autocomplete="new-password" required>

            <button type="submit">Daftar Sekarang</button>
        </form>

        <p class="footer">
            Sudah punya akun?
            <a href="{{ route('login') }}">Masuk di sini</a>
        </p>
    </div>
</body>
</html>