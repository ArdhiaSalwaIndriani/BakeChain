<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | BakeChain Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bakechain-ui.css') }}">
    <style>

        :root {
            --red: #a91d2a;
            --red-dark: #8d1722;
            --red-soft: #fff1f2;
            --bg: #f5f7fa;
            --surface: #ffffff;
            --line: #e7ebf0;
            --text: #202938;
            --muted: #667085;
            --sidebar: 240px;
            --radius: 24px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter',sans-serif;
            background: var(--bg);
            color: var(--text);
            font-size: 14px;
            line-height: 1.6;
        }

        button,input,select,textarea {
            font: inherit;
        }

        a {
            color: inherit;
        }

        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: var(--sidebar);
            background: #fff;
            border-right: 1px solid var(--line);
            padding: 26px 16px 18px;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            z-index: 100;
            box-shadow: 6px 0 24px rgba(32,41,56,.025);
        }

        .brand {
            display: flex;
            align-items: center;
            padding: 0 12px 22px;
            margin-bottom: 18px;
            border-bottom: 1px solid #edf0f3;
            color: var(--red);
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        .brand span {
            color: #d98790;
        }

        .section-title {
            padding: 0 12px;
            margin: 10px 0 8px;
            color: #98a0ad;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .menu-link,.logout-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            min-height: 46px;
            padding: 0 13px;
            margin: 3px 0;
            border: 0;
            border-radius: 14px;
            background: transparent;
            color: #667085;
            text-decoration: none;
            text-align: left;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: .18s ease;
        }

        .menu-link:hover,.logout-btn:hover {
            background: #f8f9fb;
            color: var(--red);
        }

        .menu-link.active {
            background: var(--red-soft);
            color: var(--red);
            font-weight: 750;
            box-shadow: inset 3px 0 0 var(--red);
        }

        .menu-icon {
            display: grid;
            place-items: center;
            width: 20px;
            height: 20px;
            flex: 0 0 20px;
            font-size: 15px;
        }

        .sidebar-bottom {
            margin-top: auto;
            padding-top: 14px;
            border-top: 1px solid #edf0f3;
        }

        .main {
            margin-left: var(--sidebar);
            min-height: 100vh;
            padding: 30px 34px 44px;
            background: var(--bg);
        }

        .page-shell {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 28px;
            padding-bottom: 22px;
            margin-bottom: 26px;
            border-bottom: 1px solid var(--line);
        }

        .topbar-left {
            min-width: 0;
        }

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 7px;
            color: #98a0ad;
            font-size: 11px;
            font-weight: 600;
        }

        .breadcrumb a {
            text-decoration: none;
            color: #98a0ad;
            transition: .15s ease;
        }

        .breadcrumb a:hover {
            color: var(--red);
        }

        .breadcrumb-current {
            color: #667085;
        }

        .breadcrumb-separator {
            color: #c2c7cf;
        }

        .topbar-title {
            border: 0;
            padding: 0;
        }

        .topbar h1 {
            font-size: 30px;
            line-height: 1.2;
            font-weight: 800;
            letter-spacing: -.7px;
            color: var(--text);
        }

        .topbar p {
            margin-top: 6px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.6;
        }

        .profile-wrap {
            position: relative;
            flex: 0 0 auto;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 11px;
            width: 230px;
            min-height: 58px;
            padding: 8px 11px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: 0 4px 16px rgba(32,41,56,.035);
            cursor: pointer;
            text-align: left;
            color: var(--text);
            transition: .18s ease;
        }

        .profile:hover,.profile[aria-expanded="true"] {
            border-color: #e0a5ac;
            box-shadow: 0 7px 22px rgba(169,29,42,.08);
        }

        .avatar {
            display: grid;
            place-items: center;
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            border-radius: 12px;
            background: var(--red);
            color: #fff;
            font-size: 14px;
            font-weight: 800;
            overflow: hidden;
        }

        .profile-text {
            display: flex;
            flex-direction: column;
            gap: 1px;
            flex: 1;
            min-width: 0;
        }

        .profile-name {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 12px;
            font-weight: 800;
            color: var(--text);
        }

        .profile-role {
            display: block;
            font-size: 10px;
            font-weight: 600;
            color: var(--muted);
        }

        .profile-arrow {
            color: var(--red);
            font-size: 16px;
            font-weight: 800;
            transition: transform .18s ease;
        }

        .profile[aria-expanded="true"] .profile-arrow {
            transform: rotate(180deg);
        }

        .profile-menu {
            display: none;
            position: absolute;
            right: 0;
            top: calc(100% + 9px);
            width: 260px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: 0 18px 40px rgba(32,41,56,.12);
            overflow: hidden;
            z-index: 1000;
        }

        .profile-menu.open {
            display: block;
        }

        .profile-summary {
            padding: 17px 18px;
            border-bottom: 1px solid #edf0f3;
        }

        .profile-summary strong {
            display: block;
            color: var(--text);
            font-size: 13px;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .profile-summary small {
            display: block;
            margin-top: 4px;
            color: var(--muted);
            font-size: 11px;
            overflow-wrap: anywhere;
        }

        .profile-item {
            display: flex;
            align-items: center;
            gap: 9px;
            width: 100%;
            padding: 13px 18px;
            border: 0;
            background: #fff;
            color: var(--red);
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            text-align: left;
            cursor: pointer;
        }

        .profile-item:hover {
            background: var(--red-soft);
        }

        .content {
            min-width: 0;
        }

        .role-badge {
            display: inline-flex;
            align-items: center;
            min-height: 28px;
            padding: 0 10px;
            border-radius: 999px;
            border: 1px solid #e4e8ee;
            background: #f8f9fb;
            color: #667085;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .role-badge.role-admin {
            background: #fff0f1;
            border-color: #f2c7cb;
            color: var(--red);
        }

        .role-badge.role-pemilik {
            background: #fff1f2;
            border-color: #f0d2d5;
            color: #a91d2a;
        }

        .role-badge.role-supplier {
            background: #fff8e8;
            border-color: #f0dfad;
            color: #8a5a00;
        }

        .role-badge.role-customer {
            background: #f2f8f2;
            border-color: #d9e8d9;
            color: #28652b;
        }

        .mobile-menu-toggle,.sidebar-overlay {
            display: none;
        }

        .admin-banner {
            border-radius: 24px;
        }

        .admin-stat,.admin-panel,.users-panel,.detail-card,.form-card {
            border-radius: 22px;
        }

        .main {
            padding: 28px 24px 40px;
        }

        .topbar h1 {
            font-size: 27px;
        }

        .profile {
            width: 210px;
        }

        :root {
            --sidebar: 0px;
        }

        .sidebar {
            width: 272px;
            transform: translateX(-100%);
            transition: transform .22s ease;
            box-shadow: 18px 0 40px rgba(32,41,56,.16);
        }

        body.sidebar-open .sidebar {
            transform: translateX(0);
        }

        .sidebar-overlay {
            position: fixed;
            inset: 0;
            background: rgba(20,25,35,.32);
            z-index: 90;
        }

        body.sidebar-open .sidebar-overlay {
            display: block;
        }

        .mobile-menu-toggle {
            display: grid;
            place-items: center;
            position: fixed;
            top: 16px;
            left: 16px;
            width: 42px;
            height: 42px;
            border: 1px solid var(--line);
            border-radius: 13px;
            background: #fff;
            color: var(--text);
            box-shadow: 0 7px 20px rgba(32,41,56,.08);
            z-index: 120;
            font-size: 18px;
            cursor: pointer;
        }

        .main {
            margin-left: 0;
            padding: 76px 18px 34px;
        }

        .topbar {
            align-items: flex-start;
            gap: 16px;
            flex-direction: column;
        }

        .profile {
            width: 100%;
            min-width: 220px;
        }

        .profile-wrap {
            width: 100%;
        }

        .profile-menu {
            left: 0;
            right: auto;
            width: 100%;
        }

        .main {
            padding: 72px 14px 28px;
        }

        .topbar h1 {
            font-size: 24px;
        }

        .breadcrumb {
            font-size: 10px;
        }

        .content {
            width: 100%;
        }
    </style>
    @stack('styles')
</head>
<body>
    <button class="mobile-menu-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false" aria-controls="appSidebar">☰</button>
    <div class="sidebar-overlay" data-sidebar-close></div>

    @php
        $adminUser = auth()->user();
        $usersUrl = \Illuminate\Support\Facades\Route::has('admin.users.index') ? route('admin.users.index') : '#';
        $isUsersPage = request()->routeIs('admin.users.*');
    @endphp

    <aside class="sidebar" id="appSidebar">
        <div class="brand">BakeChain<span>.</span></div>

        <div class="section-title">MENU UTAMA</div>
        <a class="menu-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
            <span class="menu-icon">▦</span>
            <span>Dashboard</span>
        </a>

        <div class="section-title">MANAJEMEN PENGGUNA</div>
        <a class="menu-link {{ $isUsersPage ? 'active' : '' }}" href="{{ $usersUrl }}">
            <span class="menu-icon">♙</span>
            <span>Kelola Pengguna</span>
        </a>

        <div class="sidebar-bottom">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="logout-btn">
                    <span class="menu-icon">↪</span>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </aside>

    <main class="main">
        <div class="page-shell">
            <header class="topbar">
                <div class="topbar-left">
                    <nav class="breadcrumb" aria-label="Breadcrumb">
                        <a href="{{ route('admin.dashboard') }}">Admin</a>
                        <span class="breadcrumb-separator">/</span>
                        @if($isUsersPage)
                            <a href="{{ $usersUrl }}">Kelola Pengguna</a>
                            @if(request()->routeIs('admin.users.show'))
                                <span class="breadcrumb-separator">/</span>
                                <span class="breadcrumb-current">Detail Pengguna</span>
                            @elseif(request()->routeIs('admin.users.create'))
                                <span class="breadcrumb-separator">/</span>
                                <span class="breadcrumb-current">Tambah Pengguna</span>
                            @elseif(request()->routeIs('admin.users.edit'))
                                <span class="breadcrumb-separator">/</span>
                                <span class="breadcrumb-current">Ubah Pengguna</span>
                            @else
                                <span class="breadcrumb-current">Daftar</span>
                            @endif
                        @else
                            <span class="breadcrumb-current">Dashboard</span>
                        @endif
                    </nav>
                    <div class="topbar-title">
                        <h1>@yield('heading', 'Dashboard Admin')</h1>
                        @hasSection('subtitle')
                            <p>@yield('subtitle')</p>
                        @endif
                    </div>
                </div>

                <div class="profile-wrap" id="profileWrap">
                    <button type="button" class="profile" id="profileButton" aria-expanded="false" aria-controls="profileMenu">
                        <span class="avatar">{{ strtoupper(substr($adminUser->name, 0, 1)) }}</span>
                        <span class="profile-text">
                            <span class="profile-name">{{ $adminUser->name }}</span>
                            <span class="profile-role">Admin</span>
                        </span>
                        <span class="profile-arrow">⌄</span>
                    </button>

                    <div class="profile-menu" id="profileMenu">
                        <div class="profile-summary">
                            <strong>{{ $adminUser->name }}</strong>
                            <small>{{ $adminUser->email }}</small>
                            <small>Admin</small>
                        </div>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button class="profile-item" type="submit">↪ <span>Logout</span></button>
                        </form>
                    </div>
                </div>
            </header>

            <section class="content">
                @yield('content')
            </section>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded',function(){
            const wrap=document.getElementById('profileWrap');
            const button=document.getElementById('profileButton');
            const menu=document.getElementById('profileMenu');
            const toggle=document.querySelector('.mobile-menu-toggle');
            const overlay=document.querySelector('[data-sidebar-close]');
            const sidebar=document.getElementById('appSidebar');
            function closeSidebar(){document.body.classList.remove('sidebar-open');if(toggle)toggle.setAttribute('aria-expanded','false');if(toggle&&window.innerWidth<=760)toggle.textContent='☰'}
            if(button){button.addEventListener('click',function(){const open=menu.classList.toggle('open');button.setAttribute('aria-expanded',open?'true':'false')})}
            document.addEventListener('click',function(event){if(wrap&&!wrap.contains(event.target)){menu.classList.remove('open');button.setAttribute('aria-expanded','false')}if(sidebar&&toggle&&window.innerWidth<=760&&!sidebar.contains(event.target)&&!toggle.contains(event.target)&&!event.target.closest('[data-sidebar-close]')){}});
            document.addEventListener('keydown',function(event){if(event.key==='Escape'){menu.classList.remove('open');button.setAttribute('aria-expanded','false');closeSidebar()}});
            if(toggle){toggle.addEventListener('click',function(){const open=document.body.classList.toggle('sidebar-open');toggle.setAttribute('aria-expanded',String(open));toggle.textContent=open?'×':'☰'})}
            if(overlay){overlay.addEventListener('click',closeSidebar)}
            if(sidebar){sidebar.querySelectorAll('a').forEach(function(link){link.addEventListener('click',closeSidebar)})}
            window.addEventListener('resize',function(){if(window.innerWidth>760)closeSidebar()});
        });
    </script>
    @stack('scripts')
</body>
</html>
