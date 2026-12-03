<?php

namespace App\Http\Controllers\Customer;

use App\Models\PreOrder;
use App\Models\Produk;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\Customer\RegisterCustomerRequest;

class CustomerAuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.customer-register');
    }

    public function register(RegisterCustomerRequest $request)
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'customer',
        ]);

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('customer.dashboard');
    }

    public function dashboard()
    {
        $customer = Auth::user();

        $orders = PreOrder::where('user_id', $customer->id)
            ->orderByDesc('id')
            ->get();

        $totalOrders = $orders->count();
        $processingOrders = $orders->whereIn('status', ['diproses', 'siap_diambil'])->count();
        $completedOrders = $orders->where('status', 'selesai')->count();

        $totalProducts = Produk::count();
        $products = Produk::orderBy('nama_produk')->limit(4)->get();

        return view('customer.dashboard', compact(
            'customer',
            'orders',
            'totalOrders',
            'processingOrders',
            'completedOrders',
            'totalProducts',
            'products',
        ));
    }
}