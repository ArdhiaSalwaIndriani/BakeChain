<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Customer\CustomerAuthController;
use App\Http\Controllers\Customer\CustomerOrderController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\Pemilik\InventoryController as PemilikInventoryController;
use App\Http\Controllers\Pemilik\OperasionalController as PemilikOperasionalController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\Supplier\SupplierController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', fn () => view('auth.login'))->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:6,1');

    Route::get('/customer/register', [CustomerAuthController::class, 'showRegister'])
        ->name('customer.register');
    Route::post('/customer/register', [CustomerAuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('customer.register.store');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:pemilik'])
    ->prefix('pemilik')
    ->name('pemilik.')
    ->group(function () {
        Route::get('/dashboard', [PemilikOperasionalController::class, 'dashboard'])->name('dashboard');
        Route::post('/pesanan', [PemilikOperasionalController::class, 'storeOrder'])->name('pesanan.store');

        Route::get('/profil', fn (Request $request) => view('pemilik.profil', [
            'nama' => $request->user()->name,
            'email' => $request->user()->email,
        ]))->name('profil');

        Route::put('/profil', function (Request $request) {
            $user = $request->user();
            $data = $request->validate([
                'nama' => ['required', 'string', 'max:100'],
                'email' => [
                    'required',
                    'email',
                    'max:150',
                    Rule::unique('users', 'email')->ignore($user->id),
                ],
            ]);

            $user->update(['name' => $data['nama'], 'email' => $data['email']]);

            return back()->with('success', 'Profil berhasil diperbarui.');
        })->name('profil.update');

        Route::get('/pengaturan-akun', fn () => view('pemilik.pengaturan-akun'))->name('pengaturan');
        Route::put('/pengaturan-akun', function (Request $request) {
            $data = $request->validate([
                'password_lama' => ['required', 'string'],
                'password_baru' => ['required', 'string', 'min:8', 'confirmed'],
            ]);

            if (! Hash::check($data['password_lama'], $request->user()->password)) {
                return back()->withErrors([
                    'password_lama' => 'Password lama tidak sesuai.',
                ]);
            }

            $request->user()->update(['password' => $data['password_baru']]);
            Auth::logoutOtherDevices($data['password_baru']);
            $request->session()->regenerate();

            return back()->with('success', 'Password berhasil diubah.');
        })->name('pengaturan.update');

        Route::get('/supplier', [PemilikInventoryController::class, 'suppliers'])->name('supplier.index');
        Route::post('/supplier', [PemilikInventoryController::class, 'storeSupplier'])->name('supplier.store');
        Route::get('/supplier/{id}/edit', [PemilikInventoryController::class, 'editSupplier'])->whereNumber('id')->name('supplier.edit');
        Route::put('/supplier/{id}', [PemilikInventoryController::class, 'updateSupplier'])->whereNumber('id')->name('supplier.update');
        Route::delete('/supplier/{id}', [PemilikInventoryController::class, 'destroySupplier'])->whereNumber('id')->name('supplier.destroy');

        Route::get('/bahan-baku', [PemilikInventoryController::class, 'materials'])->name('bahan-baku.index');
        Route::post('/bahan-baku', [PemilikInventoryController::class, 'storeMaterial'])->name('bahan-baku.store');
        Route::get('/bahan-baku/{id}/edit', [PemilikInventoryController::class, 'editMaterial'])->whereNumber('id')->name('bahan-baku.edit');
        Route::put('/bahan-baku/{id}', [PemilikInventoryController::class, 'updateMaterial'])->whereNumber('id')->name('bahan-baku.update');
        Route::delete('/bahan-baku/{id}', [PemilikInventoryController::class, 'destroyMaterial'])->whereNumber('id')->name('bahan-baku.destroy');

        Route::get('/pembelian', [PemilikInventoryController::class, 'purchases'])->name('pembelian.index');
        Route::post('/pembelian', [PemilikInventoryController::class, 'storePurchase'])->name('pembelian.store');
        Route::get('/pembelian/{id}/edit', [PemilikInventoryController::class, 'editPurchase'])->whereNumber('id')->name('pembelian.edit');
        Route::put('/pembelian/{id}', [PemilikInventoryController::class, 'updatePurchase'])->whereNumber('id')->name('pembelian.update');
        Route::delete('/pembelian/{id}', [PemilikInventoryController::class, 'destroyPurchase'])->whereNumber('id')->name('pembelian.destroy');

        Route::get('/penerimaan-bahan', [PemilikInventoryController::class, 'receipts'])->name('penerimaan.index');
        Route::post('/penerimaan-bahan', [PemilikInventoryController::class, 'storeReceipt'])->name('penerimaan.store');
        Route::get('/penerimaan-bahan/{id}/edit', [PemilikInventoryController::class, 'editReceipt'])->whereNumber('id')->name('penerimaan.edit');
        Route::put('/penerimaan-bahan/{id}', [PemilikInventoryController::class, 'updateReceipt'])->whereNumber('id')->name('penerimaan.update');
        Route::delete('/penerimaan-bahan/{id}', [PemilikInventoryController::class, 'destroyReceipt'])->whereNumber('id')->name('penerimaan.destroy');

        Route::get('/batch-bahan', [PemilikInventoryController::class, 'batches'])->name('batch.index');
        Route::post('/batch-bahan', [PemilikInventoryController::class, 'storeBatch'])->name('batch.store');
        Route::get('/batch-bahan/{id}/edit', [PemilikInventoryController::class, 'editBatch'])->whereNumber('id')->name('batch.edit');
        Route::put('/batch-bahan/{id}', [PemilikInventoryController::class, 'updateBatch'])->whereNumber('id')->name('batch.update');
        Route::delete('/batch-bahan/{id}', [PemilikInventoryController::class, 'destroyBatch'])->whereNumber('id')->name('batch.destroy');

        Route::get('/stok', [PemilikOperasionalController::class, 'stock'])->name('stok.index');
        Route::get('/produksi', [PemilikOperasionalController::class, 'production'])->name('produksi.index');
        Route::post('/produksi', [PemilikOperasionalController::class, 'storeProduction'])->name('produksi.store');
        Route::get('/produk', [PemilikOperasionalController::class, 'products'])->name('produk.index');
        Route::get('/produk/{id}/edit', [PemilikOperasionalController::class, 'editProduct'])->whereNumber('id')->name('produk.edit');
        Route::post('/produk', [PemilikOperasionalController::class, 'storeProduct'])->name('produk.store');
        Route::put('/produk/{id}', [PemilikOperasionalController::class, 'updateProduct'])->whereNumber('id')->name('produk.update');
        Route::delete('/produk/{id}', [PemilikOperasionalController::class, 'destroyProduct'])->whereNumber('id')->name('produk.destroy');
        Route::get('/pre-order', [PemilikOperasionalController::class, 'orders'])->name('pesanan.index');
        Route::patch('/pre-order/{id}/status', [PemilikOperasionalController::class, 'updateOrderStatus'])->name('pesanan.status');
        Route::get('/riwayat', [PemilikOperasionalController::class, 'history'])->name('riwayat.index');
        Route::get('/laporan', [PemilikOperasionalController::class, 'report'])->name('laporan.index');
    });


    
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

});

Route::middleware(['auth', 'role:supplier', 'supplier.errors'])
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
        Route::get('/password', [SupplierController::class, 'password'])->name('password');
        Route::put('/password', [SupplierController::class, 'updatePassword'])->name('password.update');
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
