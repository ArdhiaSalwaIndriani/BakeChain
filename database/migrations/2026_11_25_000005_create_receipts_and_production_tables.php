<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $legacyData = $this->legacyOwnerData();

        if (
            Schema::hasTable('pemilik_operational_data')
            && ! Schema::hasTable('data_operasional_lama')
        ) {
            Schema::rename('pemilik_operational_data', 'data_operasional_lama');
        }

        if (! Schema::hasColumn('suppliers', 'telepon')) {
            Schema::table('suppliers', function (Blueprint $table) {
                $table->string('telepon', 30)->nullable();
            });
        }

        if (! Schema::hasColumn('suppliers', 'email')) {
            Schema::table('suppliers', function (Blueprint $table) {
                $table->string('email')->nullable();
            });
        }

        if (! Schema::hasTable('penerimaan_bahan')) {
            Schema::create('penerimaan_bahan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pembelian_bahan_id')->constrained('pembelian_bahan')->restrictOnDelete();
                $table->date('tanggal_terima');
                $table->decimal('jumlah', 12, 3);
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('batch_bahan', function (Blueprint $table) {
            if (! Schema::hasColumn('batch_bahan', 'penerimaan_bahan_id')) {
                $table->foreignId('penerimaan_bahan_id')
                    ->nullable()
                    ->constrained('penerimaan_bahan')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('batch_bahan', 'jumlah_sisa')) {
                $table->decimal('jumlah_sisa', 12, 3)->nullable();
            }

            if (! Schema::hasColumn('batch_bahan', 'catatan')) {
                $table->text('catatan')->nullable();
            }
        });

        DB::table('batch_bahan')
            ->whereNull('jumlah_sisa')
            ->update(['jumlah_sisa' => DB::raw('jumlah')]);

        if (! Schema::hasTable('resep_produk')) {
            Schema::create('resep_produk', function (Blueprint $table) {
                $table->id();
                $table->foreignId('produk_id')->constrained('produk')->cascadeOnDelete();
                $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->restrictOnDelete();
                $table->decimal('jumlah_per_produk', 12, 3);
                $table->timestamps();
                $table->unique(['produk_id', 'bahan_baku_id']);
            });
        }

        if (! Schema::hasTable('produksi')) {
            Schema::create('produksi', function (Blueprint $table) {
                $table->id();
                $table->foreignId('produk_id')->constrained('produk')->restrictOnDelete();
                $table->date('tanggal_produksi');
                $table->unsignedInteger('jumlah');
                $table->text('catatan')->nullable();
                $table->timestamps();
                $table->index('tanggal_produksi');
            });
        }

        if (! Schema::hasTable('detail_produksi')) {
            Schema::create('detail_produksi', function (Blueprint $table) {
                $table->id();
                $table->foreignId('produksi_id')->constrained('produksi')->cascadeOnDelete();
                $table->foreignId('batch_bahan_id')->constrained('batch_bahan')->restrictOnDelete();
                $table->decimal('jumlah', 12, 3);
                $table->timestamps();
                $table->index('batch_bahan_id');
            });
        }

        $this->importLegacySuppliersAndMaterials($legacyData);
    }

    public function down(): void
    {
        // Keep owner data intact if a rollback is requested.
    }

    private function legacyOwnerData(): array
    {
        $data = [];
        $unsupportedCollections = [
            'pembelian',
            'penerimaan',
            'batch_bahan',
            'produk_bakery',
            'produksi',
            'pesanan',
        ];

        foreach (['pemilik_operational_data', 'data_operasional_lama'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach (DB::table($table)->get(['payload']) as $row) {
                $payload = json_decode(Crypt::decryptString($row->payload), true, 512, JSON_THROW_ON_ERROR);

                if (! is_array($payload)) {
                    throw new RuntimeException('Payload operasional Pemilik UMKM tidak berbentuk data yang valid.');
                }

                foreach ($unsupportedCollections as $collection) {
                    if (! empty($payload[$collection])) {
                        throw new RuntimeException(
                            "Data lama pada koleksi {$collection} belum dapat dipetakan otomatis; data tetap disimpan tanpa perubahan."
                        );
                    }
                }

                foreach (['suppliers', 'bahan_baku'] as $collection) {
                    if (! is_array($payload[$collection] ?? [])) {
                        throw new RuntimeException("Koleksi data lama {$collection} tidak valid.");
                    }

                    foreach ($payload[$collection] ?? [] as $item) {
                        if (! is_array($item) || ! is_string($item['nama'] ?? null) || trim($item['nama']) === '') {
                            throw new RuntimeException("Ada data lama {$collection} tanpa nama yang valid.");
                        }
                    }
                }

                $data[] = $payload;
            }
        }

        return $data;
    }

    private function importLegacySuppliersAndMaterials(array $legacyData): void
    {
        foreach ($legacyData as $payload) {
            foreach ($payload['suppliers'] ?? [] as $supplier) {
                $exists = DB::table('suppliers')
                    ->where('nama_supplier', $supplier['nama'])
                    ->exists();

                if ($exists) {
                    continue;
                }

                DB::table('suppliers')->insert([
                    'nama_supplier' => $supplier['nama'],
                    'kontak' => $supplier['kontak'] ?? null,
                    'telepon' => $supplier['telepon'] ?? null,
                    'email' => $supplier['email'] ?? null,
                    'alamat' => $supplier['alamat'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            foreach ($payload['bahan_baku'] ?? [] as $material) {
                $exists = DB::table('bahan_baku')
                    ->where('nama_bahan', $material['nama'])
                    ->exists();

                if ($exists) {
                    continue;
                }

                DB::table('bahan_baku')->insert([
                    'nama_bahan' => $material['nama'],
                    'kategori' => $material['kategori'] ?? null,
                    'satuan' => $material['satuan'] ?? 'pcs',
                    'stok' => $material['stok'] ?? 0,
                    'stok_minimum' => $material['stok_minimum'] ?? 0,
                    'catatan' => $material['catatan'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
};
