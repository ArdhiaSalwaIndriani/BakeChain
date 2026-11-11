<?php

namespace Tests\Feature;

use Tests\TestCase;

class PemilikOperationsTest extends TestCase
{
    public function test_owner_operational_pages_render_without_database_records(): void
    {
        $pages = [
            '/pemilik/stok',
            '/pemilik/produksi',
            '/pemilik/produk',
            '/pemilik/pre-order',
            '/pemilik/riwayat',
            '/pemilik/laporan',
        ];

        foreach ($pages as $page) {
            $this->withSession(['pemilik_login' => true])
                ->get($page)
                ->assertOk();
        }
    }

    public function test_operational_pages_require_an_owner_session(): void
    {
        $this->get('/pemilik/produksi')
            ->assertRedirect(route('login'));
    }

    public function test_owner_can_add_a_product_recipe_using_session_data(): void
    {
        $response = $this->withSession([
            'pemilik_login' => true,
            'bahan_baku' => [
                ['id' => 'flour', 'nama' => 'Tepung Terigu', 'satuan' => 'kg'],
            ],
        ])->post(route('pemilik.produk.store'), [
            'nama' => 'Roti Gandum',
            'kategori' => 'Roti',
            'harga' => 12000,
            'satuan' => 'pcs',
            'bahan' => [
                ['material_id' => 'flour', 'jumlah' => '0.25'],
            ],
        ]);

        $response->assertRedirect(route('pemilik.produk.index'))
            ->assertSessionHas('produk_bakery.0.nama', 'Roti Gandum')
            ->assertSessionHas('produk_bakery.0.bahan.0.material_nama', 'Tepung Terigu')
            ->assertSessionHas('produk_bakery.0.bahan.0.jumlah', 0.25);
    }

    public function test_owner_can_update_an_order_status(): void
    {
        $this->withSession([
            'pemilik_login' => true,
            'pesanan' => [
                [
                    'id' => 'order-1',
                    'pelanggan' => 'Pelanggan',
                    'status' => 'Menunggu Konfirmasi',
                ],
            ],
        ])->patch(route('pemilik.pesanan.status', 'order-1'), [
            'status' => 'Diproses',
        ])->assertRedirect(route('pemilik.pesanan.index'))
            ->assertSessionHas('pesanan.0.status', 'Diproses');
    }

    public function test_production_consumes_the_earliest_expiring_eligible_batches_first(): void
    {
        $today = now()->toDateString();
        $this->withSession([
            'pemilik_login' => true,
            'produk_bakery' => [
                [
                    'id' => 'bread',
                    'nama' => 'Roti',
                    'bahan' => [
                        [
                            'material_id' => 'flour',
                            'material_nama' => 'Tepung',
                            'jumlah' => 2,
                            'satuan' => 'kg',
                        ],
                    ],
                ],
            ],
            'batch_bahan' => [
                [
                    'id' => 'expired',
                    'material_id' => 'flour',
                    'kode_batch' => 'FL-OLD',
                    'tanggal_masuk' => now()->subDays(30)->toDateString(),
                    'tanggal_kedaluwarsa' => now()->subDay()->toDateString(),
                    'jumlah' => 10,
                    'satuan' => 'kg',
                ],
                [
                    'id' => 'later',
                    'material_id' => 'flour',
                    'kode_batch' => 'FL-LATER',
                    'tanggal_masuk' => now()->toDateString(),
                    'tanggal_kedaluwarsa' => now()->addDays(30)->toDateString(),
                    'jumlah' => 10,
                    'satuan' => 'kg',
                ],
                [
                    'id' => 'sooner',
                    'material_id' => 'flour',
                    'kode_batch' => 'FL-SOONER',
                    'tanggal_masuk' => now()->subDays(2)->toDateString(),
                    'tanggal_kedaluwarsa' => now()->addDays(3)->toDateString(),
                    'jumlah' => 3,
                    'satuan' => 'kg',
                ],
            ],
        ])->post(route('pemilik.produksi.store'), [
            'produk_id' => 'bread',
            'tanggal' => $today,
            'jumlah' => 2,
        ])->assertRedirect(route('pemilik.produksi.index'))
            ->assertSessionHas('batch_bahan.0.jumlah', 10)
            ->assertSessionHas('batch_bahan.1.jumlah_sisa', 9)
            ->assertSessionHas('batch_bahan.2.jumlah_sisa', 0)
            ->assertSessionHas('produksi.0.bahan_terpakai.0.kode_batch', 'FL-SOONER')
            ->assertSessionHas('produksi.0.bahan_terpakai.1.kode_batch', 'FL-LATER');
    }

    public function test_failed_production_does_not_consume_any_batch_stock(): void
    {
        $batches = [
            [
                'id' => 'flour-batch',
                'material_id' => 'flour',
                'kode_batch' => 'FL-ONLY',
                'tanggal_masuk' => now()->toDateString(),
                'tanggal_kedaluwarsa' => now()->addDays(10)->toDateString(),
                'jumlah' => 1,
                'satuan' => 'kg',
            ],
        ];

        $this->withSession([
            'pemilik_login' => true,
            'produk_bakery' => [
                [
                    'id' => 'bread',
                    'nama' => 'Roti',
                    'bahan' => [
                        [
                            'material_id' => 'flour',
                            'material_nama' => 'Tepung',
                            'jumlah' => 2,
                            'satuan' => 'kg',
                        ],
                    ],
                ],
            ],
            'batch_bahan' => $batches,
        ])->post(route('pemilik.produksi.store'), [
            'produk_id' => 'bread',
            'tanggal' => now()->toDateString(),
            'jumlah' => 1,
        ])->assertSessionHasErrors([
            'stok' => 'Stok Tepung yang belum kedaluwarsa tidak mencukupi.',
        ])->assertSessionHas('batch_bahan', $batches)
            ->assertSessionMissing('produksi');
    }

    public function test_owner_cannot_delete_a_batch_already_used_in_production(): void
    {
        $batch = [
        'id' => 'flour-batch',
        'jumlah' => 5,
        'jumlah_sisa' => 3,
        ];

        $this->withSession([
        'pemilik_login' => true,
        'batch_bahan' => [$batch],
        ])->delete(route('pemilik.batch.destroy', 'flour-batch'))
        ->assertSessionHasErrors([
            'batch' => 'Batch yang sudah dipakai pada produksi tidak dapat dihapus.',
        ])
        ->assertSessionHas('batch_bahan.0.jumlah_sisa', 3);
    }
}
