<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\Pemilik\OperasionalController as PemilikOperasionalController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\Supplier\SupplierController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::post('/login', [LoginController::class, 'store']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/pemilik/dashboard', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    return view('pemilik.dashboard', [
        'orders' => $request->session()->get('pesanan', []),
        'materials' => $request->session()->get('bahan_baku', []),
        'batches' => $request->session()->get('batch_bahan', []),
        'products' => $request->session()->get('produk_bakery', []),
        'purchases' => $request->session()->get('pembelian', []),
        'productions' => $request->session()->get('produksi', []),
    ]);
})->name('pemilik.dashboard');

Route::post('/pemilik/pesanan', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $productNames = array_values(array_unique(array_merge(
        array_column($request->session()->get('produk_bakery', []), 'nama'),
        ['Roti Cokelat', 'Roti Keju', 'Brownies', 'Kue Bolu']
    )));
    $data = $request->validate([
        'pelanggan' => 'required|string|max:100',
        'tanggal' => 'required|date',
        'produk' => ['required', Rule::in($productNames)],
        'jumlah' => 'required|integer|min:1|max:99999',
        'total' => 'required|integer|min:0|max:999999999',
        'catatan' => 'nullable|string|max:255',
    ]);

    $orders = $request->session()->get('pesanan', []);
    $orders[] = [
        'id' => (string) Str::uuid(),
        'pelanggan' => $data['pelanggan'],
        'tanggal' => $data['tanggal'],
        'produk' => $data['produk'],
        'jumlah' => $data['jumlah'],
        'total' => $data['total'],
        'catatan' => $data['catatan'] ?? '',
        'status' => 'Menunggu Konfirmasi',
    ];
    $request->session()->put('pesanan', $orders);

    return redirect()->route('pemilik.dashboard')
        ->with('success', 'Pesanan berhasil ditambahkan.');
})->name('pemilik.pesanan.store');

Route::get('/pemilik/profil', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    return view('pemilik.profil', [
        'nama' => $request->session()->get(
            'pemilik_nama',
            'Pemilik BakeChain'
        ),
        'email' => $request->session()->get(
            'pemilik_email',
            'pemilik@bakechain.com'
        ),
    ]);
})->name('pemilik.profil');

Route::put('/pemilik/profil', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $data = $request->validate([
        'nama' => 'required|string|max:100',
        'email' => 'required|email|max:150',
    ]);

    $request->session()->put('pemilik_nama', $data['nama']);
    $request->session()->put('pemilik_email', $data['email']);

    return back()->with('success', 'Profil berhasil diperbarui.');
})->name('pemilik.profil.update');

Route::get('/pemilik/pengaturan-akun', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    return view('pemilik.pengaturan-akun');
})->name('pemilik.pengaturan');

Route::put('/pemilik/pengaturan-akun', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $request->validate([
        'password_lama' => 'required|string',
        'password_baru' => 'required|string|min:8|confirmed',
    ]);

    $hash = $request->session()->get(
        'pemilik_password_hash',
        Hash::make('bakechain123')
    );

    if (! Hash::check($request->password_lama, $hash)) {
        return back()->withErrors([
            'password_lama' => 'Password lama tidak sesuai.',
        ]);
    }

    $request->session()->put(
        'pemilik_password_hash',
        Hash::make($request->password_baru)
    );

    return back()->with('success', 'Password berhasil diubah.');
})->name('pemilik.pengaturan.update');

Route::get('/pemilik/supplier', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    return view('pemilik.supplier', [
        'suppliers' => $request->session()->get('suppliers', []),
        'supplier' => null,
    ]);
})->name('pemilik.supplier.index');

