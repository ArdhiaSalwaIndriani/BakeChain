<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi akses route berdasarkan role pengguna.
 *
 * Contoh pemakaian di route:
 *   ->middleware('role:admin')
 *   ->middleware('role:admin,pemilik')   // salah satu role cukup
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Belum login -> arahkan ke halaman login.
        if (! $user) {
            return redirect()->route('login');
        }

        // Sudah login dengan role yang tidak sesuai -> arahkan ke dashboard-nya.
        if (! $user->hasRole(...$roles)) {
            $dashboard = match ($user->role) {
                User::ROLE_ADMIN => 'admin.dashboard',
                User::ROLE_PEMILIK => 'pemilik.dashboard',
                User::ROLE_SUPPLIER => 'supplier.dashboard',
                User::ROLE_CUSTOMER => 'customer.dashboard',
                default => abort(403, 'Kamu tidak memiliki akses ke halaman ini.'),
            };

            return redirect()->route($dashboard);
        }

        return $next($request);
    }
}