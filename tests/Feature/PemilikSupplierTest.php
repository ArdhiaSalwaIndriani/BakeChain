<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\PembelianBahan;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PemilikSupplierTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_update_and_delete_supplier_in_database(): void
    {
        $this->withPemilikSession(['pemilik_login' => true])
            ->post(route('pemilik.supplier.store'), [
                'nama' => 'Toko Pangan',
                'kontak' => 'Sari',
                'telepon' => '08123456789',
                'email' => 'sari@example.test',
                'alamat' => 'Bandung',
            ])->assertRedirect(route('pemilik.supplier.index'));

        $supplier = Supplier::where('nama_supplier', 'Toko Pangan')->firstOrFail();
        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'telepon' => '08123456789',
            'email' => 'sari@example.test',
        ]);

        $this->put(route('pemilik.supplier.update', $supplier->id), [
            'nama' => 'Toko Pangan Sejahtera',
            'kontak' => 'Sari',
            'telepon' => '08987654321',
            'email' => 'order@example.test',
            'alamat' => 'Jakarta',
        ])->assertRedirect(route('pemilik.supplier.index'));

        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'nama_supplier' => 'Toko Pangan Sejahtera',
            'telepon' => '08987654321',
        ]);

        $this->delete(route('pemilik.supplier.destroy', $supplier->id))
            ->assertRedirect(route('pemilik.supplier.index'));
        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
    }

    public function test_supplier_linked_to_supplier_account_cannot_be_deleted(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_SUPPLIER]);
        $supplier = Supplier::create([
            'user_id' => $user->id,
            'nama_supplier' => 'Akun Supplier',
        ]);

        $this->withPemilikSession(['pemilik_login' => true])
            ->delete(route('pemilik.supplier.destroy', $supplier->id))
            ->assertSessionHasErrors('supplier');

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'user_id' => $user->id]);
    }

    public function test_owner_can_create_update_and_delete_material_in_database(): void
    {
        $this->withPemilikSession(['pemilik_login' => true])
            ->post(route('pemilik.bahan-baku.store'), [
                'nama' => 'Tepung Protein Tinggi',
                'kategori' => 'Tepung',
                'satuan' => 'kg',
                'stok_minimum' => 3,
                'catatan' => 'Simpan di tempat kering',
            ])->assertRedirect(route('pemilik.bahan-baku.index'));

        $material = BahanBaku::where('nama_bahan', 'Tepung Protein Tinggi')->firstOrFail();
        $this->assertDatabaseHas('bahan_baku', [
            'id' => $material->id,
            'stok' => 0,
            'stok_minimum' => 3,
        ]);

        $this->put(route('pemilik.bahan-baku.update', $material->id), [
            'nama' => 'Tepung Roti',
            'kategori' => 'Tepung',
            'satuan' => 'gram',
            'stok_minimum' => 5,
            'catatan' => 'Bahan utama',
        ])->assertRedirect(route('pemilik.bahan-baku.index'));

        $this->assertDatabaseHas('bahan_baku', [
            'id' => $material->id,
            'nama_bahan' => 'Tepung Roti',
            'satuan' => 'gram',
            'stok_minimum' => 5,
        ]);

        $this->delete(route('pemilik.bahan-baku.destroy', $material->id))
            ->assertRedirect(route('pemilik.bahan-baku.index'));
        $this->assertDatabaseMissing('bahan_baku', ['id' => $material->id]);
    }

    public function test_purchase_receipt_and_batch_crud_persist_with_quantity_limits(): void
    {
        $this->withPemilikSession(['pemilik_login' => true])
            ->post(route('pemilik.supplier.store'), [
                'nama' => 'Supplier Bahan',
                'telepon' => '08123456789',
            ])->assertRedirect(route('pemilik.supplier.index'));
        $supplier = Supplier::where('nama_supplier', 'Supplier Bahan')->firstOrFail();

        $this->post(route('pemilik.bahan-baku.store'), [
            'nama' => 'Gula Pasir',
            'kategori' => 'Pemanis',
            'satuan' => 'kg',
            'stok_minimum' => 2,
        ])->assertRedirect(route('pemilik.bahan-baku.index'));
        $material = BahanBaku::where('nama_bahan', 'Gula Pasir')->firstOrFail();

        $this->post(route('pemilik.pembelian.store'), [
            'supplier_id' => $supplier->id,
            'material_id' => $material->id,
            'tanggal' => today()->toDateString(),
            'jumlah' => 10,
            'harga_per_unit' => 12000,
            'catatan' => 'Pembelian rutin',
        ])->assertRedirect(route('pemilik.pembelian.index'));

        $purchase = PembelianBahan::where('supplier_id', $supplier->id)->firstOrFail();
        $this->assertDatabaseHas('pembelian_bahan', [
            'id' => $purchase->id,
            'bahan_baku_id' => $material->id,
            'jumlah' => 10,
        ]);

        $this->put(route('pemilik.pembelian.update', $purchase->id), [
            'supplier_id' => $supplier->id,
            'material_id' => $material->id,
            'tanggal' => today()->toDateString(),
            'jumlah' => 12,
            'harga_per_unit' => 12500,
            'catatan' => 'Jumlah diperbarui',
        ])->assertRedirect(route('pemilik.pembelian.index'));
        $this->assertDatabaseHas('pembelian_bahan', ['id' => $purchase->id, 'jumlah' => 12]);

        $this->post(route('pemilik.penerimaan.store'), [
            'purchase_id' => $purchase->id,
            'tanggal' => today()->toDateString(),
            'jumlah' => 8,
            'catatan' => 'Diterima sebagian',
        ])->assertRedirect(route('pemilik.penerimaan.index'));
        $receiptId = (int) DB::table('penerimaan_bahan')
            ->where('pembelian_bahan_id', $purchase->id)
            ->value('id');
        $this->assertDatabaseHas('penerimaan_bahan', [
            'id' => $receiptId,
            'jumlah' => 8,
        ]);

        $this->post(route('pemilik.penerimaan.store'), [
            'purchase_id' => $purchase->id,
            'tanggal' => today()->toDateString(),
            'jumlah' => 5,
        ])->assertSessionHasErrors('jumlah');

        $this->put(route('pemilik.penerimaan.update', $receiptId), [
            'purchase_id' => $purchase->id,
            'tanggal' => today()->toDateString(),
            'jumlah' => 9,
            'catatan' => 'Sembilan kilogram diterima',
        ])->assertRedirect(route('pemilik.penerimaan.index'));
        $this->assertDatabaseHas('penerimaan_bahan', ['id' => $receiptId, 'jumlah' => 9]);

        $this->post(route('pemilik.batch.store'), [
            'receipt_id' => $receiptId,
            'kode_batch' => 'GULA-001',
            'jumlah' => 6,
            'tanggal_kedaluwarsa' => today()->addMonths(6)->toDateString(),
            'catatan' => 'Batch pertama',
        ])->assertRedirect(route('pemilik.batch.index'));

        $batchId = (int) DB::table('batch_bahan')
            ->where('kode_batch', 'GULA-001')
            ->value('id');
        $this->assertDatabaseHas('batch_bahan', [
            'id' => $batchId,
            'penerimaan_bahan_id' => $receiptId,
            'jumlah' => 6,
            'jumlah_sisa' => 6,
        ]);
        $this->assertSame(6.0, (float) $material->fresh()->stok);

        $this->post(route('pemilik.batch.store'), [
            'receipt_id' => $receiptId,
            'kode_batch' => 'GULA-002',
            'jumlah' => 5,
            'tanggal_kedaluwarsa' => today()->addMonths(6)->toDateString(),
        ])->assertSessionHasErrors('jumlah');

        $this->put(route('pemilik.batch.update', $batchId), [
            'receipt_id' => $receiptId,
            'kode_batch' => 'GULA-001',
            'jumlah' => 8,
            'tanggal_kedaluwarsa' => today()->addMonths(8)->toDateString(),
            'catatan' => 'Jumlah diperbarui',
        ])->assertRedirect(route('pemilik.batch.index'));
        $this->assertDatabaseHas('batch_bahan', [
            'id' => $batchId,
            'jumlah' => 8,
            'jumlah_sisa' => 8,
        ]);
        $this->assertSame(8.0, (float) $material->fresh()->stok);

        $this->delete(route('pemilik.batch.destroy', $batchId))
            ->assertRedirect(route('pemilik.batch.index'));
        $this->assertDatabaseMissing('batch_bahan', ['id' => $batchId]);
        $this->assertSame(0.0, (float) $material->fresh()->stok);

        $this->delete(route('pemilik.penerimaan.destroy', $receiptId))
            ->assertRedirect(route('pemilik.penerimaan.index'));
        $this->assertDatabaseMissing('penerimaan_bahan', ['id' => $receiptId]);

        $this->delete(route('pemilik.pembelian.destroy', $purchase->id))
            ->assertRedirect(route('pemilik.pembelian.index'));
        $this->assertDatabaseMissing('pembelian_bahan', ['id' => $purchase->id]);
    }

    public function test_owner_cannot_delete_supplier_or_material_with_purchase_history(): void
    {
        $supplier = Supplier::create(['nama_supplier' => 'Supplier Bersejarah']);
        $material = BahanBaku::create([
            'nama_bahan' => 'Mentega',
            'kategori' => 'Lemak',
            'satuan' => 'kg',
            'stok' => 0,
            'stok_minimum' => 1,
        ]);
        $purchase = PembelianBahan::create([
            'supplier_id' => $supplier->id,
            'bahan_baku_id' => $material->id,
            'kode_pembelian' => 'PB-HISTORY-001',
            'tanggal_pesan' => today(),
            'jumlah' => 1,
            'harga_per_unit' => 1000,
            'status' => PembelianBahan::STATUS_DIRENCANAKAN,
        ]);

        $this->withPemilikSession(['pemilik_login' => true])
            ->delete(route('pemilik.supplier.destroy', $supplier->id))
            ->assertSessionHasErrors('supplier');
        $this->delete(route('pemilik.bahan-baku.destroy', $material->id))
            ->assertSessionHasErrors('material');

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
        $this->assertDatabaseHas('bahan_baku', ['id' => $material->id]);
        $this->assertDatabaseHas('pembelian_bahan', ['id' => $purchase->id]);
    }
}