Route::post('/pemilik/supplier', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $data = $request->validate([
        'nama' => 'required|string|max:100',
        'kontak' => 'nullable|string|max:100',
        'telepon' => 'nullable|string|max:30',
        'email' => 'nullable|email|max:150',
        'alamat' => 'nullable|string|max:255',
    ]);

    $suppliers = $request->session()->get('suppliers', []);
    $suppliers[] = ['id' => (string) Str::uuid()] + $data;
    $request->session()->put('suppliers', $suppliers);

    return redirect()->route('pemilik.supplier.index')
        ->with('success', 'Supplier berhasil ditambahkan.');
})->name('pemilik.supplier.store');

Route::get('/pemilik/supplier/{id}/edit', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $suppliers = $request->session()->get('suppliers', []);
    $supplier = collect($suppliers)->firstWhere('id', $id);
    abort_unless($supplier, 404);

    return view('pemilik.supplier', compact('suppliers', 'supplier'));
})->name('pemilik.supplier.edit');

Route::put('/pemilik/supplier/{id}', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $data = $request->validate([
        'nama' => 'required|string|max:100',
        'kontak' => 'nullable|string|max:100',
        'telepon' => 'nullable|string|max:30',
        'email' => 'nullable|email|max:150',
        'alamat' => 'nullable|string|max:255',
    ]);

    $suppliers = $request->session()->get('suppliers', []);
    $index = collect($suppliers)->search(fn (array $item) => $item['id'] === $id);
    abort_if($index === false, 404);

    $suppliers[$index] = ['id' => $id] + $data;
    $request->session()->put('suppliers', $suppliers);

    return redirect()->route('pemilik.supplier.index')
        ->with('success', 'Data supplier berhasil diperbarui.');
})->name('pemilik.supplier.update');

Route::delete('/pemilik/supplier/{id}', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $suppliers = $request->session()->get('suppliers', []);
    $filtered = array_values(array_filter(
        $suppliers,
        fn (array $item) => $item['id'] !== $id
    ));
    abort_if(count($filtered) === count($suppliers), 404);

    $request->session()->put('suppliers', $filtered);

    return redirect()->route('pemilik.supplier.index')
        ->with('success', 'Supplier berhasil dihapus.');
})->name('pemilik.supplier.destroy');

Route::get('/pemilik/bahan-baku', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    return view('pemilik.bahan-baku', [
        'materials' => $request->session()->get('bahan_baku', []),
        'material' => null,
    ]);
})->name('pemilik.bahan-baku.index');

Route::post('/pemilik/bahan-baku', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $data = $request->validate([
        'nama' => 'required|string|max:100',
        'kategori' => 'required|in:Tepung & Serealia,Pemanis,Telur & Produk Susu,Lemak & Minyak,Pengembang,Lainnya',
        'satuan' => 'required|in:kg,g,liter,ml,pcs,pack',
        'stok_minimum' => 'required|integer|min:0|max:999999',
        'catatan' => 'nullable|string|max:255',
    ]);

    $materials = $request->session()->get('bahan_baku', []);
    $materials[] = ['id' => (string) Str::uuid()] + $data;
    $request->session()->put('bahan_baku', $materials);

    return redirect()->route('pemilik.bahan-baku.index')
        ->with('success', 'Bahan baku berhasil ditambahkan.');
})->name('pemilik.bahan-baku.store');

Route::get('/pemilik/bahan-baku/{id}/edit', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $materials = $request->session()->get('bahan_baku', []);
    $material = collect($materials)->firstWhere('id', $id);
    abort_unless($material, 404);

    return view('pemilik.bahan-baku', compact('materials', 'material'));
})->name('pemilik.bahan-baku.edit');

Route::put('/pemilik/bahan-baku/{id}', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $data = $request->validate([
        'nama' => 'required|string|max:100',
        'kategori' => 'required|in:Tepung & Serealia,Pemanis,Telur & Produk Susu,Lemak & Minyak,Pengembang,Lainnya',
        'satuan' => 'required|in:kg,g,liter,ml,pcs,pack',
        'stok_minimum' => 'required|integer|min:0|max:999999',
        'catatan' => 'nullable|string|max:255',
    ]);

    $materials = $request->session()->get('bahan_baku', []);
    $index = collect($materials)->search(fn (array $item) => $item['id'] === $id);
    abort_if($index === false, 404);

    $materials[$index] = ['id' => $id] + $data;
    $request->session()->put('bahan_baku', $materials);

    return redirect()->route('pemilik.bahan-baku.index')
        ->with('success', 'Data bahan baku berhasil diperbarui.');
})->name('pemilik.bahan-baku.update');

