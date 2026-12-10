<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Http\Requests\Auth\LoginRequest;

class LoginController extends Controller
{
    public function store(LoginRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $role = $data['role'];

        $candidate = User::where('email', $data['email'])->where('role', $role)->first();

        if (
            $candidate
            && ! $candidate->is_active
        ) {
            return back()
                ->withInput($request->only('email', 'role'))
                ->withErrors(['email' => 'Akun kamu dinonaktifkan. Hubungi Admin.']);
        }

        if (Auth::attempt([
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $role,
            'is_active' => true,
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
        
        if ($request->boolean('idle')) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Sesi berakhir karena tidak ada aktivitas.']);
        }

        return redirect()->route('login');
    }
}