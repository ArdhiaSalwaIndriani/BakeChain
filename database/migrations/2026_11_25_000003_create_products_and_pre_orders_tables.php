<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('produk')) {
            Schema::create('produk', function (Blueprint $table) {
                $table->id();
                $table->string('nama_produk');
                $table->string('kategori')->nullable();
                $table->text('deskripsi')->nullable();
                $table->decimal('harga', 15, 2);
                $table->unsignedInteger('stok')->default(0);
                $table->string('satuan', 50)->default('pcs');
                $table->string('gambar')->nullable();
                $table->json('resep')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('produk', function (Blueprint $table) {
                if (! Schema::hasColumn('produk', 'kategori')) {
                    $table->string('kategori')->nullable();
                }

                if (! Schema::hasColumn('produk', 'deskripsi')) {
                    $table->text('deskripsi')->nullable();
                }

                if (! Schema::hasColumn('produk', 'stok')) {
                    $table->unsignedInteger('stok')->default(0);
                }

                if (! Schema::hasColumn('produk', 'gambar')) {
                    $table->string('gambar')->nullable();
                }

                if (! Schema::hasColumn('produk', 'resep')) {
                    $table->json('resep')->nullable();
                }
            });
        }

        if (! Schema::hasTable('pre_orders')) {
            Schema::create('pre_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('kode_po')->unique();
                $table->string('nama_pelanggan');
                $table->date('tanggal_pesan');
                $table->date('tanggal_pengambilan');
                $table->decimal('total_harga', 16, 2);
                $table->string('status', 30)->default('menunggu')->index();
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        } elseif (! Schema::hasColumn('pre_orders', 'catatan')) {
            Schema::table('pre_orders', function (Blueprint $table) {
                $table->text('catatan')->nullable();
            });
        }

        if (! Schema::hasTable('detail_pre_orders')) {
            Schema::create('detail_pre_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pre_order_id')->constrained('pre_orders')->cascadeOnDelete();
                $table->foreignId('produk_id')->nullable()->constrained('produk')->nullOnDelete();
                $table->string('nama_produk');
                $table->unsignedInteger('jumlah');
                $table->decimal('harga', 14, 2);
                $table->decimal('subtotal', 16, 2);
                $table->timestamps();
            });
        } elseif (! Schema::hasColumn('detail_pre_orders', 'nama_produk')) {
            Schema::table('detail_pre_orders', function (Blueprint $table) {
                $table->string('nama_produk')->nullable();
            });
        }

        if (Schema::hasColumn('detail_pre_orders', 'nama_produk')) {
            DB::table('detail_pre_orders')
                ->whereNull('nama_produk')
                ->orderBy('id')
                ->chunkById(500, function ($details): void {
                    $productNames = DB::table('produk')
                        ->whereIn('id', $details->pluck('produk_id')->filter())
                        ->pluck('nama_produk', 'id');

                    foreach ($details as $detail) {
                        if ($productNames->has($detail->produk_id)) {
                            DB::table('detail_pre_orders')
                                ->where('id', $detail->id)
                                ->update(['nama_produk' => $productNames->get($detail->produk_id)]);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        // Existing application tables must never be dropped by an adoption migration.
    }
};
