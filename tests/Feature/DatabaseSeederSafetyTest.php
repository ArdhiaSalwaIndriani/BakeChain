<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_preserves_existing_demo_keys_and_can_be_repeated(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@bakechain.com',
            'name' => 'Existing admin name',
            'role' => User::ROLE_CUSTOMER,
            'password' => 'existing-admin-password',
        ]);
        $owner = User::factory()->create([
            'email' => 'pemilik@bakechain.com',
            'name' => 'Existing owner name',
            'role' => User::ROLE_CUSTOMER,
            'password' => 'existing-owner-password',
        ]);
        $supplierUser = User::factory()->create([
            'email' => 'supplier@bakechain.com',
            'name' => 'Existing supplier user',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $supplierId = DB::table('suppliers')->insertGetId([
            'user_id' => $supplierUser->id,
            'nama_supplier' => 'Existing supplier name',
            'kontak' => 'Existing contact',
            'alamat' => 'Existing address',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ingredientId = DB::table('bahan_baku')->insertGetId([
            'nama_bahan' => 'Tepung Terigu',
            'satuan' => 'kg',
            'stok' => 987,
            'stok_minimum' => 25,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $purchaseId = DB::table('pembelian_bahan')->insertGetId([
            'supplier_id' => $supplierId,
            'bahan_baku_id' => $ingredientId,
            'kode_pembelian' => 'PB-2610-002',
            'tanggal_pesan' => now()->toDateString(),
            'jumlah' => 12,
            'harga_per_unit' => 100,
            'status' => 'existing-status',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('batch_bahan')->insert([
            'bahan_baku_id' => $ingredientId,
            'supplier_id' => $supplierId,
            'pembelian_bahan_id' => $purchaseId,
            'kode_batch' => 'GP-2610-A',
            'jumlah' => 12,
            'tanggal_masuk' => now()->toDateString(),
            'tanggal_kadaluarsa' => now()->addDays(90)->toDateString(),
            'status' => 'existing-status',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->seed();
        $this->seed();

        $this->assertSame('Existing admin name', $admin->fresh()->name);
        $this->assertSame(User::ROLE_CUSTOMER, $admin->fresh()->role);
        $this->assertTrue(Hash::check('existing-owner-password', $owner->fresh()->password));
        $this->assertSame('Existing supplier name', DB::table('suppliers')->where('id', $supplierId)->value('nama_supplier'));
        $this->assertEquals(987, (float) DB::table('bahan_baku')->where('id', $ingredientId)->value('stok'));
        $this->assertSame('existing-status', DB::table('pembelian_bahan')->where('id', $purchaseId)->value('status'));
        $this->assertSame(1, DB::table('batch_bahan')->where('supplier_id', $supplierId)->where('kode_batch', 'GP-2610-A')->count());
        $this->assertNotNull(DB::table('batch_bahan')->where('supplier_id', $supplierId)->where('kode_batch', 'GP-2610-A')->value('tanggal_masuk'));
        $this->assertSame(1, DB::table('users')->where('email', 'admin@bakechain.com')->count());
        $this->assertSame(1, DB::table('pembelian_bahan')->where('kode_pembelian', 'PB-2610-002')->count());
    }
}
