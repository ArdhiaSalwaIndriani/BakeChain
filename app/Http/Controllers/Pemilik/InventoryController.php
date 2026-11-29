<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\BatchBahan;
use App\Models\BahanBaku;
use App\Models\PembelianBahan;
use App\Models\PenerimaanBahan;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function suppliers(): View
    {
        return view('pemilik.supplier', [
            'suppliers' => $this->supplierRows(),
            'supplier' => null,
        ]);
    }

    public function editSupplier(int $id): View
    {
        return view('pemilik.supplier', [
            'suppliers' => $this->supplierRows(),
            'supplier' => $this->supplierRow(Supplier::findOrFail($id)),
        ]);
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        Supplier::create($this->validateSupplier($request));

        return redirect()->route('pemilik.supplier.index')
            ->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function updateSupplier(Request $request, int $id): RedirectResponse
    {
        Supplier::findOrFail($id)->update($this->validateSupplier($request));

        return redirect()->route('pemilik.supplier.index')
            ->with('success', 'Data supplier berhasil diperbarui.');
    }

    public function destroySupplier(int $id): RedirectResponse
    {
        $supplier = Supplier::findOrFail($id);

        if (
            $supplier->user_id !== null
            || $supplier->pembelian()->exists()
            || $supplier->batches()->exists()
        ) {
            throw ValidationException::withMessages([
                'supplier' => 'Supplier yang terhubung ke akun atau memiliki riwayat pembelian/batch tidak dapat dihapus.',
            ]);
        }

        $supplier->delete();

        return redirect()->route('pemilik.supplier.index')
            ->with('success', 'Supplier berhasil dihapus.');
    }

    public function materials(): View
    {
        return view('pemilik.bahan-baku', [
            'materials' => $this->materialRows(),
            'material' => null,
        ]);
    }

    public function editMaterial(int $id): View
    {
        return view('pemilik.bahan-baku', [
            'materials' => $this->materialRows(),
            'material' => $this->materialRow(BahanBaku::findOrFail($id)),
        ]);
    }

    public function storeMaterial(Request $request): RedirectResponse
    {
        $data = $this->validateMaterial($request);
        $data['stok'] = 0;
        BahanBaku::create($data);

        return redirect()->route('pemilik.bahan-baku.index')
            ->with('success', 'Bahan baku berhasil ditambahkan.');
    }

    public function updateMaterial(Request $request, int $id): RedirectResponse
    {
        BahanBaku::findOrFail($id)->update($this->validateMaterial($request, $id));

        return redirect()->route('pemilik.bahan-baku.index')
            ->with('success', 'Data bahan baku berhasil diperbarui.');
    }

    public function destroyMaterial(int $id): RedirectResponse
    {
        $material = BahanBaku::findOrFail($id);

        if (
            $material->pembelian()->exists()
            || $material->batches()->exists()
            || $material->resepProduk()->exists()
        ) {
            throw ValidationException::withMessages([
                'material' => 'Bahan baku yang sudah dipakai pada pembelian, batch, atau resep tidak dapat dihapus.',
            ]);
        }

        $material->delete();

        return redirect()->route('pemilik.bahan-baku.index')
            ->with('success', 'Bahan baku berhasil dihapus.');
    }

    public function purchases(): View
    {
        return view('pemilik.pembelian', [
            'purchases' => $this->purchaseRows(),
            'suppliers' => $this->supplierRows(),
            'materials' => $this->materialRows(),
            'purchase' => null,
        ]);
    }

    public function editPurchase(int $id): View
    {
        return view('pemilik.pembelian', [
            'purchases' => $this->purchaseRows(),
            'suppliers' => $this->supplierRows(),
            'materials' => $this->materialRows(),
            'purchase' => $this->purchaseRow(PembelianBahan::with(['supplier', 'bahanBaku'])->findOrFail($id)),
        ]);
    }

    public function storePurchase(Request $request): RedirectResponse
    {
        $data = $this->validatePurchase($request);
        $data['kode_pembelian'] = $this->newPurchaseCode();
        $data['total_estimasi'] = filled($data['harga_per_unit'])
            ? (float) $data['jumlah'] * (float) $data['harga_per_unit']
            : null;
        $data['status'] = PembelianBahan::STATUS_DIRENCANAKAN;
        PembelianBahan::create($data);

        return redirect()->route('pemilik.pembelian.index')
            ->with('success', 'Rencana pembelian berhasil dicatat.');
    }

    public function updatePurchase(Request $request, int $id): RedirectResponse
    {
        $purchase = PembelianBahan::findOrFail($id);
        $this->ensurePurchaseEditable($purchase);
        $data = $this->validatePurchase($request);
        $data['total_estimasi'] = filled($data['harga_per_unit'])
            ? (float) $data['jumlah'] * (float) $data['harga_per_unit']
            : null;
        $purchase->update($data);

        return redirect()->route('pemilik.pembelian.index')
            ->with('success', 'Rencana pembelian berhasil diperbarui.');
    }

    public function destroyPurchase(int $id): RedirectResponse
    {
        $purchase = PembelianBahan::findOrFail($id);
        $this->ensurePurchaseEditable($purchase);
        $purchase->delete();

        return redirect()->route('pemilik.pembelian.index')
            ->with('success', 'Rencana pembelian berhasil dihapus.');
    }

    public function receipts(): View
    {
        return view('pemilik.penerimaan', [
            'purchases' => $this->purchaseRows(),
            'receipts' => $this->receiptRows(),
            'receipt' => null,
        ]);
    }

    public function editReceipt(int $id): View
    {
        return view('pemilik.penerimaan', [
            'purchases' => $this->purchaseRows(),
            'receipts' => $this->receiptRows(),
            'receipt' => $this->receiptRow(PenerimaanBahan::with('pembelian.supplier', 'pembelian.bahanBaku')->findOrFail($id)),
        ]);
    }

    public function storeReceipt(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'purchase_id' => ['required', 'integer', Rule::exists('pembelian_bahan', 'id')],
            'tanggal' => ['required', 'date'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($data): void {
            $purchase = PembelianBahan::query()->lockForUpdate()->findOrFail($data['purchase_id']);
            $remaining = $this->remainingReceiptQuantity($purchase);

            if ((float) $data['jumlah'] > $remaining) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah penerimaan melebihi sisa rencana pembelian.',
                ]);
            }

            PenerimaanBahan::create([
                'pembelian_bahan_id' => $purchase->id,
                'tanggal_terima' => $data['tanggal'],
                'jumlah' => $data['jumlah'],
                'catatan' => $data['catatan'] ?? null,
            ]);

            $this->refreshPurchaseStatus($purchase);
        });

        return redirect()->route('pemilik.penerimaan.index')
            ->with('success', 'Penerimaan bahan berhasil dicatat.');
    }

    public function updateReceipt(Request $request, int $id): RedirectResponse
    {
        $receipt = PenerimaanBahan::with('pembelian')->findOrFail($id);
        $data = $request->validate([
            'purchase_id' => ['required', 'integer', Rule::exists('pembelian_bahan', 'id')],
            'tanggal' => ['required', 'date'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $receipt): void {
            $purchase = PembelianBahan::query()->lockForUpdate()->findOrFail($data['purchase_id']);
            $allocated = (float) $receipt->batches()->sum('jumlah');
            $otherReceipts = (float) $purchase->penerimaan()
                ->where('id', '<>', $receipt->id)
                ->sum('jumlah');
            $newTotal = $otherReceipts + (float) $data['jumlah'];

            if (
                ($receipt->pembelian_bahan_id !== $purchase->id && $allocated > 0)
                || $newTotal > (float) $purchase->jumlah
                || (float) $data['jumlah'] < $allocated
            ) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah penerimaan tidak boleh kurang dari batch yang sudah dibuat atau melebihi rencana.',
                ]);
            }

            $oldPurchase = $receipt->pembelian;
            $receipt->update([
                'pembelian_bahan_id' => $purchase->id,
                'tanggal_terima' => $data['tanggal'],
                'jumlah' => $data['jumlah'],
                'catatan' => $data['catatan'] ?? null,
            ]);
            $receipt->batches()->update(['tanggal_masuk' => $data['tanggal']]);
            $this->refreshPurchaseStatus($purchase);
            if ($oldPurchase->isNot($purchase)) {
                $this->refreshPurchaseStatus($oldPurchase);
            }
        });

        return redirect()->route('pemilik.penerimaan.index')
            ->with('success', 'Data penerimaan berhasil diperbarui.');
    }

    public function destroyReceipt(int $id): RedirectResponse
    {
        $receipt = PenerimaanBahan::with('pembelian')->findOrFail($id);

        if ($receipt->batches()->exists()) {
            throw ValidationException::withMessages([
                'receipt' => 'Penerimaan yang sudah dialokasikan ke batch tidak dapat dihapus.',
            ]);
        }

        $purchase = $receipt->pembelian;
        $receipt->delete();
        $this->refreshPurchaseStatus($purchase);

        return redirect()->route('pemilik.penerimaan.index')
            ->with('success', 'Data penerimaan berhasil dihapus.');
    }

    public function batches(): View
    {
        $batches = $this->batchRows();
        $today = Carbon::today();
        $soonDate = $today->copy()->addDays(30);
        $soonCount = collect($batches)->filter(
            fn (array $batch): bool => filled($batch['tanggal_kedaluwarsa'])
                && Carbon::parse($batch['tanggal_kedaluwarsa'])->betweenIncluded($today, $soonDate)
        )->count();
        $expiredCount = collect($batches)->filter(
            fn (array $batch): bool => filled($batch['tanggal_kedaluwarsa'])
                && Carbon::parse($batch['tanggal_kedaluwarsa'])->lt($today)
        )->count();

        return view('pemilik.batch', [
            'batches' => $batches,
            'receipts' => $this->receiptRows(),
            'batch' => null,
            'today' => $today,
            'soonDate' => $soonDate,
            'soonCount' => $soonCount,
            'expiredCount' => $expiredCount,
        ]);
    }

    public function editBatch(int $id): View
    {
        $batch = BatchBahan::with(['bahanBaku', 'supplier'])->findOrFail($id);
        $batches = $this->batchRows();
        $today = Carbon::today();
        $soonDate = $today->copy()->addDays(30);
        $soonCount = collect($batches)->filter(
            fn (array $item): bool => filled($item['tanggal_kedaluwarsa'])
                && Carbon::parse($item['tanggal_kedaluwarsa'])->betweenIncluded($today, $soonDate)
        )->count();
        $expiredCount = collect($batches)->filter(
            fn (array $item): bool => filled($item['tanggal_kedaluwarsa'])
                && Carbon::parse($item['tanggal_kedaluwarsa'])->lt($today)
        )->count();

        return view('pemilik.batch', [
            'batches' => $batches,
            'receipts' => $this->receiptRows(),
            'batch' => $this->batchRow($batch),
            'today' => $today,
            'soonDate' => $soonDate,
            'soonCount' => $soonCount,
            'expiredCount' => $expiredCount,
        ]);
    }

    public function storeBatch(Request $request): RedirectResponse
    {
        $data = $this->validateBatch($request);

        DB::transaction(function () use ($data): void {
            $receipt = PenerimaanBahan::with('pembelian.bahanBaku')
                ->lockForUpdate()
                ->findOrFail($data['receipt_id']);
            $remaining = $this->remainingBatchQuantity($receipt);

            if ((float) $data['jumlah'] > $remaining) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah batch melebihi sisa bahan yang diterima.',
                ]);
            }

            $purchase = $receipt->pembelian;
            BatchBahan::create([
                'bahan_baku_id' => $purchase->bahan_baku_id,
                'supplier_id' => $purchase->supplier_id,
                'pembelian_bahan_id' => $purchase->id,
                'penerimaan_bahan_id' => $receipt->id,
                'kode_batch' => $data['kode_batch'],
                'jumlah' => $data['jumlah'],
                'jumlah_sisa' => $data['jumlah'],
                'tanggal_masuk' => $receipt->tanggal_terima,
                'tanggal_kadaluarsa' => $data['tanggal_kedaluwarsa'],
                'status' => 'tersedia',
                'catatan' => $data['catatan'] ?? null,
            ]);

            $purchase->bahanBaku()->increment('stok', (float) $data['jumlah']);
        });

        return redirect()->route('pemilik.batch.index')
            ->with('success', 'Batch bahan berhasil ditambahkan.');
    }

    public function updateBatch(Request $request, int $id): RedirectResponse
    {
        $batch = BatchBahan::with(['penerimaan.pembelian'])->findOrFail($id);
        $this->ensureBatchUnused($batch);
        $data = $this->validateBatch($request, $batch->id);

        DB::transaction(function () use ($data, $batch): void {
            $receipt = PenerimaanBahan::with('pembelian.bahanBaku')
                ->lockForUpdate()
                ->findOrFail($data['receipt_id']);
            $remaining = $this->remainingBatchQuantity($receipt, $batch->id);
            $oldQuantity = (float) $batch->jumlah;
            $oldMaterial = $batch->bahanBaku;

            if ((float) $data['jumlah'] > $remaining) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah batch melebihi sisa bahan yang diterima.',
                ]);
            }

            $newPurchase = $receipt->pembelian;
            $batch->update([
                'bahan_baku_id' => $newPurchase->bahan_baku_id,
                'supplier_id' => $newPurchase->supplier_id,
                'pembelian_bahan_id' => $newPurchase->id,
                'penerimaan_bahan_id' => $receipt->id,
                'kode_batch' => $data['kode_batch'],
                'jumlah' => $data['jumlah'],
                'jumlah_sisa' => $data['jumlah'],
                'tanggal_masuk' => $receipt->tanggal_terima,
                'tanggal_kadaluarsa' => $data['tanggal_kedaluwarsa'],
                'status' => 'tersedia',
                'catatan' => $data['catatan'] ?? null,
            ]);

            if ($oldMaterial->is($newPurchase->bahanBaku)) {
                $oldMaterial->increment('stok', (float) $data['jumlah'] - $oldQuantity);
            } else {
                $oldMaterial->decrement('stok', $oldQuantity);
                $newPurchase->bahanBaku()->increment('stok', (float) $data['jumlah']);
            }
        });

        return redirect()->route('pemilik.batch.index')
            ->with('success', 'Data batch berhasil diperbarui.');
    }

    public function destroyBatch(int $id): RedirectResponse
    {
        $batch = BatchBahan::with('bahanBaku')->findOrFail($id);
        $this->ensureBatchUnused($batch);

        DB::transaction(function () use ($batch): void {
            $batch->bahanBaku()->decrement('stok', (float) $batch->jumlah);
            $batch->delete();
        });

        return redirect()->route('pemilik.batch.index')
            ->with('success', 'Batch bahan berhasil dihapus.');
    }

    private function validateSupplier(Request $request): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:1000'],
        ]);

        return [
            'nama_supplier' => $data['nama'],
            'kontak' => $data['kontak'] ?? null,
            'telepon' => $data['telepon'] ?? null,
            'email' => $data['email'] ?? null,
            'alamat' => $data['alamat'] ?? null,
        ];
    }

    private function validateMaterial(Request $request, ?int $id = null): array
    {
        $data = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('bahan_baku', 'nama_bahan')->ignore($id),
            ],
            'kategori' => ['required', 'string', 'max:100'],
            'satuan' => ['required', 'string', 'max:50'],
            'stok_minimum' => ['required', 'numeric', 'min:0', 'max:999999'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        return [
            'nama_bahan' => $data['nama'],
            'kategori' => $data['kategori'],
            'satuan' => $data['satuan'],
            'stok_minimum' => $data['stok_minimum'],
            'catatan' => $data['catatan'] ?? null,
        ];
    }

    private function validatePurchase(Request $request): array
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')],
            'material_id' => ['required', 'integer', Rule::exists('bahan_baku', 'id')],
            'tanggal' => ['required', 'date'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'harga_per_unit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        return [
            'supplier_id' => $data['supplier_id'],
            'bahan_baku_id' => $data['material_id'],
            'tanggal_pesan' => $data['tanggal'],
            'jumlah' => $data['jumlah'],
            'harga_per_unit' => $data['harga_per_unit'] ?? 0,
            'catatan' => $data['catatan'] ?? null,
        ];
    }

    private function validateBatch(Request $request, ?int $batchId = null): array
    {
        $data = $request->validate([
            'receipt_id' => ['required', 'integer', Rule::exists('penerimaan_bahan', 'id')],
            'kode_batch' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'tanggal_kedaluwarsa' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $receipt = PenerimaanBahan::findOrFail($data['receipt_id']);
        $supplierId = $receipt->pembelian_bahan_id
            ? PembelianBahan::whereKey($receipt->pembelian_bahan_id)->value('supplier_id')
            : null;
        $duplicateCode = BatchBahan::query()
            ->where('supplier_id', $supplierId)
            ->where('kode_batch', $data['kode_batch'])
            ->when($batchId, fn ($query) => $query->where('id', '<>', $batchId))
            ->exists();

        if ($duplicateCode) {
            throw ValidationException::withMessages([
                'kode_batch' => 'Kode batch sudah digunakan oleh supplier tersebut.',
            ]);
        }

        $request->validate([
            'tanggal_kedaluwarsa' => ['after_or_equal:'.$receipt->tanggal_terima],
        ], [
            'tanggal_kedaluwarsa.after_or_equal' => 'Tanggal kedaluwarsa harus setelah tanggal penerimaan.',
        ]);

        return $data;
    }

    private function ensurePurchaseEditable(PembelianBahan $purchase): void
    {
        if ($purchase->penerimaan()->exists() || $purchase->batches()->exists()) {
            throw ValidationException::withMessages([
                'purchase' => 'Pembelian yang sudah memiliki penerimaan atau batch tidak dapat diubah atau dihapus.',
            ]);
        }
    }

    private function ensureBatchUnused(BatchBahan $batch): void
    {
        if ($batch->detailProduksi()->exists()) {
            throw ValidationException::withMessages([
                'batch' => 'Batch yang sudah digunakan pada produksi tidak dapat diubah atau dihapus.',
            ]);
        }
    }

    private function remainingReceiptQuantity(PembelianBahan $purchase): float
    {
        return max(0, (float) $purchase->jumlah - (float) $purchase->penerimaan()->sum('jumlah'));
    }

    private function remainingBatchQuantity(PenerimaanBahan $receipt, ?int $exceptBatchId = null): float
    {
        $allocated = $receipt->batches()
            ->when($exceptBatchId, fn ($query) => $query->where('id', '<>', $exceptBatchId))
            ->sum('jumlah');

        return max(0, (float) $receipt->jumlah - (float) $allocated);
    }

    private function refreshPurchaseStatus(PembelianBahan $purchase): void
    {
        $received = (float) $purchase->penerimaan()->sum('jumlah');

        if ($received >= (float) $purchase->jumlah) {
            $purchase->update([
                'status' => PembelianBahan::STATUS_DITERIMA,
                'diterima_at' => $purchase->diterima_at ?? now(),
            ]);
        } elseif ($purchase->status === PembelianBahan::STATUS_DITERIMA) {
            $purchase->update([
                'status' => PembelianBahan::STATUS_DIKIRIM,
                'diterima_at' => null,
            ]);
        }
    }

    private function newPurchaseCode(): string
    {
        do {
            $code = 'PB-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (PembelianBahan::where('kode_pembelian', $code)->exists());

        return $code;
    }

    private function supplierRows(): array
    {
        return Supplier::query()->orderBy('nama_supplier')->get()
            ->map(fn (Supplier $supplier): array => $this->supplierRow($supplier))
            ->all();
    }

    private function supplierRow(Supplier $supplier): array
    {
        return [
            'id' => (string) $supplier->id,
            'nama' => $supplier->nama_supplier,
            'kontak' => $supplier->kontak ?? '',
            'telepon' => $supplier->telepon ?? '',
            'email' => $supplier->email ?? '',
            'alamat' => $supplier->alamat ?? '',
        ];
    }

    private function materialRows(): array
    {
        return BahanBaku::query()->orderBy('nama_bahan')->get()
            ->map(fn (BahanBaku $material): array => $this->materialRow($material))
            ->all();
    }

    private function materialRow(BahanBaku $material): array
    {
        return [
            'id' => (string) $material->id,
            'nama' => $material->nama_bahan,
            'kategori' => $material->kategori ?? 'Lainnya',
            'satuan' => $material->satuan,
            'stok' => (float) $material->stok,
            'stok_minimum' => (float) $material->stok_minimum,
            'catatan' => $material->catatan ?? '',
        ];
    }

    private function purchaseRows(): array
    {
        return PembelianBahan::with(['supplier', 'bahanBaku'])
            ->latest('tanggal_pesan')
            ->get()
            ->map(fn (PembelianBahan $purchase): array => $this->purchaseRow($purchase))
            ->all();
    }

    private function purchaseRow(PembelianBahan $purchase): array
    {
        return [
            'id' => (string) $purchase->id,
            'kode_pembelian' => $purchase->kode_pembelian,
            'supplier_id' => (string) $purchase->supplier_id,
            'supplier_nama' => $purchase->supplier?->nama_supplier ?? '-',
            'material_id' => (string) $purchase->bahan_baku_id,
            'material_nama' => $purchase->bahanBaku?->nama_bahan ?? '-',
            'satuan' => $purchase->bahanBaku?->satuan ?? '',
            'tanggal' => $purchase->tanggal_pesan->toDateString(),
            'jumlah' => (float) $purchase->jumlah,
            'harga_per_unit' => (float) $purchase->harga_per_unit,
            'total_estimasi' => $purchase->total_estimasi === null ? null : (float) $purchase->total_estimasi,
            'catatan' => $purchase->catatan ?? '',
            'status' => $this->purchaseStatusLabel($purchase->status),
        ];
    }

    private function receiptRows(): array
    {
        return PenerimaanBahan::with('pembelian.supplier', 'pembelian.bahanBaku')
            ->latest('tanggal_terima')
            ->get()
            ->map(fn (PenerimaanBahan $receipt): array => $this->receiptRow($receipt))
            ->all();
    }

    private function receiptRow(PenerimaanBahan $receipt): array
    {
        $purchase = $receipt->pembelian;

        return [
            'id' => (string) $receipt->id,
            'purchase_id' => (string) $receipt->pembelian_bahan_id,
            'supplier_id' => (string) $purchase->supplier_id,
            'supplier_nama' => $purchase->supplier?->nama_supplier ?? '-',
            'material_id' => (string) $purchase->bahan_baku_id,
            'material_nama' => $purchase->bahanBaku?->nama_bahan ?? '-',
            'satuan' => $purchase->bahanBaku?->satuan ?? '',
            'tanggal' => $receipt->tanggal_terima->toDateString(),
            'jumlah' => (float) $receipt->jumlah,
            'catatan' => $receipt->catatan ?? '',
        ];
    }

    private function batchRows(): array
    {
        return BatchBahan::with(['bahanBaku', 'supplier'])
            ->orderBy('tanggal_kadaluarsa')
            ->orderBy('tanggal_masuk')
            ->get()
            ->map(fn (BatchBahan $batch): array => $this->batchRow($batch))
            ->all();
    }

    private function batchRow(BatchBahan $batch): array
    {
        return [
            'id' => (string) $batch->id,
            'receipt_id' => $batch->penerimaan_bahan_id === null ? '' : (string) $batch->penerimaan_bahan_id,
            'material_id' => (string) $batch->bahan_baku_id,
            'material_nama' => $batch->bahanBaku?->nama_bahan ?? '-',
            'supplier_id' => (string) $batch->supplier_id,
            'supplier_nama' => $batch->supplier?->nama_supplier ?? '-',
            'kode_batch' => $batch->kode_batch,
            'jumlah' => (float) $batch->jumlah,
            'jumlah_sisa' => $batch->jumlah_sisa === null ? (float) $batch->jumlah : (float) $batch->jumlah_sisa,
            'satuan' => $batch->bahanBaku?->satuan ?? '',
            'tanggal_masuk' => $batch->tanggal_masuk?->toDateString()
                ?? $batch->created_at?->toDateString()
                ?? now()->toDateString(),
            'tanggal_kedaluwarsa' => $batch->tanggal_kadaluarsa?->toDateString(),
            'catatan' => $batch->catatan ?? '',
        ];
    }

    private function purchaseStatusLabel(string $status): string
    {
        return match ($status) {
            PembelianBahan::STATUS_DIPROSES => 'Diproses',
            PembelianBahan::STATUS_DIKIRIM => 'Dikirim',
            PembelianBahan::STATUS_DITERIMA => 'Diterima',
            PembelianBahan::STATUS_DIBATALKAN => 'Dibatalkan',
            default => 'Direncanakan',
        };
    }
}
