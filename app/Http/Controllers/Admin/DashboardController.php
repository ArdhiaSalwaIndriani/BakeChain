<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $grouped = User::query()
            ->select('role', DB::raw('COUNT(*) as total'))
            ->groupBy('role')
            ->pluck('total', 'role');

        $roleCounts = collect(User::ROLES)->mapWithKeys(
            fn (string $role) => [$role => (int) ($grouped[$role] ?? 0)]
        );

        $totalUsers = User::count();

        $recentUsers = User::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('roleCounts', 'totalUsers', 'recentUsers'));
    }
}