Route::delete('/pemilik/bahan-baku/{id}', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $materials = $request->session()->get('bahan_baku', []);
    $filtered = array_values(array_filter(
        $materials,
        fn (array $item) => $item['id'] !== $id
    ));
    abort_if(count($filtered) === count($materials), 404);

    $request->session()->put('bahan_baku', $filtered);

    return redirect()->route('pemilik.bahan-baku.index')
        ->with('success', 'Bahan baku berhasil dihapus.');
})->name('pemilik.bahan-baku.destroy');

Route::get('/pemilik/pembelian', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    return view('pemilik.pembelian', [
        'purchases' => $request->session()->get('pembelian', []),
        'suppliers' => $request->session()->get('suppliers', []),
        'materials' => $request->session()->get('bahan_baku', []),
        'purchase' => null,
    ]);
})->name('pemilik.pembelian.index');

Route::post('/pemilik/pembelian', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $suppliers = $request->session()->get('suppliers', []);
    $materials = $request->session()->get('bahan_baku', []);
    $data = $request->validate([
        'supplier_id' => ['required', 'string', Rule::in(array_column($suppliers, 'id'))],
        'material_id' => ['required', 'string', Rule::in(array_column($materials, 'id'))],
        'tanggal' => 'required|date',
        'jumlah' => 'required|integer|min:1|max:999999',
        'harga_per_unit' => 'nullable|integer|min:0|max:999999999',
        'catatan' => 'nullable|string|max:255',
    ]);

    $supplier = collect($suppliers)->firstWhere('id', $data['supplier_id']);
    $material = collect($materials)->firstWhere('id', $data['material_id']);
    $unitPrice = filled($data['harga_per_unit'] ?? null)
        ? (int) $data['harga_per_unit']
        : null;
    $purchase = [
        'id' => (string) Str::uuid(),
        'supplier_id' => $data['supplier_id'],
        'supplier_nama' => $supplier['nama'],
        'material_id' => $data['material_id'],
        'material_nama' => $material['nama'],
        'satuan' => $material['satuan'],
        'tanggal' => $data['tanggal'],
        'jumlah' => $data['jumlah'],
        'harga_per_unit' => $unitPrice,
        'total_estimasi' => $unitPrice === null
            ? null
            : (int) $data['jumlah'] * $unitPrice,
        'catatan' => $data['catatan'] ?? '',
        'status' => 'Direncanakan',
    ];

    $purchases = $request->session()->get('pembelian', []);
    $purchases[] = $purchase;
    $request->session()->put('pembelian', $purchases);

    return redirect()->route('pemilik.pembelian.index')
        ->with('success', 'Rencana pembelian berhasil dicatat.');
})->name('pemilik.pembelian.store');

Route::get('/pemilik/pembelian/{id}/edit', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $purchases = $request->session()->get('pembelian', []);
    $purchase = collect($purchases)->firstWhere('id', $id);
    abort_unless($purchase, 404);

    return view('pemilik.pembelian', [
        'purchases' => $purchases,
        'suppliers' => $request->session()->get('suppliers', []),
        'materials' => $request->session()->get('bahan_baku', []),
        'purchase' => $purchase,
    ]);
})->name('pemilik.pembelian.edit');

