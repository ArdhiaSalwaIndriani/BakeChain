@extends('admin.layout')

@section('title', 'Dashboard')
@section('heading', 'Dashboard Admin')

@section('content')
@php
    $roleColors = [
        'admin' => '#c21e35',
        'pemilik' => '#8b5cf6',
        'supplier' => '#3b82f6',
        'customer' => '#16a34a',
    ];

    $roleIcons = [
        'admin' => ['▦', 'icon-red'],
        'pemilik' => ['◷', 'icon-purple'],
        'supplier' => ['↗', 'icon-blue'],
        'customer' => ['♙', 'icon-green'],
    ];

    $chartMaximum = max(1, (int) $roleCounts->max());
    $roleTotal = $roleCounts->count();
@endphp

<style>
    .admin-dashboard { display: flex; flex-direction: column; gap: 24px; color: #172033; }
    .admin-dashboard * { box-sizing: border-box; }

    .admin-dashboard .welcome-banner {
        position: relative; overflow: hidden; display: flex; align-items: center;
        min-height: 170px; padding: 32px 36px; border-radius: 22px; color: #fff;
        background: linear-gradient(120deg, #a90f25 0%, #d51f36 58%, #ed4755 100%);
        box-shadow: 0 12px 28px rgba(190, 24, 48, 0.16);
    }
    .admin-dashboard .welcome-banner::before,
    .admin-dashboard .welcome-banner::after {
        position: absolute; content: ""; border: 1px solid rgba(255,255,255,.13);
        border-radius: 50%; pointer-events: none;
    }
    .admin-dashboard .welcome-banner::before { width: 300px; height: 300px; right: -45px; top: -155px; }
    .admin-dashboard .welcome-banner::after { width: 230px; height: 230px; right: 70px; bottom: -175px; }
    .admin-dashboard .welcome-copy { position: relative; z-index: 1; }
    .admin-dashboard .eyebrow {
        display: inline-flex; align-items: center; gap: 8px; margin-bottom: 15px;
        font-size: 11px; font-weight: 800; letter-spacing: 1.8px; color: rgba(255,255,255,.85);
    }
    .admin-dashboard .eyebrow-dot { width: 7px; height: 7px; border-radius: 50%; background: #fff; }
    .admin-dashboard .welcome-banner h2 {
        margin: 0; color: #fff; font-size: clamp(23px, 3vw, 31px); line-height: 1.3;
        font-weight: 800; letter-spacing: -.7px;
    }
    .admin-dashboard .welcome-banner p { margin: 10px 0 0; color: rgba(255,255,255,.85); font-size: 14px; }

    .admin-dashboard .stats-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 18px; }
    .admin-dashboard .stat-card {
        min-width: 0; padding: 23px; border: 1px solid #e9edf3; border-radius: 18px; background: #fff;
        box-shadow: 0 5px 18px rgba(21,35,58,.035); transition: transform .2s ease, box-shadow .2s ease;
    }
    .admin-dashboard .stat-card:hover { transform: translateY(-3px); box-shadow: 0 12px 25px rgba(21,35,58,.08); }
    .admin-dashboard .stat-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 21px; }
    .admin-dashboard .stat-icon {
        display: flex; align-items: center; justify-content: center; width: 43px; height: 43px;
        flex-shrink: 0; border-radius: 13px; font-size: 20px;
    }
    .admin-dashboard .icon-red { color: #c21e35; background: #fff0f2; }
    .admin-dashboard .icon-blue { color: #2563eb; background: #eff6ff; }
    .admin-dashboard .icon-purple { color: #7c3aed; background: #f5f0ff; }
    .admin-dashboard .icon-green { color: #15803d; background: #f0fdf4; }
    .admin-dashboard .stat-tag { color: #8993a4; font-size: 11px; font-weight: 800; }
    .admin-dashboard .stat-label { margin: 0; color: #68758a; font-size: 13px; font-weight: 600; }
    .admin-dashboard .stat-value { margin: 7px 0 0; color: #182235; font-size: 32px; line-height: 1.1; font-weight: 800; letter-spacing: -1px; }

    .admin-dashboard .dashboard-grid { display: grid; grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr); gap: 20px; align-items: stretch; }
    .admin-dashboard .dashboard-panel {
        min-width: 0; overflow: hidden; border: 1px solid #e8edf3; border-radius: 19px;
        background: #fff; box-shadow: 0 5px 18px rgba(21,35,58,.035);
    }
    .admin-dashboard .panel-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; padding: 24px 25px 18px; }
    .admin-dashboard .panel-title { margin: 0; color: #172033; font-size: 16px; font-weight: 800; }
    .admin-dashboard .panel-link {
        display: inline-flex; align-items: center; gap: 5px; flex-shrink: 0; padding: 8px 11px;
        border-radius: 9px; color: #bd1930; background: #fff1f2; font-size: 12px; font-weight: 700; text-decoration: none;
    }
    .admin-dashboard .panel-link:hover { background: #ffe1e5; }

    .admin-dashboard .chart-wrap { position: relative; width: 100%; height: 240px; padding: 8px 18px 20px; }
    .admin-dashboard .chart-wrap svg { display: block; width: 100%; height: 100%; overflow: visible; }
    .admin-dashboard .chart-grid-line { stroke: #edf0f5; stroke-width: 1; }
    .admin-dashboard .chart-label { fill: #7c8798; font-size: 10px; font-family: inherit; }
    .admin-dashboard .chart-number { fill: #253148; font-size: 11px; font-weight: 700; font-family: inherit; }
    .admin-dashboard .chart-legend { display: flex; flex-wrap: wrap; gap: 10px 16px; padding: 0 25px 24px; }
    .admin-dashboard .legend-item { display: inline-flex; align-items: center; gap: 7px; color: #657186; font-size: 11px; }
    .admin-dashboard .legend-dot { width: 8px; height: 8px; flex-shrink: 0; border-radius: 3px; }

    .admin-dashboard .data-table { width: 100%; border-collapse: collapse; text-align: left; }
    .admin-dashboard .data-table th {
        padding: 12px 24px; color: #8993a4; background: #fafbfd; font-size: 10px; font-weight: 800;
        letter-spacing: .7px; text-transform: uppercase; white-space: nowrap;
    }
    .admin-dashboard .data-table td { padding: 15px 24px; border-top: 1px solid #f0f2f6; color: #465267; font-size: 12px; vertical-align: middle; }
    .admin-dashboard .data-table tbody tr:hover { background: #fafbfe; }
    .admin-dashboard .status-name { display: inline-flex; align-items: center; gap: 9px; color: #344054; font-weight: 600; white-space: nowrap; }
    .admin-dashboard .status-dot { width: 8px; height: 8px; flex-shrink: 0; border-radius: 50%; }
    .admin-dashboard .status-count { color: #172033; font-size: 13px; font-weight: 800; text-align: center; }
    .admin-dashboard .status-action { color: #bd1930; font-size: 12px; font-weight: 700; text-decoration: none; white-space: nowrap; }
    .admin-dashboard .status-action:hover { text-decoration: underline; }
    .admin-dashboard .user-name { color: #344054; font-weight: 700; }
    .admin-dashboard .user-email { display: block; margin-top: 3px; color: #8993a4; font-size: 11px; }
    .admin-dashboard .empty-state { padding: 42px 24px !important; color: #8993a4 !important; text-align: center; }

    @media (max-width: 1150px) {
        .admin-dashboard .stats-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .admin-dashboard .dashboard-grid { grid-template-columns: minmax(0, 1fr); }
    }

    @media (max-width: 640px) {
        .admin-dashboard { gap: 16px; }
        .admin-dashboard .welcome-banner { min-height: 140px; padding: 25px 22px; border-radius: 17px; }
        .admin-dashboard .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 11px; }
        .admin-dashboard .stat-card { padding: 16px; border-radius: 15px; }
        .admin-dashboard .stat-value { font-size: 27px; }
        .admin-dashboard .panel-header { padding: 20px 17px 16px; }
        .admin-dashboard .data-table th,
        .admin-dashboard .data-table td { padding: 13px 15px; }
        .admin-dashboard .chart-wrap { height: 205px; padding: 8px 10px 15px; }
        .admin-dashboard .chart-legend { padding-left: 18px; padding-right: 18px; }
        .admin-dashboard .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .admin-dashboard .recent-table { min-width: 480px; }
    }

    @media (max-width: 480px) {
        .admin-dashboard .stats-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="admin-dashboard">
    <section class="welcome-banner">
        <div class="welcome-copy">
            <div class="eyebrow">
                <span class="eyebrow-dot"></span>
                BAKECHAIN · ADMIN
            </div>
            <h2>Selamat datang, {{ auth()->user()->name }}</h2>
            <p>Kelola akun dan hak akses seluruh pengguna sistem.</p>
        </div>
    </section>

    <section class="stats-grid">
        <article class="stat-card">
            <div class="stat-top">
                <div class="stat-icon icon-red">▤</div>
                <span class="stat-tag">TOTAL</span>
            </div>
            <p class="stat-label">Total Pengguna</p>
            <h3 class="stat-value">{{ $totalUsers }}</h3>
        </article>

        @foreach (\App\Models\User::ROLE_LABELS as $role => $label)
            <article class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon {{ $roleIcons[$role][1] ?? 'icon-red' }}">{{ $roleIcons[$role][0] ?? '•' }}</div>
                    <span class="stat-tag">ROLE</span>
                </div>
                <p class="stat-label">{{ $label }}</p>
                <h3 class="stat-value">{{ $roleCounts[$role] }}</h3>
            </article>
        @endforeach
    </section>

    <section class="dashboard-grid">
        <article class="dashboard-panel">
            <div class="panel-header">
                <h3 class="panel-title">Grafik Distribusi Role</h3>
            </div>

            <div class="chart-wrap">
                <svg viewBox="0 0 340 205" role="img" aria-label="Grafik batang jumlah pengguna untuk setiap role">
                    @php
                        $chartLeft = 35;
                        $chartRight = 328;
                        $chartBottom = 158;
                        $chartHeight = $chartBottom - 20;
                        $slotWidth = ($chartRight - $chartLeft) / max(1, $roleTotal);
                        $barWidth = min(30, $slotWidth * 0.53);
                    @endphp

                    @for ($tick = 0; $tick <= 3; $tick++)
                        @php
                            $gridY = $chartBottom - ($chartHeight * $tick / 3);
                            $gridValue = (int) ceil($chartMaximum * $tick / 3);
                        @endphp
                        <line x1="{{ $chartLeft }}" y1="{{ $gridY }}" x2="{{ $chartRight }}" y2="{{ $gridY }}" class="chart-grid-line" />
                        <text x="{{ $chartLeft - 8 }}" y="{{ $gridY + 4 }}" class="chart-label" text-anchor="end">{{ $gridValue }}</text>
                    @endfor

                    @foreach (\App\Models\User::ROLE_LABELS as $role => $label)
                        @php
                            $total = (int) $roleCounts[$role];
                            $barX = $chartLeft + ($slotWidth * $loop->index) + (($slotWidth - $barWidth) / 2);
                            $barHeight = $chartHeight * ($total / $chartMaximum);
                            $barY = $chartBottom - $barHeight;
                        @endphp
                        <rect x="{{ $barX }}" y="{{ $barY }}" width="{{ $barWidth }}" height="{{ max(0, $barHeight) }}"
                              rx="5" fill="{{ $roleColors[$role] ?? '#c21e35' }}" />
                        <text x="{{ $barX + ($barWidth / 2) }}" y="{{ max(12, $barY - 8) }}" class="chart-number" text-anchor="middle">{{ $total }}</text>
                        <text x="{{ $barX + ($barWidth / 2) }}" y="178" class="chart-label" text-anchor="middle">{{ mb_strimwidth($label, 0, 11, '…') }}</text>
                    @endforeach
                </svg>
            </div>

            <div class="chart-legend">
                @foreach (\App\Models\User::ROLE_LABELS as $role => $label)
                    <span class="legend-item">
                        <span class="legend-dot" style="background: {{ $roleColors[$role] ?? '#c21e35' }}"></span>
                        {{ $label }}
                    </span>
                @endforeach
            </div>
        </article>

        <article class="dashboard-panel">
            <div class="panel-header">
                <h3 class="panel-title">Ringkasan Role</h3>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th style="text-align:center">Jumlah</th>
                            <th style="text-align:right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (\App\Models\User::ROLE_LABELS as $role => $label)
                            <tr>
                                <td>
                                    <span class="status-name">
                                        <span class="status-dot" style="background: {{ $roleColors[$role] ?? '#c21e35' }}"></span>
                                        {{ $label }}
                                    </span>
                                </td>
                                <td class="status-count">{{ $roleCounts[$role] }}</td>
                                <td style="text-align:right">
                                    <a class="status-action" href="{{ route('admin.users.index', ['role' => $role]) }}">Lihat →</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </article>
    </section>

    <section class="dashboard-panel">
        <div class="panel-header">
            <h3 class="panel-title">Pengguna Terbaru</h3>
            <a class="panel-link" href="{{ route('admin.users.index') }}">Lihat semua <span aria-hidden="true">→</span></a>
        </div>

        <div class="table-wrap">
            <table class="data-table recent-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Pengguna</th>
                        <th>Role</th>
                        <th>Terdaftar</th>
                        <th style="text-align:right">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentUsers as $index => $user)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <span class="user-name">{{ $user->name }}</span>
                                <span class="user-email">{{ $user->email }}</span>
                            </td>
                            <td><span class="badge role-{{ $user->role }}">{{ $user->roleLabel() }}</span></td>
                            <td>{{ $user->created_at?->locale('id')->translatedFormat('j F Y') ?? '-' }}</td>
                            <td style="text-align:right">
                                <a class="status-action" href="{{ route('admin.users.show', $user) }}">Buka →</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty-state">Belum ada pengguna terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection