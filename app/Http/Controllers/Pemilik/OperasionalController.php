<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\BatchBahan;
use App\Models\BahanBaku;
use App\Models\DetailPreOrder;
use App\Models\DetailProduksi;
use App\Models\PembelianBahan;
use App\Models\PreOrder;
use App\Models\Produk;
use App\Models\Produksi;
use App\Models\ResepProduk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Http\Requests\Pemilik\SaveProductRequest;
use App\Http\Requests\Pemilik\StoreOrderRequest;
use App\Http\Requests\Pemilik\StoreProductionRequest;
use App\Http\Requests\Pemilik\UpdateOrderStatusRequest;
use Illuminate\Support\Facades\Gate;
use App\Exceptions\InsufficientStockException;

class OperasionalController extends Controller
{
    public const ORDER_STATUSES = [
        'Menunggu Konfirmasi',
        'Diproses',
        'Siap Diambil',
        'Selesai',
        'Dibatalkan',
    ];

    public function dashboard(): View
    {
        return view('pemilik.dashboard', [
            'orders' => $this->orderRows(5),
            'materials' => $this->materialRows(),
            'batches' => array_values(array_filter(
                $this->batchRows(),
                fn (array $batch): bool => $batch['status'] === 'tersedia',
            )),
            'products' => $this->productsFromDatabase(),
            'purchases' => $this->purchaseRows(),
            'productions' => $this->productionRows(),
        ]);
    }

    public function storeOrder(StoreOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->authorize('create', PreOrder::class);
        $product = Produk::where('nama_produk', $data['produk'])->firstOrFail();

        if (! ($product->is_active ?? true)) {
            throw ValidationException::withMessages([
                'produk' => 'Produk sedang dinonaktifkan dan tidak dapat dipesan.',
            ]);
        }

        DB::transaction(function () use ($data, $product, $request): void {
            $order = PreOrder::create([
                'user_id' => $request->user()->id,
                'kode_po' => $this->newOrderCode(),
                'nama_pelanggan' => $data['pelanggan'],
                'tanggal_pesan' => today(),
                'tanggal_pengambilan' => $data['tanggal'],
                'total_harga' => (float) $product->harga * (int) $data['jumlah'],
                'status' => 'menunggu',
                'catatan' => $data['catatan'] ?? null,
            ]);

            $order->details()->create([
                'produk_id' => $product->id,
                'nama_produk' => $product->nama_produk,
                'jumlah' => (int) $data['jumlah'],
                'harga' => $product->harga,
                'subtotal' => (float) $product->harga * (int) $data['jumlah'],
            ]);
        });

        return redirect()->route('pemilik.dashboard')
            ->with('success', 'Pesanan berhasil ditambahkan.');
    }

    public function stock(): View
    {
        return view('pemilik.stok', [
            'materials' => $this->materialRows(),
            'batches' => array_values(array_filter(
                $this->batchRows(),
                fn (array $batch): bool => $batch['status'] === 'tersedia',
            )),
        ]);
    }

    public function production(): View
    {
        return view('pemilik.produksi', [
            'products' => $this->productsFromDatabase(),
            'productions' => $this->productionRows(),
            'batches' => array_values(array_filter(
                $this->batchRows(),
                fn (array $batch): bool => $batch['status'] === 'tersedia',
            )),
        ]);
    }