Route::put('/pemilik/pembelian/{id}', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $purchases = $request->session()->get('pembelian', []);
    $index = collect($purchases)->search(fn (array $item) => $item['id'] === $id);
    abort_if($index === false, 404);

    $existingPurchase = $purchases[$index];
    $suppliers = $request->session()->get('suppliers', []);
    $materials = $request->session()->get('bahan_baku', []);
    $supplierIds = array_column($suppliers, 'id');
    $materialIds = array_column($materials, 'id');

    if (! in_array($existingPurchase['supplier_id'], $supplierIds, true)) {
        $supplierIds[] = $existingPurchase['supplier_id'];
    }

    if (! in_array($existingPurchase['material_id'], $materialIds, true)) {
        $materialIds[] = $existingPurchase['material_id'];
    }

    $data = $request->validate([
        'supplier_id' => ['required', 'string', Rule::in($supplierIds)],
        'material_id' => ['required', 'string', Rule::in($materialIds)],
        'tanggal' => 'required|date',
        'jumlah' => 'required|integer|min:1|max:999999',
        'harga_per_unit' => 'nullable|integer|min:0|max:999999999',
        'catatan' => 'nullable|string|max:255',
    ]);

    $supplier = collect($suppliers)->firstWhere('id', $data['supplier_id']);
    $material = collect($materials)->firstWhere('id', $data['material_id']);
    $unitPrice = filled($data['harga_per_unit'] ?? null)
        ? (int) $data['harga_per_unit']
        : null;
    $purchases[$index] = [
        'id' => $id,
        'supplier_id' => $data['supplier_id'],
        'supplier_nama' => $supplier['nama'] ?? $existingPurchase['supplier_nama'],
        'material_id' => $data['material_id'],
        'material_nama' => $material['nama'] ?? $existingPurchase['material_nama'],
        'satuan' => $material['satuan'] ?? $existingPurchase['satuan'],
        'tanggal' => $data['tanggal'],
        'jumlah' => $data['jumlah'],
        'harga_per_unit' => $unitPrice,
        'total_estimasi' => $unitPrice === null
            ? null
            : (int) $data['jumlah'] * $unitPrice,
        'catatan' => $data['catatan'] ?? '',
        'status' => $existingPurchase['status'],
    ];
    $request->session()->put('pembelian', $purchases);

    return redirect()->route('pemilik.pembelian.index')
        ->with('success', 'Rencana pembelian berhasil diperbarui.');
})->name('pemilik.pembelian.update');

Route::delete('/pemilik/pembelian/{id}', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $purchases = $request->session()->get('pembelian', []);
    $filtered = array_values(array_filter(
        $purchases,
        fn (array $item) => $item['id'] !== $id
    ));
    abort_if(count($filtered) === count($purchases), 404);

    $request->session()->put('pembelian', $filtered);

    return redirect()->route('pemilik.pembelian.index')
        ->with('success', 'Rencana pembelian berhasil dihapus.');
})->name('pemilik.pembelian.destroy');

Route::get('/pemilik/penerimaan-bahan', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    return view('pemilik.penerimaan', [
        'purchases' => $request->session()->get('pembelian', []),
        'receipts' => $request->session()->get('penerimaan', []),
        'receipt' => null,
    ]);
})->name('pemilik.penerimaan.index');

Route::post('/pemilik/penerimaan-bahan', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $purchases = $request->session()->get('pembelian', []);
    $receipts = $request->session()->get('penerimaan', []);
    $data = $request->validate([
        'purchase_id' => ['required', 'string', Rule::in(array_column($purchases, 'id'))],
        'tanggal' => 'required|date',
        'jumlah' => 'required|integer|min:1|max:999999',
        'catatan' => 'nullable|string|max:255',
    ]);

    $purchase = collect($purchases)->firstWhere('id', $data['purchase_id']);
    $alreadyReceived = collect($receipts)
        ->where('purchase_id', $purchase['id'])
        ->sum(fn (array $item) => (float) $item['jumlah']);
    $remaining = max(0, (float) $purchase['jumlah'] - $alreadyReceived);
    $request->validate([
        'jumlah' => 'integer|max:'.$remaining,
    ], [
        'jumlah.max' => 'Jumlah penerimaan melebihi sisa rencana pembelian.',
    ]);

    $receipts[] = [
        'id' => (string) Str::uuid(),
        'purchase_id' => $purchase['id'],
        'supplier_id' => $purchase['supplier_id'],
        'supplier_nama' => $purchase['supplier_nama'],
        'material_id' => $purchase['material_id'],
        'material_nama' => $purchase['material_nama'],
        'satuan' => $purchase['satuan'],
        'tanggal' => $data['tanggal'],
        'jumlah' => $data['jumlah'],
        'catatan' => $data['catatan'] ?? '',
    ];
    $request->session()->put('penerimaan', $receipts);

    return redirect()->route('pemilik.penerimaan.index')
        ->with('success', 'Penerimaan bahan berhasil dicatat.');
})->name('pemilik.penerimaan.store');

