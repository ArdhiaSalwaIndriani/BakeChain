<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperasionalController extends Controller
{
    private const ORDER_STATUSES = [
        'Menunggu Konfirmasi',
        'Diproses',
        'Siap Diambil',
        'Selesai',
        'Dibatalkan',
    ];

    public function products(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfNotOwner($request)) {
            return $redirect;
        }

        return view('pemilik.produk', [
            'products' => $request->session()->get('produk_bakery', []),
            'materials' => $request->session()->get('bahan_baku', []),
            'product' => null,
        ]);
    }

    public function editProduct(Request $request, string $id): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfNotOwner($request)) {
            return $redirect;
        }

        $products = $request->session()->get('produk_bakery', []);
        $product = collect($products)->firstWhere('id', $id);
        abort_unless($product, 404);

        return view('pemilik.produk', [
            'products' => $products,
            'materials' => $request->session()->get('bahan_baku', []),
            'product' => $product,
        ]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        if ($redirect = $this->redirectIfNotOwner($request)) {
            return $redirect;
        }

        return $this->saveProduct($request);
    }

    public function updateProduct(Request $request, string $id): RedirectResponse
    {
        if ($redirect = $this->redirectIfNotOwner($request)) {
            return $redirect;
        }

        return $this->saveProduct($request, $id);
    }

    public function destroyProduct(Request $request, string $id): RedirectResponse
    {
        if ($redirect = $this->redirectIfNotOwner($request)) {
            return $redirect;
        }

        $products = $request->session()->get('produk_bakery', []);
        $index = collect($products)->search(
            fn (array $item): bool => $item['id'] === $id
        );
        abort_if($index === false, 404);

        $productions = $request->session()->get('produksi', []);
        if (collect($productions)->contains('produk_id', $id)) {
            return back()->withErrors([
                'produk' => 'Produk yang sudah memiliki riwayat produksi tidak dapat dihapus.',
            ]);
        }

        unset($products[$index]);
        $request->session()->put('produk_bakery', array_values($products));

        return redirect()->route('pemilik.produk.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

    public function stock(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfNotOwner($request)) {
            return $redirect;
        }

        return view('pemilik.stok', [
            'materials' => $request->session()->get('bahan_baku', []),
            'batches' => $request->session()->get('batch_bahan', []),
        ]);
    }

    public function production(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfNotOwner($request)) {
            return $redirect;
        }

        return view('pemilik.produksi', [
            'products' => $request->session()->get('produk_bakery', []),
            'productions' => $request->session()->get('produksi', []),
            'batches' => $request->session()->get('batch_bahan', []),
        ]);
    }

    public function storeProduction(Request $request): RedirectResponse
    {
        if ($redirect = $this->redirectIfNotOwner($request)) {
            return $redirect;
        }

        $products = $request->session()->get('produk_bakery', []);
        $data = $request->validate([
            'produk_id' => ['required', 'string', Rule::in(array_column($products, 'id'))],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:999999'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $product = collect($products)->firstWhere('id', $data['produk_id']);
        if (empty($product['bahan'])) {
            return back()->withErrors([
                'produk_id' => 'Tambahkan resep bahan baku pada produk sebelum mencatat produksi.',
            ])->withInput();
        }

        $batches = $request->session()->get('batch_bahan', []);
        $updatedBatches = $batches;
        $materialsUsed = [];
        $productionDate = $data['tanggal'];

        foreach ($product['bahan'] as $ingredient) {
            $requiredAmount = (float) $ingredient['jumlah'] * (int) $data['jumlah'];
            $remainingAmount = $requiredAmount;
            $batchIndexes = [];

            foreach (array_keys($updatedBatches) as $index) {
                $batch = $updatedBatches[$index];
                $availableAmount = (float) ($batch['jumlah_sisa'] ?? $batch['jumlah']);

                if (
                    $batch['material_id'] === $ingredient['material_id']
                    && $availableAmount > 0
                    && $batch['tanggal_kedaluwarsa'] >= $productionDate
                ) {
                    $batchIndexes[] = $index;
                }
            }

            usort($batchIndexes, function (int $left, int $right) use ($updatedBatches): int {
                $leftBatch = $updatedBatches[$left];
                $rightBatch = $updatedBatches[$right];

                return [
                    $leftBatch['tanggal_kedaluwarsa'],
                    $leftBatch['tanggal_masuk'],
                    $leftBatch['kode_batch'],
                ] <=> [
                    $rightBatch['tanggal_kedaluwarsa'],
                    $rightBatch['tanggal_masuk'],
                    $rightBatch['kode_batch'],
                ];
            });

            foreach ($batchIndexes as $index) {
                $batch = $updatedBatches[$index];
                $availableAmount = (float) ($batch['jumlah_sisa'] ?? $batch['jumlah']);
                $usedAmount = min($remainingAmount, $availableAmount);

                $updatedBatches[$index]['jumlah_sisa'] = round(
                    $availableAmount - $usedAmount,
                    3
                );
                $remainingAmount = round($remainingAmount - $usedAmount, 3);
                $materialsUsed[] = [
                    'batch_id' => $batch['id'],
                    'kode_batch' => $batch['kode_batch'],
                    'material_id' => $ingredient['material_id'],
                    'material_nama' => $ingredient['material_nama'],
                    'jumlah' => $usedAmount,
                    'satuan' => $ingredient['satuan'],
                ];

                if ($remainingAmount <= 0) {
                    break;
                }
            }

            if ($remainingAmount > 0) {
                return back()->withErrors([
                    'stok' => 'Stok '.$ingredient['material_nama'].' yang belum kedaluwarsa tidak mencukupi.',
                ])->withInput();
            }
        }

        $productions = $request->session()->get('produksi', []);
        $productions[] = [
            'id' => (string) Str::uuid(),
            'produk_id' => $product['id'],
            'produk_nama' => $product['nama'],
            'tanggal' => $data['tanggal'],
            'jumlah' => (int) $data['jumlah'],
            'catatan' => $data['catatan'] ?? '',
            'bahan_terpakai' => $materialsUsed,
        ];

        $request->session()->put('batch_bahan', $updatedBatches);
        $request->session()->put('produksi', $productions);

        return redirect()->route('pemilik.produksi.index')
            ->with('success', 'Produksi berhasil dicatat dan stok batch FEFO diperbarui.');
    }

    public function orders(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfNotOwner($request)) {
            return $redirect;
        }

        return view('pemilik.pesanan', [
            'orders' => $request->session()->get('pesanan', []),
            'statuses' => self::ORDER_STATUSES,
        ]);
    }

    public function updateOrderStatus(Request $request, string $id): RedirectResponse
    {
        if ($redirect = $this->redirectIfNotOwner($request)) {
            return $redirect;
        }

        $orders = $request->session()->get('pesanan', []);
        $index = collect($orders)->search(
            fn (array $item): bool => $item['id'] === $id
        );
        abort_if($index === false, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(self::ORDER_STATUSES)],
        ]);

        $orders[$index]['status'] = $data['status'];
        $request->session()->put('pesanan', $orders);

        return redirect()->route('pemilik.pesanan.index')
            ->with('success', 'Status pesanan berhasil diperbarui.');
    }

    public function history(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfNotOwner($request)) {
            return $redirect;
        }

        return view('pemilik.riwayat', [
            'purchases' => $request->session()->get('pembelian', []),
            'productions' => $request->session()->get('produksi', []),
        ]);
    }

    public function report(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfNotOwner($request)) {
            return $redirect;
        }

        return view('pemilik.laporan', [
            'materials' => $request->session()->get('bahan_baku', []),
            'batches' => $request->session()->get('batch_bahan', []),
            'purchases' => $request->session()->get('pembelian', []),
            'productions' => $request->session()->get('produksi', []),
            'orders' => $request->session()->get('pesanan', []),
        ]);
    }

    private function saveProduct(Request $request, ?string $id = null): RedirectResponse
    {
        $products = $request->session()->get('produk_bakery', []);
        $materials = $request->session()->get('bahan_baku', []);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'integer', 'min:0', 'max:999999999'],
            'satuan' => ['required', 'in:pcs,loyang,box,pack'],
            'bahan' => ['required', 'array', 'min:1'],
            'bahan.*.material_id' => [
                'required',
                'string',
                'distinct',
                Rule::in(array_column($materials, 'id')),
            ],
            'bahan.*.jumlah' => ['required', 'numeric', 'gt:0', 'max:999999'],
        ]);

        $existingIndex = null;
        if ($id !== null) {
            $existingIndex = collect($products)->search(
                fn (array $item): bool => $item['id'] === $id
            );
            abort_if($existingIndex === false, 404);
        }

        $duplicateName = collect($products)->contains(
            fn (array $item): bool => $item['id'] !== $id
                && Str::lower($item['nama']) === Str::lower($data['nama'])
        );
        if ($duplicateName) {
            return back()->withErrors([
                'nama' => 'Nama produk sudah terdaftar.',
            ])->withInput();
        }

        $ingredients = collect($data['bahan'])->map(function (array $ingredient) use ($materials): array {
            $material = collect($materials)->firstWhere('id', $ingredient['material_id']);

            return [
                'material_id' => $material['id'],
                'material_nama' => $material['nama'],
                'jumlah' => (float) $ingredient['jumlah'],
                'satuan' => $material['satuan'],
            ];
        })->all();

        $product = [
            'id' => $id ?? (string) Str::uuid(),
            'nama' => $data['nama'],
            'kategori' => $data['kategori'],
            'harga' => (int) $data['harga'],
            'satuan' => $data['satuan'],
            'bahan' => $ingredients,
        ];

        if ($existingIndex === null) {
            $products[] = $product;
        } else {
            $products[$existingIndex] = $product;
        }

        $request->session()->put('produk_bakery', array_values($products));

        return redirect()->route('pemilik.produk.index')
            ->with('success', $id === null
                ? 'Produk berhasil ditambahkan.'
                : 'Produk berhasil diperbarui.');
    }

    private function redirectIfNotOwner(Request $request): ?RedirectResponse
    {
        if (! $request->session()->get('pemilik_login')) {
            return redirect()->route('login');
        }

        return null;
    }
}
