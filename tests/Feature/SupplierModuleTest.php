<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupplierModuleTest extends TestCase
{
    use RefreshDatabase;

    private function setupData(): array
    {
        $user = User::factory()->create(['role' => User::ROLE_SUPPLIER]);
        $other = User::factory()->create(['role' => User::ROLE_SUPPLIER]);

        $supplierId = DB::table('suppliers')->insertGetId([
            'user_id' => $user->id, 'nama_supplier' => 'Tepung Makmur',
            'kontak' => '0812', 'alamat' => 'Bandung', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherSupplierId = DB::table('suppliers')->insertGetId([
            'user_id' => $other->id, 'nama_supplier' => 'Gula Jaya',
            'kontak' => '0813', 'alamat' => 'Jakarta', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $bahanId = DB::table('bahan_baku')->insertGetId([
            'nama_bahan' => 'Tepung Terigu', 'satuan' => 'kg', 'stok' => 0, 'stok_minimum' => 10,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $make = fn (int $sid, string $kode) => DB::table('pembelian_bahan')->insertGetId([
            'supplier_id' => $sid, 'bahan_baku_id' => $bahanId, 'kode_pembelian' => $kode,
            'jumlah' => 50, 'harga_per_unit' => 12000, 'tanggal_pesan' => now()->toDateString(),
            'status' => 'direncanakan', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return [$user, $make($supplierId, 'PB-001'), $make($otherSupplierId, 'PB-002')];
    }

    public function test_pages_render_for_supplier(): void
    {
        [$user, $id] = $this->setupData();

        foreach (['dashboard', 'profil', 'permintaan', 'riwayat', 'batch'] as $page) {
            $this->actingAs($user)->get('/supplier/'.$page)->assertOk();
        }

        $this->actingAs($user)->get('/supplier/permintaan/'.$id)
            ->assertOk()->assertSee('PB-001')->assertSee('Tepung Terigu');
    }

    public function test_supplier_cannot_open_other_suppliers_purchase(): void
    {
        [$user, , $otherId] = $this->setupData();

        $this->actingAs($user)->get('/supplier/permintaan/'.$otherId)->assertNotFound();
        $this->actingAs($user)->patch('/supplier/permintaan/'.$otherId.'/status', ['status' => 'diproses'])->assertNotFound();
    }

    public function test_full_fulfilment_flow(): void
    {
        [$user, $id] = $this->setupData();
        $url = '/supplier/permintaan/'.$id;

        $this->actingAs($user)->patch($url.'/status', ['status' => 'dikirim'])->assertSessionHasErrors('status');

        $this->actingAs($user)->patch($url.'/status', ['status' => 'diproses'])->assertRedirect($url);
        $this->assertSame('diproses', DB::table('pembelian_bahan')->where('id', $id)->value('status'));

        $this->actingAs($user)->patch($url.'/status', ['status' => 'dikirim'])->assertSessionHasErrors('status');

        $this->actingAs($user)->post($url.'/batch', [
            'kode_batch' => 'B-1', 'jumlah' => 60, 'tanggal_kadaluarsa' => now()->addMonth()->toDateString(),
        ])->assertSessionHasErrors('jumlah');

        $this->actingAs($user)->post($url.'/batch', [
            'kode_batch' => 'B-1', 'jumlah' => 50, 'tanggal_kadaluarsa' => now()->addMonth()->toDateString(),
        ])->assertRedirect($url);

        $this->actingAs($user)->post($url.'/batch', [
            'kode_batch' => 'B-2', 'jumlah' => 1, 'tanggal_kadaluarsa' => now()->addMonth()->toDateString(),
        ])->assertSessionHasErrors('jumlah');

        $this->actingAs($user)->patch($url.'/status', ['status' => 'dikirim', 'catatan_pengiriman' => 'JNE 123'])->assertRedirect($url);

        $this->assertSame('dikirim', DB::table('pembelian_bahan')->where('id', $id)->value('status'));
        $this->assertSame('dikirim', DB::table('batch_bahan')->where('pembelian_bahan_id', $id)->value('status'));

        $this->actingAs($user)->get('/supplier/riwayat')->assertOk()->assertSee('PB-001')->assertSee('JNE 123');
        $this->actingAs($user)->get('/supplier/batch')->assertOk()->assertSee('B-1');
        $this->actingAs($user)->get('/supplier/dashboard')->assertOk();
        $this->actingAs($user)->get($url)->assertOk()->assertSee('Pesanan sedang dikirim');
    }

    public function test_unlinked_supplier_and_other_roles(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_SUPPLIER]);
        $this->actingAs($user)->get('/supplier/dashboard')->assertOk()->assertSee('belum ditautkan');
        $this->actingAs($user)->get('/supplier/permintaan')->assertRedirect('/supplier/dashboard');

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->actingAs($customer)->get('/supplier/dashboard')->assertRedirect('/customer/dashboard');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/supplier/dashboard')->assertRedirect('/login');
    }
}