Route::get('/pemilik/penerimaan-bahan/{id}/edit', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $receipts = $request->session()->get('penerimaan', []);
    $receipt = collect($receipts)->firstWhere('id', $id);
    abort_unless($receipt, 404);

    return view('pemilik.penerimaan', [
        'purchases' => $request->session()->get('pembelian', []),
        'receipts' => $receipts,
        'receipt' => $receipt,
    ]);
})->name('pemilik.penerimaan.edit');

Route::put('/pemilik/penerimaan-bahan/{id}', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $receipts = $request->session()->get('penerimaan', []);
    $index = collect($receipts)->search(fn (array $item) => $item['id'] === $id);
    abort_if($index === false, 404);

    $receipt = $receipts[$index];
    $purchases = $request->session()->get('pembelian', []);
    $purchaseIds = array_column($purchases, 'id');
    if (! in_array($receipt['purchase_id'], $purchaseIds, true)) {
        $purchaseIds[] = $receipt['purchase_id'];
    }

    $data = $request->validate([
        'purchase_id' => ['required', 'string', Rule::in($purchaseIds)],
        'tanggal' => 'required|date',
        'jumlah' => 'required|integer|min:1|max:999999',
        'catatan' => 'nullable|string|max:255',
    ]);

    $purchase = collect($purchases)->firstWhere('id', $data['purchase_id']);
    if ($purchase) {
        $alreadyReceived = collect($receipts)
            ->filter(fn (array $item, int $key) => $key !== $index && $item['purchase_id'] === $purchase['id'])
            ->sum(fn (array $item) => (float) $item['jumlah']);
        $remaining = max(0, (float) $purchase['jumlah'] - $alreadyReceived);
        $request->validate([
            'jumlah' => 'integer|max:'.$remaining,
        ], [
            'jumlah.max' => 'Jumlah penerimaan melebihi sisa rencana pembelian.',
        ]);
    }

    $receipts[$index] = [
        'id' => $id,
        'purchase_id' => $data['purchase_id'],
        'supplier_id' => $purchase['supplier_id'] ?? $receipt['supplier_id'],
        'supplier_nama' => $purchase['supplier_nama'] ?? $receipt['supplier_nama'],
        'material_id' => $purchase['material_id'] ?? $receipt['material_id'],
        'material_nama' => $purchase['material_nama'] ?? $receipt['material_nama'],
        'satuan' => $purchase['satuan'] ?? $receipt['satuan'],
        'tanggal' => $data['tanggal'],
        'jumlah' => $data['jumlah'],
        'catatan' => $data['catatan'] ?? '',
    ];
    $request->session()->put('penerimaan', $receipts);

    return redirect()->route('pemilik.penerimaan.index')
        ->with('success', 'Data penerimaan berhasil diperbarui.');
})->name('pemilik.penerimaan.update');

Route::delete('/pemilik/penerimaan-bahan/{id}', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $receipts = $request->session()->get('penerimaan', []);
    $filtered = array_values(array_filter(
        $receipts,
        fn (array $item) => $item['id'] !== $id
    ));
    abort_if(count($filtered) === count($receipts), 404);

    $request->session()->put('penerimaan', $filtered);

    return redirect()->route('pemilik.penerimaan.index')
        ->with('success', 'Data penerimaan berhasil dihapus.');
})->name('pemilik.penerimaan.destroy');

