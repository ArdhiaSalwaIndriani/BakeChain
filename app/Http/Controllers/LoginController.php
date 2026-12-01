<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class LoginController extends Controller
{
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

            $request->session()->forget('cart');

            return redirect()->route(Auth::user()->dashboardRoute());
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
}