    public function storeProduction(StoreProductionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $product = Produk::with('resepProduk.bahanBaku')->findOrFail($data['produk_id']);
        $ingredients = $this->productIngredients($product);

        if ($ingredients === []) {
            throw ValidationException::withMessages([
                'produk_id' => 'Tambahkan resep bahan baku pada produk sebelum mencatat produksi.',
            ]);
        }

        DB::transaction(function () use ($data, $product, $ingredients): void {
            $allocations = [];

            foreach ($ingredients as $ingredient) {
                $remaining = (float) $ingredient['jumlah'] * (int) $data['jumlah'];
                $batches = BatchBahan::query()
                    ->where('bahan_baku_id', $ingredient['material_id'])
                    ->where('status', 'tersedia')
                    ->whereDate('tanggal_kadaluarsa', '>=', $data['tanggal'])
                    ->whereRaw('COALESCE(jumlah_sisa, jumlah) > 0')
                    ->orderBy('tanggal_kadaluarsa')
                    ->orderBy('tanggal_masuk')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($batches as $batch) {
                    $available = (float) ($batch->jumlah_sisa ?? $batch->jumlah);
                    $used = min($remaining, $available);
                    if ($used <= 0) {
                        continue;
                    }

                    $remaining = round($remaining - $used, 3);
                    $allocations[] = [
                        'batch' => $batch,
                        'material_id' => $ingredient['material_id'],
                        'jumlah' => $used,
                    ];

                    if ($remaining <= 0) {
                        break;
                    }
                }

                if ($remaining > 0) {
                    throw new InsufficientStockException($ingredient['material_nama']);
                }
            }

            $production = Produksi::create([
                'produk_id' => $product->id,
                'tanggal_produksi' => $data['tanggal'],
                'jumlah' => (int) $data['jumlah'],
                'catatan' => $data['catatan'] ?? null,
            ]);

            foreach ($allocations as $allocation) {
                $batch = $allocation['batch'];
                $remaining = round(
                    (float) ($batch->jumlah_sisa ?? $batch->jumlah) - $allocation['jumlah'],
                    3,
                );
                $batch->update([
                    'jumlah_sisa' => max(0, $remaining),
                    'status' => $remaining <= 0 ? 'habis' : 'tersedia',
                ]);
                DetailProduksi::create([
                    'produksi_id' => $production->id,
                    'batch_bahan_id' => $batch->id,
                    'jumlah' => $allocation['jumlah'],
                ]);
                BahanBaku::whereKey($allocation['material_id'])
                    ->decrement('stok', $allocation['jumlah']);
            }

            $product->increment('stok', (int) $data['jumlah']);
        });

        return redirect()->route('pemilik.produksi.index')
            ->with('success', 'Produksi berhasil dicatat dan stok batch FEFO diperbarui.');
    }

    public function products(): View
    {
        return view('pemilik.produk', [
            'products' => $this->productsFromDatabase(),
            'materials' => $this->materialRows(),
            'product' => null,
        ]);
    }

    public function editProduct(int $id): View
    {
        $product = Produk::with('resepProduk.bahanBaku')->findOrFail($id);

        return view('pemilik.produk', [
            'products' => $this->productsFromDatabase(),
            'materials' => $this->materialRows(),
            'product' => $this->productRow($product),
        ]);
    }

    public function storeProduct(SaveProductRequest $request): RedirectResponse
    {
        return $this->saveProduct($request);
    }

    public function updateProduct(SaveProductRequest $request, int $id): RedirectResponse
    {
        return $this->saveProduct($request, $id);
    }

    public function toggleProductStatus(int $id): RedirectResponse
    {
        $product = Produk::findOrFail($id);
        $nextActive = ! (bool) ($product->is_active ?? true);

        $product->update(['is_active' => $nextActive]);

        return redirect()->route('pemilik.produk.index')
            ->with('success', $nextActive
                ? 'Produk berhasil diaktifkan kembali dan dapat dipesan Customer.'
                : 'Produk berhasil dinonaktifkan dan tidak dapat dipesan Customer.');
    }