Route::get('/pemilik/batch-bahan', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    return view('pemilik.batch', [
        'batches' => $request->session()->get('batch_bahan', []),
        'receipts' => $request->session()->get('penerimaan', []),
        'batch' => null,
    ]);
})->name('pemilik.batch.index');

Route::post('/pemilik/batch-bahan', function (Request $request) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $receipts = $request->session()->get('penerimaan', []);
    $batches = $request->session()->get('batch_bahan', []);
    $data = $request->validate([
        'receipt_id' => ['required', 'string', Rule::in(array_column($receipts, 'id'))],
        'kode_batch' => ['required', 'string', 'max:50', Rule::notIn(array_column($batches, 'kode_batch'))],
        'jumlah' => 'required|integer|min:1|max:999999',
        'tanggal_kedaluwarsa' => 'required|date',
        'catatan' => 'nullable|string|max:255',
    ]);

    $receipt = collect($receipts)->firstWhere('id', $data['receipt_id']);
    $assignedAmount = collect($batches)
        ->where('receipt_id', $receipt['id'])
        ->sum(fn (array $item) => (float) $item['jumlah']);
    $remaining = max(0, (float) $receipt['jumlah'] - $assignedAmount);
    $request->validate([
        'jumlah' => 'integer|max:'.$remaining,
        'tanggal_kedaluwarsa' => 'date|after_or_equal:'.$receipt['tanggal'],
    ], [
        'jumlah.max' => 'Jumlah batch melebihi jumlah bahan yang diterima.',
        'tanggal_kedaluwarsa.after_or_equal' => 'Tanggal kedaluwarsa harus setelah tanggal masuk.',
    ]);

    $batches[] = [
        'id' => (string) Str::uuid(),
        'receipt_id' => $receipt['id'],
        'kode_batch' => $data['kode_batch'],
        'material_id' => $receipt['material_id'],
        'material_nama' => $receipt['material_nama'],
        'supplier_id' => $receipt['supplier_id'],
        'supplier_nama' => $receipt['supplier_nama'],
        'jumlah' => $data['jumlah'],
        'satuan' => $receipt['satuan'],
        'tanggal_masuk' => $receipt['tanggal'],
        'tanggal_kedaluwarsa' => $data['tanggal_kedaluwarsa'],
        'catatan' => $data['catatan'] ?? '',
    ];
    $request->session()->put('batch_bahan', $batches);

    return redirect()->route('pemilik.batch.index')
        ->with('success', 'Batch bahan berhasil ditambahkan.');
})->name('pemilik.batch.store');

Route::get('/pemilik/batch-bahan/{id}/edit', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $batches = $request->session()->get('batch_bahan', []);
    $batch = collect($batches)->firstWhere('id', $id);
    abort_unless($batch, 404);

    return view('pemilik.batch', [
        'batches' => $batches,
        'receipts' => $request->session()->get('penerimaan', []),
        'batch' => $batch,
    ]);
})->name('pemilik.batch.edit');

