<?php

namespace Tests\Feature;

use App\Models\BatchBahan;
use App\Models\BahanBaku;
use App\Models\DetailProduksi;
use App\Models\PembelianBahan;
use App\Models\PenerimaanBahan;
use App\Models\PreOrder;
use App\Models\Produk;
use App\Models\Produksi;
use App\Models\ResepProduk;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PemilikOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_operational_pages_render_without_database_records(): void
    {
        foreach ([
            '/pemilik/dashboard',
            '/pemilik/stok',
            '/pemilik/produksi',
            '/pemilik/produk',
            '/pemilik/pre-order',
            '/pemilik/riwayat',
            '/pemilik/laporan',
        ] as $page) {
            $this->withPemilikSession(['pemilik_login' => true])
                ->get($page)
                ->assertOk();
        }
    }

    public function test_owner_pages_require_an_authenticated_owner(): void
    {
        $this->get('/pemilik/produksi')->assertRedirect(route('login'));
        $this->withSession(['pemilik_login' => true])
            ->get('/pemilik/produksi')
            ->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => User::ROLE_CUSTOMER]))
            ->get('/pemilik/dashboard')
            ->assertRedirect(route('customer.dashboard'));
    }

    public function test_owner_login_authenticates_the_database_account_and_logout_clears_session(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'password' => 'pemilik-password-123',
        ]);

        $this->post('/login', [
            'role' => User::ROLE_PEMILIK,
            'email' => $owner->email,
            'password' => 'pemilik-password-123',
        ])->assertRedirect(route('pemilik.dashboard'))
            ->assertSessionHas('pemilik_login', true);

        $this->assertAuthenticatedAs($owner);
        $this->assertTrue(Hash::check('pemilik-password-123', $owner->fresh()->password));

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_owner_password_change_verifies_and_hashes_new_password(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'password' => 'current-password-123',
        ]);

        $this->actingAs($owner)->put('/pemilik/pengaturan-akun', [
            'password_lama' => 'current-password-123',
            'password_baru' => 'updated-password-456',
            'password_baru_confirmation' => 'updated-password-456',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('updated-password-456', $owner->fresh()->password));
    }

    public function test_owner_can_save_product_and_recipe_to_database(): void
    {
        $material = $this->createMaterial();

        $this->withPemilikSession(['pemilik_login' => true])
            ->post(route('pemilik.produk.store'), [
                'nama' => 'Roti Gandum',
                'kategori' => 'Roti',
                'harga' => 12000,
                'satuan' => 'pcs',
                'bahan' => [
                    ['material_id' => (string) $material->id, 'jumlah' => '0.25'],
                ],
            ])->assertRedirect(route('pemilik.produk.index'));

        $product = Produk::where('nama_produk', 'Roti Gandum')->firstOrFail();
        $this->assertDatabaseHas('produk', ['id' => $product->id, 'satuan' => 'pcs']);
        $this->assertDatabaseHas('resep_produk', [
            'produk_id' => $product->id,
            'bahan_baku_id' => $material->id,
            'jumlah_per_produk' => '0.250',
        ]);
        $this->withPemilikSession(['pemilik_login' => true])
            ->get(route('pemilik.produk.index'))
            ->assertOk()
            ->assertSee('Roti Gandum')
            ->assertSee('Tepung Terigu');
    }

    public function test_customer_preorder_appears_in_owner_queue_and_status_updates_database(): void
    {
        $material = $this->createMaterial();
        $owner = User::factory()->create(['role' => User::ROLE_PEMILIK]);

        $this->actingAs($owner)->post(route('pemilik.produk.store'), [
            'nama' => 'Roti Integrasi',
            'kategori' => 'Roti',
            'harga' => 10000,
            'satuan' => 'pcs',
            'bahan' => [
                ['material_id' => (string) $material->id, 'jumlah' => '0.2'],
            ],
        ])->assertRedirect(route('pemilik.produk.index'));

        $product = Produk::where('nama_produk', 'Roti Integrasi')->firstOrFail();
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->actingAs($customer)->get('/customer/products')
            ->assertOk()
            ->assertSee('Roti Integrasi');
        $this->post('/customer/cart/'.$product->id, ['jumlah' => 2])
            ->assertRedirect(route('customer.cart'));
        $this->post('/customer/checkout', [
            'tanggal_pengambilan' => now()->addDays(2)->toDateString(),
        ])->assertRedirect();

        $order = PreOrder::with('details')->firstOrFail();
        $this->assertSame('Roti Integrasi', $order->details->first()->nama_produk);

        $this->actingAs($owner)->get('/pemilik/pre-order')
            ->assertOk()
            ->assertSee('Roti Integrasi');
        $this->patch('/pemilik/pre-order/po-'.$order->id.'/status', [
            'status' => 'Diproses',
        ])->assertRedirect(route('pemilik.pesanan.index'));

        $this->assertSame('diproses', $order->fresh()->status);
    }

    public function test_owner_manual_order_is_saved_with_its_detail(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_PEMILIK]);
        $product = Produk::create([
            'nama_produk' => 'Brownies',
            'kategori' => 'Kue',
            'harga' => 15000,
            'satuan' => 'box',
            'stok' => 0,
        ]);

        $this->actingAs($owner)->post('/pemilik/pesanan', [
            'pelanggan' => 'Nadia',
            'tanggal' => now()->addDays(2)->toDateString(),
            'produk' => 'Brownies',
            'jumlah' => 2,
            'catatan' => 'Tanpa topping kacang',
        ])->assertRedirect(route('pemilik.dashboard'));

        $this->assertDatabaseHas('pre_orders', [
            'user_id' => $owner->id,
            'nama_pelanggan' => 'Nadia',
            'total_harga' => 30000,
        ]);
        $this->assertDatabaseHas('detail_pre_orders', [
            'nama_produk' => 'Brownies',
            'jumlah' => 2,
            'subtotal' => 30000,
        ]);
    }

    public function test_production_uses_batches_by_fefo_and_persists_consumption(): void
    {
        $material = $this->createMaterial();
        $supplier = $this->createSupplier();
        $product = $this->createProductWithRecipe($material, 2);
        $receipt = $this->createReceipt($supplier, $material, 23);
        $expired = $this->createBatch($supplier, $material, $receipt, 'FL-OLD', 10, now()->subDay());
        $later = $this->createBatch($supplier, $material, $receipt, 'FL-LATER', 10, now()->addDays(30));
        $sooner = $this->createBatch($supplier, $material, $receipt, 'FL-SOONER', 3, now()->addDays(3));

        $this->withPemilikSession(['pemilik_login' => true])
            ->post(route('pemilik.produksi.store'), [
                'produk_id' => $product->id,
                'tanggal' => now()->toDateString(),
                'jumlah' => 2,
            ])->assertRedirect(route('pemilik.produksi.index'));

        $this->assertSame(10.0, (float) $expired->fresh()->jumlah_sisa);
        $this->assertSame(0.0, (float) $sooner->fresh()->jumlah_sisa);
        $this->assertSame(9.0, (float) $later->fresh()->jumlah_sisa);
        $this->assertDatabaseHas('produksi', [
            'produk_id' => $product->id,
            'jumlah' => 2,
        ]);
        $this->assertDatabaseHas('detail_produksi', [
            'batch_bahan_id' => $sooner->id,
            'jumlah' => '3.000',
        ]);
        $this->assertDatabaseHas('detail_produksi', [
            'batch_bahan_id' => $later->id,
            'jumlah' => '1.000',
        ]);
    }

    public function test_failed_production_rolls_back_without_consuming_batch_stock(): void
    {
        $material = $this->createMaterial();
        $supplier = $this->createSupplier();
        $product = $this->createProductWithRecipe($material, 2);
        $receipt = $this->createReceipt($supplier, $material, 1);
        $batch = $this->createBatch($supplier, $material, $receipt, 'FL-ONLY', 1, now()->addDays(10));

        $this->withPemilikSession(['pemilik_login' => true])
            ->post(route('pemilik.produksi.store'), [
                'produk_id' => $product->id,
                'tanggal' => now()->toDateString(),
                'jumlah' => 1,
            ])->assertSessionHasErrors([
                'stok' => 'Stok Tepung Terigu yang belum kedaluwarsa tidak mencukupi.',
            ]);

        $this->assertSame(1.0, (float) $batch->fresh()->jumlah_sisa);
        $this->assertDatabaseCount('produksi', 0);
        $this->assertDatabaseCount('detail_produksi', 0);
    }

    public function test_batch_used_in_production_cannot_be_deleted(): void
    {
        $material = $this->createMaterial();
        $supplier = $this->createSupplier();
        $product = $this->createProductWithRecipe($material, 1);
        $receipt = $this->createReceipt($supplier, $material, 5);
        $batch = $this->createBatch($supplier, $material, $receipt, 'FL-USED', 5, now()->addDays(10));
        $production = Produksi::create([
            'produk_id' => $product->id,
            'tanggal_produksi' => today(),
            'jumlah' => 1,
        ]);
        DetailProduksi::create([
            'produksi_id' => $production->id,
            'batch_bahan_id' => $batch->id,
            'jumlah' => 2,
        ]);
        $batch->update(['jumlah_sisa' => 3]);

        $this->withPemilikSession(['pemilik_login' => true])
            ->delete(route('pemilik.batch.destroy', $batch->id))
            ->assertSessionHasErrors('batch');

        $this->assertDatabaseHas('batch_bahan', ['id' => $batch->id]);
    }

    public function test_legacy_supplier_and_material_payload_is_imported_without_removing_archive(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_PEMILIK]);
        $payload = [
            'suppliers' => [[
                'id' => 'legacy-supplier',
                'nama' => 'Supplier Arsip',
                'kontak' => 'Kontak Lama',
                'telepon' => '0811111111',
                'email' => 'legacy@example.test',
                'alamat' => 'Bandung',
            ]],
            'bahan_baku' => [[
                'id' => 'legacy-material',
                'nama' => 'Bahan Arsip',
                'kategori' => 'Bahan',
                'satuan' => 'kg',
                'stok_minimum' => '2',
                'catatan' => null,
            ]],
            'pembelian' => [],
            'penerimaan' => [],
            'batch_bahan' => [],
            'produk_bakery' => [],
            'produksi' => [],
            'pesanan' => [],
        ];
        DB::table('data_operasional_lama')->insert([
            'user_id' => $owner->id,
            'payload' => Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_11_25_000005_create_receipts_and_production_tables.php');
        $migration->up();

        $this->assertDatabaseHas('suppliers', [
            'nama_supplier' => 'Supplier Arsip',
            'telepon' => '0811111111',
        ]);
        $this->assertDatabaseHas('bahan_baku', [
            'nama_bahan' => 'Bahan Arsip',
            'stok_minimum' => 2,
        ]);
        $this->assertDatabaseHas('data_operasional_lama', ['user_id' => $owner->id]);
    }

    private function createSupplier(): Supplier
    {
        return Supplier::create([
            'nama_supplier' => 'Supplier Demo',
            'kontak' => 'Kontak',
            'telepon' => '08123456789',
            'email' => 'supplier@example.test',
            'alamat' => 'Bandung',
        ]);
    }

    private function createMaterial(): BahanBaku
    {
        return BahanBaku::create([
            'nama_bahan' => 'Tepung Terigu',
            'kategori' => 'Tepung & Serealia',
            'satuan' => 'kg',
            'stok' => 0,
            'stok_minimum' => 5,
        ]);
    }

    private function createProductWithRecipe(BahanBaku $material, float $amount): Produk
    {
        $product = Produk::create([
            'nama_produk' => 'Roti',
            'kategori' => 'Roti',
            'harga' => 10000,
            'satuan' => 'pcs',
            'stok' => 0,
        ]);
        ResepProduk::create([
            'produk_id' => $product->id,
            'bahan_baku_id' => $material->id,
            'jumlah_per_produk' => $amount,
        ]);

        return $product;
    }

    private function createReceipt(Supplier $supplier, BahanBaku $material, float $amount): PenerimaanBahan
    {
        $purchase = PembelianBahan::create([
            'supplier_id' => $supplier->id,
            'bahan_baku_id' => $material->id,
            'kode_pembelian' => 'PB-'.uniqid(),
            'tanggal_pesan' => today(),
            'jumlah' => $amount,
            'harga_per_unit' => 1000,
            'status' => 'diterima',
        ]);

        return PenerimaanBahan::create([
            'pembelian_bahan_id' => $purchase->id,
            'tanggal_terima' => today(),
            'jumlah' => $amount,
        ]);
    }

    private function createBatch(
        Supplier $supplier,
        BahanBaku $material,
        PenerimaanBahan $receipt,
        string $code,
        float $amount,
        Carbon $expiry,
    ): BatchBahan {
        return BatchBahan::create([
            'bahan_baku_id' => $material->id,
            'supplier_id' => $supplier->id,
            'pembelian_bahan_id' => $receipt->pembelian_bahan_id,
            'penerimaan_bahan_id' => $receipt->id,
            'kode_batch' => $code,
            'jumlah' => $amount,
            'jumlah_sisa' => $amount,
            'tanggal_masuk' => today(),
            'tanggal_kadaluarsa' => $expiry->toDateString(),
            'status' => 'tersedia',
        ]);
    }
}
