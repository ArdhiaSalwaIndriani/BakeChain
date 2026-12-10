<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\PreOrder;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAvailabilityAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_profile_and_account_settings_display_owner_p_logo_and_identity(): void
    {
        $owner = User::factory()->create([
            'name' => 'Pemilik BakeChain',
            'email' => 'pemilik@bakechain.test',
            'role' => User::ROLE_PEMILIK,
        ]);

        $this->actingAs($owner)
            ->get(route('pemilik.pengaturan'))
            ->assertOk()
            ->assertSee('aria-label="Logo Pemilik">P<', false)
            ->assertSee('Pemilik BakeChain')
            ->assertSee('pemilik@bakechain.test');
    }

    public function test_owner_can_deactivate_and_reactivate_product(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_PEMILIK]);
        $product = Produk::create([
            'nama_produk' => 'Croissant Almond',
            'kategori' => 'Pastry',
            'harga' => 25000,
            'satuan' => 'pcs',
            'stok' => 0,
        ]);

        $this->assertTrue((bool) $product->fresh()->is_active);

        $this->actingAs($owner)
            ->patch(route('pemilik.produk.status', $product->id))
            ->assertRedirect(route('pemilik.produk.index'));

        $this->assertFalse((bool) $product->fresh()->is_active);

        $this->actingAs($owner)
            ->get(route('pemilik.produk.index'))
            ->assertOk()
            ->assertSee('Nonaktif')
            ->assertSee('Aktifkan');

        $this->actingAs($owner)
            ->patch(route('pemilik.produk.status', $product->id))
            ->assertRedirect(route('pemilik.produk.index'));

        $this->assertTrue((bool) $product->fresh()->is_active);
    }

    public function test_owner_can_create_inactive_product_from_form(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_PEMILIK]);
        $material = BahanBaku::create([
            'nama_bahan' => 'Mentega',
            'kategori' => 'Dairy',
            'satuan' => 'kg',
            'stok' => 0,
            'stok_minimum' => 1,
        ]);

        $this->actingAs($owner)
            ->post(route('pemilik.produk.store'), [
                'nama' => 'Brioche Spesial',
                'kategori' => 'Roti',
                'harga' => 30000,
                'satuan' => 'pcs',
                'is_active' => '0',
                'bahan' => [
                    ['material_id' => (string) $material->id, 'jumlah' => '0.1'],
                ],
            ])->assertRedirect(route('pemilik.produk.index'));

        $this->assertDatabaseHas('produk', [
            'nama_produk' => 'Brioche Spesial',
            'is_active' => false,
        ]);
    }

    public function test_customer_sees_notice_and_cannot_order_deactivated_product(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $product = Produk::create([
            'nama_produk' => 'Roti Cokelat',
            'kategori' => 'Roti',
            'harga' => 12000,
            'satuan' => 'pcs',
            'stok' => 0,
            'is_active' => false,
        ]);

        $this->actingAs($customer)
            ->get(route('customer.products'))
            ->assertOk()
            ->assertSee('Roti Cokelat')
            ->assertSee('Produk Nonaktif')
            ->assertSee('Produk ini sedang dinonaktifkan oleh toko dan tidak dapat dipesan saat ini.')
            ->assertSee('Tidak Dapat Dipesan');

        $this->actingAs($customer)
            ->get(route('customer.products.show', $product->id))
            ->assertOk()
            ->assertSee('Produk Sedang Dinonaktifkan')
            ->assertSee('Tidak Dapat Dipesan');

        $this->actingAs($customer)
            ->post(route('customer.cart.add', $product->id), ['jumlah' => 2])
            ->assertRedirect(route('customer.products.show', $product->id))
            ->assertSessionHasErrors('product');

        $this->assertEmpty(session('cart', []));
    }

    public function test_customer_cannot_checkout_product_deactivated_after_being_added_to_cart(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $product = Produk::create([
            'nama_produk' => 'Donat Gula',
            'kategori' => 'Donat',
            'harga' => 8000,
            'satuan' => 'pcs',
            'stok' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->post(route('customer.cart.add', $product->id), ['jumlah' => 3])
            ->assertRedirect(route('customer.cart'));

        $product->update(['is_active' => false]);

        $this->actingAs($customer)
            ->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('Produk ini sedang dinonaktifkan oleh toko dan tidak dapat dipesan');

        $this->actingAs($customer)
            ->get(route('customer.checkout'))
            ->assertRedirect(route('customer.cart'))
            ->assertSessionHasErrors('cart');

        $this->actingAs($customer)
            ->withSession([
                'cart' => [
                    $product->id => [
                        'nama_produk' => $product->nama_produk,
                        'harga' => (float) $product->harga,
                        'satuan' => $product->satuan,
                        'jumlah' => 3,
                    ],
                ],
            ])
            ->post(route('customer.checkout.store'), [
                'tanggal_pengambilan' => now()->addDays(2)->toDateString(),
            ])
            ->assertRedirect(route('customer.cart'))
            ->assertSessionHasErrors('cart');

        $this->assertSame(0, PreOrder::count());
    }
}