Route::put('/pemilik/batch-bahan/{id}', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $batches = $request->session()->get('batch_bahan', []);
    $index = collect($batches)->search(fn (array $item) => $item['id'] === $id);
    abort_if($index === false, 404);

    $existingBatch = $batches[$index];
    $receipts = $request->session()->get('penerimaan', []);
    $receiptIds = array_column($receipts, 'id');
    if (! in_array($existingBatch['receipt_id'], $receiptIds, true)) {
        $receiptIds[] = $existingBatch['receipt_id'];
    }

    $batchCodes = array_values(array_filter(
        array_column($batches, 'kode_batch'),
        fn (string $code) => $code !== $existingBatch['kode_batch']
    ));
    $data = $request->validate([
        'receipt_id' => ['required', 'string', Rule::in($receiptIds)],
        'kode_batch' => ['required', 'string', 'max:50', Rule::notIn($batchCodes)],
        'jumlah' => 'required|integer|min:1|max:999999',
        'tanggal_kedaluwarsa' => 'required|date',
        'catatan' => 'nullable|string|max:255',
    ]);

    $receipt = collect($receipts)->firstWhere('id', $data['receipt_id']);
    $consumedAmount = (float) $existingBatch['jumlah']
        - (float) ($existingBatch['jumlah_sisa'] ?? $existingBatch['jumlah']);
    if ($consumedAmount > 0) {
        return back()->withErrors([
            'receipt_id' => 'Batch yang sudah dipakai pada produksi tidak dapat diubah.',
        ])->withInput();
    }

    if ($receipt) {
        $assignedAmount = collect($batches)
            ->filter(fn (array $item, int $key) => $key !== $index && $item['receipt_id'] === $receipt['id'])
            ->sum(fn (array $item) => (float) $item['jumlah']);
        $remaining = max(0, (float) $receipt['jumlah'] - $assignedAmount);
        $request->validate([
            'jumlah' => 'integer|max:'.$remaining,
            'tanggal_kedaluwarsa' => 'date|after_or_equal:'.$receipt['tanggal'],
        ], [
            'jumlah.max' => 'Jumlah batch melebihi jumlah bahan yang diterima.',
            'tanggal_kedaluwarsa.after_or_equal' => 'Tanggal kedaluwarsa harus setelah tanggal masuk.',
        ]);
    }

    $batches[$index] = [
        'id' => $id,
        'receipt_id' => $data['receipt_id'],
        'kode_batch' => $data['kode_batch'],
        'material_id' => $receipt['material_id'] ?? $existingBatch['material_id'],
        'material_nama' => $receipt['material_nama'] ?? $existingBatch['material_nama'],
        'supplier_id' => $receipt['supplier_id'] ?? $existingBatch['supplier_id'],
        'supplier_nama' => $receipt['supplier_nama'] ?? $existingBatch['supplier_nama'],
        'jumlah' => $data['jumlah'],
        'jumlah_sisa' => max(0, (float) $data['jumlah'] - $consumedAmount),
        'satuan' => $receipt['satuan'] ?? $existingBatch['satuan'],
        'tanggal_masuk' => $receipt['tanggal'] ?? $existingBatch['tanggal_masuk'],
        'tanggal_kedaluwarsa' => $data['tanggal_kedaluwarsa'],
        'catatan' => $data['catatan'] ?? '',
    ];
    $request->session()->put('batch_bahan', $batches);

    return redirect()->route('pemilik.batch.index')
        ->with('success', 'Data batch berhasil diperbarui.');
})->name('pemilik.batch.update');

Route::delete('/pemilik/batch-bahan/{id}', function (Request $request, string $id) {
    if (! $request->session()->get('pemilik_login')) {
        return redirect()->route('login');
    }

    $batches = $request->session()->get('batch_bahan', []);
    $batch = collect($batches)->firstWhere('id', $id);
    abort_unless($batch, 404);
    if ((float) $batch['jumlah'] > (float) ($batch['jumlah_sisa'] ?? $batch['jumlah'])) {
        return back()->withErrors([
            'batch' => 'Batch yang sudah dipakai pada produksi tidak dapat dihapus.',
        ]);
    }

    $filtered = array_values(array_filter(
        $batches,
        fn (array $item) => $item['id'] !== $id
    ));
    abort_if(count($filtered) === count($batches), 404);

    $request->session()->put('batch_bahan', $filtered);

    return redirect()->route('pemilik.batch.index')
        ->with('success', 'Batch bahan berhasil dihapus.');
})->name('pemilik.batch.destroy');

