<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use App\Models\PreOrder;
use App\Models\DetailPreOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerOrderController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Keranjang
    |--------------------------------------------------------------------------
    */

    public function cart()
    {
        $cart = session()->get('cart', []);
        $total = $this->calculateTotal($cart);

        return view('customer.cart', compact('cart', 'total'));
    }

    public function addToCart(Request $request, $id)
    {
        $request->validate([
            'jumlah' => 'required|integer|min:1|max:999',
        ]);

        $product = Produk::findOrFail($id);
        $cart = session()->get('cart', []);
        $jumlah = (int) $request->jumlah;

        if (isset($cart[$id])) {
            $jumlah += (int) $cart[$id]['jumlah'];
        }

        $cart[$id] = [
            'nama_produk' => $product->nama_produk,
            'harga' => (float) $product->harga,
            'satuan' => $product->satuan,
            'jumlah' => $jumlah,
        ];

        session()->put('cart', $cart);

        return redirect()
            ->route('customer.cart')
            ->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    // Mengubah jumlah produk
    public function updateCart(Request $request, $id)
    {
        $request->validate([
            'jumlah' => 'required|integer|min:1|max:999',
        ]);

        $cart = session()->get('cart', []);

        if (!isset($cart[$id])) {
            return redirect()
                ->route('customer.cart')
                ->withErrors(['cart' => 'Produk tidak ditemukan di keranjang.']);
        }

        $product = Produk::findOrFail($id);

        $cart[$id] = [
            'nama_produk' => $product->nama_produk,
            'harga' => (float) $product->harga,
            'satuan' => $product->satuan,
            'jumlah' => (int) $request->jumlah,
        ];

        session()->put('cart', $cart);

        return redirect()->route('customer.cart')
            ->with('success', 'Jumlah produk berhasil diperbarui.');
    }

    public function removeCart($id)
    {
        $cart = session()->get('cart', []);

        unset($cart[$id]);

        session()->put('cart', $cart);

        return redirect()->route('customer.cart')
            ->with('success', 'Produk berhasil dihapus dari keranjang.');
    }

    private function calculateTotal(array $cart): float
    {
        return collect($cart)->sum(function ($item) {
            return (float) $item['harga'] * (int) $item['jumlah'];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Checkout dan pembuatan Pre-Order
    |--------------------------------------------------------------------------
    */

    public function checkout()
    {
        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return redirect()
                ->route('customer.cart')
                ->withErrors(['cart' => 'Keranjang kamu masih kosong.']);
        }

        $cart = $this->refreshCart($cart);
        session()->put('cart', $cart);

        $total = $this->calculateTotal($cart);

        return view('customer.checkout', compact('cart', 'total'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal_pengambilan' => 'required|date|after:today',
        ]);

        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return redirect()
                ->route('customer.cart')
                ->withErrors(['cart' => 'Keranjang kamu masih kosong.']);
        }

        $cart = $this->refreshCart($cart);

        if (empty($cart)) {
            session()->forget('cart');

            return redirect()
                ->route('customer.cart')
                ->withErrors(['cart' => 'Produk tidak tersedia. Silakan pilih produk lagi.']);
        }

        $total = $this->calculateTotal($cart);
        $user = Auth::user();

        $order = DB::transaction(function () use (
            $cart,
            $total,
            $request,
            $user
        ) {
            $order = PreOrder::create([
                'user_id' => $user->id,
                'kode_po' => 'PO-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
                'nama_pelanggan' => $user->name,
                'tanggal_pesan' => now()->toDateString(),
                'tanggal_pengambilan' => $request->tanggal_pengambilan,
                'total_harga' => $total,
                'status' => 'menunggu',
            ]);

            foreach ($cart as $productId => $item) {
                DetailPreOrder::create([
                    'pre_order_id' => $order->id,
                    'produk_id' => $productId,
                    'nama_produk' => $item['nama_produk'],
                    'jumlah' => (int) $item['jumlah'],
                    'harga' => (float) $item['harga'],
                    'subtotal' => (float) $item['harga'] * (int) $item['jumlah'],
                ]);
            }

            return $order;
        });

        session()->forget('cart');

        return redirect()
            ->route('customer.orders.show', $order->id)
            ->with('success', 'Pre-Order berhasil dibuat. Simpan kode PO kamu.');
    }

    private function refreshCart(array $cart): array
    {
        $updatedCart = [];

        foreach ($cart as $id => $item) {
            $product = Produk::find($id);

            if (!$product) {
                continue;
            }

            $updatedCart[$product->id] = [
                'nama_produk' => $product->nama_produk,
                'harga' => (float) $product->harga,
                'satuan' => $product->satuan,
                'jumlah' => max(1, (int) $item['jumlah']),
            ];
        }

        return $updatedCart;
    }

    /*
    |--------------------------------------------------------------------------
    | Riwayat Pesanan
    |--------------------------------------------------------------------------
    */

    public function orders()
    {
        $orders = PreOrder::where('user_id', Auth::id())
            ->with('details')
            ->orderByDesc('created_at')
            ->get();

        return view('customer.orders', compact('orders'));
    }

    /*
    |--------------------------------------------------------------------------
    | Detail Pesanan
    |--------------------------------------------------------------------------
    */

    public function orderDetail($id)
    {
        // Customer hanya boleh melihat PO miliknya sendiri.
        $order = PreOrder::where('user_id', Auth::id())
            ->with('details.produk')
            ->findOrFail($id);

        return view('customer.order-detail', compact('order'));
    }
}