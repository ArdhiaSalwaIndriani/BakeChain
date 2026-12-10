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
use App\Http\Requests\Customer\CartQuantityRequest;
use App\Http\Requests\Customer\CheckoutRequest;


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
        $products = Produk::whereIn('id', array_keys($cart))->get()->keyBy('id');
        $hasInactiveItems = false;

        foreach ($cart as $id => $item) {
            $product = $products->get((int) $id);
            $isActive = $product !== null && (bool) ($product->is_active ?? true);
            $cart[$id]['is_active'] = $isActive;

            if (! $isActive) {
                $hasInactiveItems = true;
            }
        }

        $total = $this->calculateTotal($cart);

        return view('customer.cart', compact('cart', 'total', 'hasInactiveItems'));
    }

    public function addToCart(CartQuantityRequest $request, $id)
    {
        $product = Produk::findOrFail($id);

        if (! ($product->is_active ?? true)) {
            return redirect()
                ->route('customer.products.show', $product->id)
                ->withErrors(['product' => 'Produk ' . $product->nama_produk . ' sedang dinonaktifkan dan tidak dapat dipesan.']);
        }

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

    public function updateCart(CartQuantityRequest $request, $id)
    {
        $cart = session()->get('cart', []);

        if (!isset($cart[$id])) {
            return redirect()
                ->route('customer.cart')
                ->withErrors(['cart' => 'Produk tidak ditemukan di keranjang.']);
        }

        $product = Produk::findOrFail($id);

        if (! ($product->is_active ?? true)) {
            unset($cart[$id]);
            session()->put('cart', $cart);

            return redirect()
                ->route('customer.cart')
                ->withErrors(['cart' => 'Produk ' . $product->nama_produk . ' sedang dinonaktifkan dan tidak dapat dipesan.']);
        }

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

        $originalCount = count($cart);
        $cart = $this->refreshCart($cart);
        session()->put('cart', $cart);

        if (empty($cart)) {
            return redirect()
                ->route('customer.cart')
                ->withErrors(['cart' => 'Produk di keranjang sedang dinonaktifkan atau tidak tersedia. Silakan pilih produk lain.']);
        }

        if (count($cart) < $originalCount) {
            return redirect()
                ->route('customer.cart')
                ->withErrors(['cart' => 'Sebagian produk di keranjang sedang dinonaktifkan dan telah dihapus dari keranjang.']);
        }

        $total = $this->calculateTotal($cart);

        return view('customer.checkout', compact('cart', 'total'));
    }

    public function store(CheckoutRequest $request) 
    {
        $this->authorize('create', PreOrder::class);
        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return redirect()
                ->route('customer.cart')
                ->withErrors(['cart' => 'Keranjang kamu masih kosong.']);
        }

        $originalCount = count($cart);
        $cart = $this->refreshCart($cart);

        if (empty($cart)) {
            session()->forget('cart');

            return redirect()
                ->route('customer.cart')
                ->withErrors(['cart' => 'Produk tidak tersedia atau sedang dinonaktifkan. Silakan pilih produk lagi.']);
        }

        if (count($cart) < $originalCount) {
            session()->put('cart', $cart);

            return redirect()
                ->route('customer.cart')
                ->withErrors(['cart' => 'Sebagian produk di keranjang sedang dinonaktifkan dan telah dihapus dari keranjang.']);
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

            if (! $product || ! ($product->is_active ?? true)) {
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
        $this->authorize('viewAny', PreOrder::class);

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
        $order = PreOrder::with('details.produk')->findOrFail($id);

        $this->authorize('view', $order);

        return view('customer.order-detail', compact('order'));
    }
}