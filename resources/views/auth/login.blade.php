<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | BakeChain</title>

<style>
*{margin:0;padding:0;box-sizing:border-box}


body {
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 25px;
    background: linear-gradient(135deg, #D40000, #B60000 50%, #8C0000);
    position: relative;
    overflow-x: hidden;
}

body:before,
body:after {
    content: "";
    position: fixed;
    border-radius: 50%;
    filter: blur(2px);
    pointer-events: none;
}

body:before {
    width: 380px;
    height: 380px;
    top: -120px;
    left: -100px;
    background: radial-gradient(circle, #F9F7FA65, transparent 70%);
}

body:after {
    width: 450px;
    height: 450px;
    right: -120px;
    bottom: -180px;
    background: radial-gradient(circle, #D4000060, transparent 70%);
}

.container {
    width: 900px;
    max-width: 100%;
    display: grid;
    grid-template-columns: 1fr .9fr;
    position: relative;
    z-index: 1;
    border: 1px solid #ffffff75;
    overflow: hidden;
    background: #F9F7FA25;
    backdrop-filter: blur(22px);
    -webkit-backdrop-filter: blur(22px);
    box-shadow: 0 25px 70px #43000045;
}

.login {
    padding: 40px 45px;
    background: #F9F7FAF2;
}

.brand {
    font-size: 22px;
    font-weight: 700;
    color: #B60000;
}

.heading {
    margin: 27px 0 22px;
}

h1 {
    font-size: 27px;
    color: #302727;
}


.subtitle{
    font-size:12px;
    color:#817878;
    line-height:1.7;
}

.field{margin-bottom:16px}

label{
    display:block;
    font-size:12px;
    font-weight:600;
    margin-bottom:7px;
}

input,select{
    width:100%;
    height:44px;
    padding:0 13px;
    border:1px solid #e2dada;
    border-radius:0;
    background:#fff;
    font:12px 'Inter',sans-serif;
    outline:none;
}

input:focus,select:focus{
    border-color:#B60000;
    box-shadow:0 0 0 3px #B6000015;
}

button{
    width:100%;
    height:46px;
    border:1px solid #ffffff40;
    border-radius:0;
    color:white;
    background:linear-gradient(110deg,#D40000,#8C0000);
    font:600 13px 'Inter',sans-serif;
    cursor:pointer;
    transition:.2s;
}

button:hover{
    filter:brightness(1.12);
    transform:translateY(-1px);
}

.error{
    background:#ffe9e9;
    color:#8C0000;
    padding:10px;
    font-size:12px;
    margin-bottom:15px;
}

.register-link{
    text-align:center;
    font-size:11px;
    color:#817878;
    margin-top:17px;
}

.register-link a{
    color:#B60000;
    text-decoration:none;
    font-weight:600;
}

.note{
    text-align:center;
    font-size:10px;
    color:#999;
    margin-top:20px;
}

.welcome{
    padding:42px;
    display:flex;
    flex-direction:column;
    justify-content:center;
    color:white;
    position:relative;
    overflow:hidden;
    background:linear-gradient(145deg,#D40000B8,#8C0000D9);
    backdrop-filter:blur(18px);
    -webkit-backdrop-filter:blur(18px);
    border-left:1px solid #ffffff45;
}

.welcome:before{
    content:"";
    position:absolute;
    width:260px;height:260px;
    right:-120px;top:-100px;
    border:1px solid #ffffff40;
    border-radius:50%;
    box-shadow:0 0 0 25px #ffffff08,0 0 0 50px #ffffff06;
}

.welcome-content{
    position:relative;
    z-index:1;
}

.tag{
    display:inline-block;
    border:1px solid #ffffff70;
    padding:7px 12px;
    font-size:9px;
    letter-spacing:.5px;
}

.welcome h2{
    font-size:29px;
    line-height:1.5;
    margin:24px 0 14px;
}

.welcome p{
    font-size:12px;
    line-height:2;
    color:#fff2f2;
}

.line{
    width:42px;
    height:4px;
    background:#F9F7FA;
    margin-top:24px;
}

@media(max-width:650px){
    body{padding:15px}
    .container{grid-template-columns:1fr}
    .login,.welcome{padding:30px 25px}
    .heading{margin:25px 0 22px}
    .welcome h2{font-size:25px}
}
</style>
</head>

<body>
<div class="container">

    <section class="login">
        <div class="brand">BakeChain.</div>

        <div class="heading">
            <h1>Welcome Back!</h1>
            <p class="subtitle">
                Masuk ke akun BakeChain kamu.
            </p>
        </div>

        @if($errors->any())
            <div class="error">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ url('/login') }}" method="POST">
            @csrf

            <div class="field">
                <label for="role">Jenis Akun</label>

                <select id="role" name="role" required>
                    <option value="pemilik"
                        @selected(old('role', 'pemilik') === 'pemilik')>
                        Pemilik UMKM
                    </option>

                    <option value="customer"
                        @selected(old('role') === 'customer')>
                        Customer
                    </option>

                    <option value="supplier"
                        @selected(old('role') === 'supplier')>
                        Supplier
                    </option>

                    <option value="admin"
                        @selected(old('role') === 'admin')>
                        Admin
                    </option>
                </select>
            </div>

            <div class="field">
                <label for="email">Email</label>

                <input
                    id="email"
                    type="email"
                    name="email"
                    placeholder="Masukkan email kamu"
                    value="{{ old('email') }}"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="field">
                <label for="password">Password</label>

                <input
                    id="password"
                    type="password"
                    name="password"
                    placeholder="Masukkan password kamu"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit">
                Masuk ke Akun →
            </button>
        </form>

        <p class="register-link">
            Belum punya akun Customer?
            <a href="{{ route('customer.register') }}">
                Daftar di sini
            </a>
        </p>

        <p class="note">
            © {{ date('Y') }} BakeChain
        </p>
    </section>

    <section class="welcome">
        <div class="welcome-content">
            <span class="tag">BAKERY MANAGEMENT SYSTEM</span>

            <h2>Bisnis Bakery, Lebih Teratur.</h2>

            <p>
                Kelola bahan baku, pantau persediaan, atur produksi,
                dan pesan produk bakery dalam satu platform praktis.
            </p>

            <div class="line"></div>
        </div>
    </section>

</div>
</body>
</html>