    public function destroyProduct(int $id): RedirectResponse
    {
        $product = Produk::findOrFail($id);

        if (
            $product->produksi()->exists()
            || DetailPreOrder::where('produk_id', $product->id)->exists()
        ) {
            throw ValidationException::withMessages([
                'produk' => 'Produk yang sudah memiliki riwayat produksi atau pesanan tidak dapat dihapus.',
            ]);
        }

        $product->delete();

        return redirect()->route('pemilik.produk.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

    public function orders(): View
    {
        return view('pemilik.pesanan', [
            'orders' => $this->orderRows(),
            'statuses' => self::ORDER_STATUSES,
        ]);
    }

    public function updateOrderStatus(UpdateOrderStatusRequest $request, string $id): RedirectResponse
    {
        $data = $request->validated();
        $orderId = str_starts_with($id, 'po-') ? substr($id, 3) : $id;
        $order = PreOrder::findOrFail($orderId);

        $response = Gate::inspect('updateStatus', $order);

        if ($response->denied()) {
            return back()->withErrors([
                'status' => $response->message() ?? 'Aksi ini tidak diizinkan.',
            ]);
        }

        $order->update([
            'status' => match ($data['status']) {
                'Diproses' => 'diproses',
                'Siap Diambil' => 'siap_diambil',
                'Selesai' => 'selesai',
                'Dibatalkan' => 'dibatalkan',
                default => 'menunggu',
            },
        ]);

        return redirect()->route('pemilik.pesanan.index')
            ->with('success', 'Status pesanan berhasil diperbarui.');
    }

    public function history(): View
    {
        return view('pemilik.riwayat', [
            'purchases' => $this->purchaseRows(),
            'productions' => $this->productionRows(),
        ]);
    }

    public function report(): View
    {
        return view('pemilik.laporan', [
            'materials' => $this->materialRows(),
            'batches' => array_values(array_filter(
                $this->batchRows(),
                fn (array $batch): bool => $batch['status'] === 'tersedia',
            )),
            'purchases' => $this->purchaseRows(),
            'productions' => $this->productionRows(),
            'orders' => $this->orderRows(),
        ]);
    }

    private function saveProduct(SaveProductRequest $request, ?int $id = null): RedirectResponse
    {
        $data = $request->validated();

        $duplicateName = Produk::query()
            ->whereRaw('LOWER(nama_produk) = ?', [Str::lower($data['nama'])])
            ->when($id !== null, fn ($query) => $query->where('id', '<>', $id))
            ->exists();
        if ($duplicateName) {
            throw ValidationException::withMessages([
                'nama' => 'Nama produk sudah terdaftar.',
            ]);
        }

        $ingredients = collect($data['bahan'])->map(function (array $ingredient): array {
            $material = BahanBaku::findOrFail($ingredient['material_id']);

            return [
                'material_id' => (string) $material->id,
                'material_nama' => $material->nama_bahan,
                'jumlah' => (float) $ingredient['jumlah'],
                'satuan' => $material->satuan,
            ];
        })->all();

        DB::transaction(function () use ($data, $ingredients, $id): void {
            $product = $id === null ? new Produk() : Produk::findOrFail($id);
            $product->fill([
                'nama_produk' => $data['nama'],
                'kategori' => $data['kategori'],
                'harga' => $data['harga'],
                'satuan' => $data['satuan'],
                'is_active' => array_key_exists('is_active', $data)
                    ? (bool) $data['is_active']
                    : (bool) ($product->is_active ?? true),
                'resep' => $ingredients,
            ]);
            $product->save();

            ResepProduk::where('produk_id', $product->id)->delete();
            foreach ($ingredients as $ingredient) {
                ResepProduk::create([
                    'produk_id' => $product->id,
                    'bahan_baku_id' => $ingredient['material_id'],
                    'jumlah_per_produk' => $ingredient['jumlah'],
                ]);
            }
        });

        return redirect()->route('pemilik.produk.index')
            ->with('success', $id === null
                ? 'Produk berhasil ditambahkan.'
                : 'Produk berhasil diperbarui.');
    }

    private function productsFromDatabase(): array
    {
        return Produk::with('resepProduk.bahanBaku')
            ->orderBy('nama_produk')
            ->get()
            ->map(fn (Produk $product): array => $this->productRow($product))
            ->all();
    }

    private function productRow(Produk $product): array
    {
        return [
            'id' => (string) $product->id,
            'nama' => $product->nama_produk,
            'kategori' => $product->kategori ?? '',
            'harga' => (float) $product->harga,
            'satuan' => $product->satuan,
            'is_active' => (bool) ($product->is_active ?? true),
            'bahan' => $this->productIngredients($product),
        ];
    }

    private function productIngredients(Produk $product): array
    {
        $recipes = $product->resepProduk
            ->filter(fn (ResepProduk $recipe): bool => $recipe->bahanBaku !== null)
            ->map(fn (ResepProduk $recipe): array => [
                'material_id' => (string) $recipe->bahan_baku_id,
                'material_nama' => $recipe->bahanBaku->nama_bahan,
                'jumlah' => (float) $recipe->jumlah_per_produk,
                'satuan' => $recipe->bahanBaku->satuan,
            ])
            ->values()
            ->all();

        if ($recipes !== []) {
            return $recipes;
        }

        return collect($product->resep ?? [])
            ->map(function (array $recipe): ?array {
                $material = isset($recipe['material_id'])
                    ? BahanBaku::find($recipe['material_id'])
                    : null;
                $material ??= isset($recipe['material_nama'])
                    ? BahanBaku::where('nama_bahan', $recipe['material_nama'])->first()
                    : null;

                if (! $material) {
                    return null;
                }

                return [
                    'material_id' => (string) $material->id,
                    'material_nama' => $material->nama_bahan,
                    'jumlah' => (float) ($recipe['jumlah'] ?? 0),
                    'satuan' => $material->satuan,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function materialRows(): array
    {
        return BahanBaku::orderBy('nama_bahan')->get()
            ->map(fn (BahanBaku $material): array => [
                'id' => (string) $material->id,
                'nama' => $material->nama_bahan,
                'kategori' => $material->kategori ?? 'Lainnya',
                'satuan' => $material->satuan,
                'stok' => (float) $material->stok,
                'stok_minimum' => (float) $material->stok_minimum,
                'catatan' => $material->catatan ?? '',
            ])
            ->all();
    }

    private function batchRows(): array
    {
        return BatchBahan::with(['bahanBaku', 'supplier'])
            ->orderBy('tanggal_kadaluarsa')
            ->orderBy('tanggal_masuk')
            ->get()
            ->map(fn (BatchBahan $batch): array => [
                'id' => (string) $batch->id,
                'material_id' => (string) $batch->bahan_baku_id,
                'material_nama' => $batch->bahanBaku?->nama_bahan ?? '-',
                'supplier_id' => (string) $batch->supplier_id,
                'supplier_nama' => $batch->supplier?->nama_supplier ?? '-',
                'kode_batch' => $batch->kode_batch,
                'jumlah' => (float) $batch->jumlah,
                'jumlah_sisa' => $batch->jumlah_sisa === null
                    ? (float) $batch->jumlah
                    : (float) $batch->jumlah_sisa,
                'satuan' => $batch->bahanBaku?->satuan ?? '',
                'tanggal_masuk' => $batch->tanggal_masuk?->toDateString()
                    ?? $batch->created_at?->toDateString()
                    ?? now()->toDateString(),
                'tanggal_kedaluwarsa' => $batch->tanggal_kadaluarsa?->toDateString(),
                'catatan' => $batch->catatan ?? '',
                'status' => $batch->status,
            ])
            ->all();
    }

    private function purchaseRows(): array
    {
        return PembelianBahan::with(['supplier', 'bahanBaku'])
            ->latest('tanggal_pesan')
            ->get()
            ->map(fn (PembelianBahan $purchase): array => [
                'id' => (string) $purchase->id,
                'supplier_id' => (string) $purchase->supplier_id,
                'supplier_nama' => $purchase->supplier?->nama_supplier ?? '-',
                'material_id' => (string) $purchase->bahan_baku_id,
                'material_nama' => $purchase->bahanBaku?->nama_bahan ?? '-',
                'satuan' => $purchase->bahanBaku?->satuan ?? '',
                'tanggal' => $purchase->tanggal_pesan->toDateString(),
                'jumlah' => (float) $purchase->jumlah,
                'harga_per_unit' => (float) $purchase->harga_per_unit,
                'total_estimasi' => (float) ($purchase->total_estimasi ?? 0),
                'catatan' => $purchase->catatan ?? '',
                'status' => $this->purchaseStatusLabel($purchase->status),
            ])
            ->all();
    }

    private function productionRows(): array
    {
        return Produksi::with(['produk', 'details.batch.bahanBaku'])
            ->orderByDesc('tanggal_produksi')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Produksi $production): array => [
                'id' => (string) $production->id,
                'produk_id' => (string) $production->produk_id,
                'produk_nama' => $production->produk?->nama_produk ?? '-',
                'tanggal' => $production->tanggal_produksi->toDateString(),
                'jumlah' => (int) $production->jumlah,
                'catatan' => $production->catatan ?? '',
                'bahan_terpakai' => $production->details->map(fn (DetailProduksi $detail): array => [
                    'batch_id' => (string) $detail->batch_bahan_id,
                    'kode_batch' => $detail->batch?->kode_batch ?? '-',
                    'material_nama' => $detail->batch?->bahanBaku?->nama_bahan ?? '-',
                    'jumlah' => (float) $detail->jumlah,
                    'satuan' => $detail->batch?->bahanBaku?->satuan ?? '',
                ])->all(),
            ])
            ->all();
    }

    private function orderRows(?int $limit = null): array
    {
        $query = PreOrder::with('details.produk')
            ->orderByDesc('tanggal_pengambilan')
            ->orderByDesc('id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get()
            ->map(fn (PreOrder $order): array => $this->formatOrder($order))
            ->all();
    }

    private function formatOrder(PreOrder $order): array
    {
        $products = $order->details->map(
            fn ($detail): ?string => $detail->nama_produk ?: $detail->produk?->nama_produk,
        )->filter()->join(', ');

        return [
            'id' => 'po-'.$order->id,
            'pelanggan' => $order->nama_pelanggan,
            'tanggal' => $order->tanggal_pengambilan->toDateString(),
            'produk' => $products,
            'jumlah' => $order->details->sum('jumlah'),
            'total' => (float) $order->total_harga,
            'catatan' => $order->catatan ?? '',
            'status' => match ($order->status) {
                'diproses' => 'Diproses',
                'siap_diambil' => 'Siap Diambil',
                'selesai' => 'Selesai',
                'dibatalkan' => 'Dibatalkan',
                default => 'Menunggu Konfirmasi',
            },
        ];
    }

    private function newOrderCode(): string
    {
        do {
            $code = 'PO-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (PreOrder::where('kode_po', $code)->exists());

        return $code;
    }

    private function purchaseStatusLabel(string $status): string
    {
        return match ($status) {
            'diproses' => 'Diproses',
            'dikirim' => 'Dikirim',
            'diterima' => 'Diterima',
            'dibatalkan' => 'Dibatalkan',
            default => 'Direncanakan',
        };
    }
}