Route::prefix('pemilik')
    ->name('pemilik.')
    ->controller(PemilikOperasionalController::class)
    ->group(function () {
        Route::get('/stok', 'stock')->name('stok.index');

        Route::get('/produksi', 'production')->name('produksi.index');
        Route::post('/produksi', 'storeProduction')->name('produksi.store');

        Route::get('/produk', 'products')->name('produk.index');
        Route::get('/produk/{id}/edit', 'editProduct')->name('produk.edit');
        Route::post('/produk', 'storeProduct')->name('produk.store');
        Route::put('/produk/{id}', 'updateProduct')->name('produk.update');
        Route::delete('/produk/{id}', 'destroyProduct')->name('produk.destroy');

        Route::get('/pre-order', 'orders')->name('pesanan.index');
        Route::patch('/pre-order/{id}/status', 'updateOrderStatus')->name('pesanan.status');

        Route::get('/riwayat', 'history')->name('riwayat.index');
        Route::get('/laporan', 'report')->name('laporan.index');
    });

Route::get('/customer/register', [
    CustomerAuthController::class,
    'showRegister',
])->name('customer.register');

Route::post('/customer/register', [
    CustomerAuthController::class,
    'register',
])->name('customer.register.store');

Route::middleware(['auth', 'role:customer'])->group(function () {

    Route::get('/customer/dashboard', [
        CustomerAuthController::class,
        'dashboard',
    ])->name('customer.dashboard');

    Route::get('/customer/products', [
        ProdukController::class,
        'index',
    ])->name('customer.products');

    Route::get('/customer/products/{id}', [
        ProdukController::class,
        'show',
    ])->name('customer.products.show');

    Route::get('/customer/cart', [
        CustomerOrderController::class,
        'cart',
    ])->name('customer.cart');

    Route::post('/customer/cart/{id}', [
        CustomerOrderController::class,
        'addToCart',
    ])->name('customer.cart.add');

    Route::patch('/customer/cart/{id}', [
        CustomerOrderController::class,
        'updateCart',
    ])->name('customer.cart.update');

    Route::delete('/customer/cart/{id}', [
        CustomerOrderController::class,
        'removeCart',
    ])->name('customer.cart.remove');

    Route::get('/customer/checkout', [
        CustomerOrderController::class,
        'checkout',
    ])->name('customer.checkout');

    Route::post('/customer/checkout', [
        CustomerOrderController::class,
        'store',
    ])->name('customer.checkout.store');

    Route::get('/customer/orders', [
        CustomerOrderController::class,
        'orders',
    ])->name('customer.orders');

    Route::get('/customer/orders/{id}', [
        CustomerOrderController::class,
        'orderDetail',
    ])->name('customer.orders.show');

    Route::post('/customer/logout', [
        CustomerAuthController::class,
        'logout',
    ])->name('customer.logout');

});

Route::middleware(['auth', 'role:supplier'])
    ->prefix('supplier')
    ->name('supplier.')
    ->group(function () {
        Route::get('/dashboard', [SupplierController::class, 'dashboard'])->name('dashboard');
        Route::get('/profil', [SupplierController::class, 'profil'])->name('profil');
        Route::put('/profil', [SupplierController::class, 'updateProfil'])->name('profil.update');

        Route::get('/permintaan', [SupplierController::class, 'permintaan'])->name('permintaan');
        Route::get('/permintaan/{id}', [SupplierController::class, 'show'])
            ->whereNumber('id')
            ->name('permintaan.show');
        Route::patch('/permintaan/{id}/status', [SupplierController::class, 'updateStatus'])
            ->whereNumber('id')
            ->name('permintaan.status');
        Route::post('/permintaan/{id}/batch', [SupplierController::class, 'storeBatch'])
            ->whereNumber('id')
            ->name('permintaan.batch');

        Route::get('/riwayat', [SupplierController::class, 'riwayat'])->name('riwayat');
        Route::get('/batch', [SupplierController::class, 'batch'])->name('batch');
    });

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

        Route::resource('users', AdminUserController::class);
        Route::patch('users/{user}/role', [AdminUserController::class, 'updateRole'])
            ->name('users.role');
    });
