<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Http\Requests\Pemilik\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function profile(Request $request): View
    {
        return view('pemilik.profil', [
            'nama' => $request->user()->name,
            'email' => $request->user()->email,
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $request->user()->update([
            'name' => $data['nama'],
            'email' => $data['email'],
        ]);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function settings(Request $request): View
    {
        return view('pemilik.pengaturan-akun', [
            'nama' => $request->user()->name,
            'email' => $request->user()->email,
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $password = $request->validated('password');

        $request->user()->update(['password' => $password]);
        Auth::logoutOtherDevices($password);
        $request->session()->regenerate();

        return back()->with('success', 'Password berhasil diubah.');
    }
}