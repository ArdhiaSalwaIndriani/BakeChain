<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class LoginController extends Controller
{
    /**
     * Halaman tujuan setelah login berhasil, per role.
     */
    private const HOME = [
        User::ROLE_ADMIN => 'admin.dashboard',
        User::ROLE_PEMILIK => 'pemilik.dashboard',
        User::ROLE_SUPPLIER => 'supplier.dashboard',
        User::ROLE_CUSTOMER => 'customer.dashboard',
    ];

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $role = $data['role'];

        if (Auth::attempt([
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $role,
        ])) {
            $request->session()->regenerate();

            if ($role === User::ROLE_PEMILIK) {
                $this->startPemilikSession($request, Auth::user());
            } else {
                $request->session()->forget([
                    'pemilik_login',
                    'pemilik_nama',
                    'pemilik_email',
                    'pemilik_password_hash',
                ]);
            }

            return redirect()->route(self::HOME[$role]);
        }

        return back()
            ->withInput($request->only('email', 'role'))
            ->withErrors([
                'email' => 'Email atau password '.User::ROLE_LABELS[$role].' salah.',
            ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function startPemilikSession(Request $request, User $user): void
    {
        $request->session()->put('pemilik_login', true);
        $request->session()->put('pemilik_nama', $user->name);
        $request->session()->put('pemilik_email', $user->email);
    }
}
