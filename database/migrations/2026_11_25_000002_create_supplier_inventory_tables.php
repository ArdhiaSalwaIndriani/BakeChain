<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
                $table->string('nama_supplier');
                $table->string('kontak')->nullable();
                $table->string('alamat', 1000)->nullable();
                $table->timestamps();
            });
        } elseif (! Schema::hasColumn('suppliers', 'user_id')) {
            Schema::table('suppliers', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            });
        }

        if (! Schema::hasTable('bahan_baku')) {
            Schema::create('bahan_baku', function (Blueprint $table) {
                $table->id();
                $table->string('nama_bahan')->unique();
                $table->string('kategori')->nullable();
                $table->string('satuan', 30);
                $table->decimal('stok', 12, 3)->default(0);
                $table->decimal('stok_minimum', 12, 3)->default(0);
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('bahan_baku', function (Blueprint $table) {
                if (! Schema::hasColumn('bahan_baku', 'kategori')) {
                    $table->string('kategori')->nullable();
                }

                if (! Schema::hasColumn('bahan_baku', 'catatan')) {
                    $table->text('catatan')->nullable();
                }

                $table->decimal('stok', 12, 3)->default(0)->change();
                $table->decimal('stok_minimum', 12, 3)->default(0)->change();
            });
        }

        if (! Schema::hasTable('pembelian_bahan')) {
            Schema::create('pembelian_bahan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
                $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->restrictOnDelete();
                $table->string('kode_pembelian')->unique();
                $table->date('tanggal_pesan');
                $table->date('tanggal_estimasi_kirim')->nullable();
                $table->decimal('jumlah', 12, 3);
                $table->decimal('harga_per_unit', 14, 2)->default(0);
                $table->decimal('total_estimasi', 16, 2)->nullable();
                $table->string('status', 30)->default('direncanakan')->index();
                $table->text('catatan')->nullable();
                $table->timestamp('diproses_at')->nullable();
                $table->timestamp('dikirim_at')->nullable();
                $table->timestamp('diterima_at')->nullable();
                $table->text('catatan_pengiriman')->nullable();
                $table->timestamps();
                $table->index(['supplier_id', 'status']);
            });
        }

        if (! Schema::hasTable('batch_bahan')) {
            Schema::create('batch_bahan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->restrictOnDelete();
                $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
                $table->foreignId('pembelian_bahan_id')->nullable()->constrained('pembelian_bahan')->nullOnDelete();
                $table->string('kode_batch', 80);
                $table->decimal('jumlah', 12, 3);
                $table->date('tanggal_masuk')->nullable();
                $table->date('tanggal_kadaluarsa')->index();
                $table->string('status', 30)->default('tersedia')->index();
                $table->timestamps();
                $table->unique(['supplier_id', 'kode_batch']);
            });
        } else {
            Schema::table('batch_bahan', function (Blueprint $table) {
                if (! Schema::hasColumn('batch_bahan', 'pembelian_bahan_id')) {
                    $table->foreignId('pembelian_bahan_id')
                        ->nullable()
                        ->constrained('pembelian_bahan')
                        ->nullOnDelete();
                }

                $table->decimal('jumlah', 12, 3)->change();
                $table->date('tanggal_masuk')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Existing application tables must never be dropped by an adoption migration.
    }
};
