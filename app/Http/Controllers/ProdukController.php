<?php

namespace App\Http\Controllers;

use App\Models\Produk;

class ProdukController extends Controller
{
    public function index()
    {
        $products = Produk::all();

        return view('customer.products', compact('products'));
    }

    // Menampilkan detail produk
    public function show($id)
    {
        $product = Produk::findOrFail($id);

        return view('customer.product-detail', compact('product'));
    }
}
