<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SupplierDemoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $user = User::firstOrCreate(
            ['email' => 'supplier@bakechain.com'],
            [
                'name' => 'Supplier Tepung Makmur',
                'password' => Hash::make('supplier12345'),
                'role' => User::ROLE_SUPPLIER,
            ]
        );

        $supplierId = DB::table('suppliers')->where('user_id', $user->id)->value('id');

        if ($supplierId === null) {
            $supplierId = DB::table('suppliers')->insertGetId([
                'user_id' => $user->id,
                'nama_supplier' => 'CV Tepung Makmur',
                'kontak' => '0812-3456-7890',
                'alamat' => 'Jl. Raya Bandar Lampung No. 12, Lampung',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $bahan = [];
        foreach ([
            ['Tepung Terigu', 'kg', 40, 25],
            ['Gula Pasir', 'kg', 15, 20],
            ['Mentega', 'kg', 8, 10],
            ['Telur', 'butir', 120, 100],
            ['Ragi Instan', 'gram', 500, 300],
        ] as [$nama, $satuan, $stok, $min]) {
            $bahanId = DB::table('bahan_baku')->where('nama_bahan', $nama)->value('id');

            if ($bahanId === null) {
                $bahanId = DB::table('bahan_baku')->insertGetId([
                    'nama_bahan' => $nama,
                    'satuan' => $satuan,
                    'stok' => $stok,
                    'stok_minimum' => $min,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $bahan[$nama] = $bahanId;
        }

        $pembelian = [
            ['PB-2610-001', 'Tepung Terigu', 100, 11500, 'direncanakan', 0, null],
            ['PB-2610-002', 'Gula Pasir', 50, 14000, 'diproses', 2, null],
            ['PB-2610-003', 'Mentega', 20, 68000, 'dikirim', 5, 'JNE Trucking, resi JT123456'],
            ['PB-2610-004', 'Telur', 300, 2300, 'diterima', 12, 'Kurir toko, tiba pagi hari'],
            ['PB-2610-005', 'Ragi Instan', 2000, 90, 'dibatalkan', 8, null],
        ];

        foreach ($pembelian as [$kode, $namaBahan, $jumlah, $harga, $status, $hariLalu, $catatanKirim]) {
            $tanggal = $now->copy()->subDays($hariLalu);

            if (! DB::table('pembelian_bahan')->where('kode_pembelian', $kode)->exists()) {
                DB::table('pembelian_bahan')->insert([
                    'supplier_id' => $supplierId,
                    'bahan_baku_id' => $bahan[$namaBahan],
                    'kode_pembelian' => $kode,
                    'jumlah' => $jumlah,
                    'harga_per_unit' => $harga,
                    'tanggal_pesan' => $tanggal->toDateString(),
                    'total_estimasi' => $jumlah * $harga,
                    'tanggal_estimasi_kirim' => $tanggal->copy()->addDays(7)->toDateString(),
                    'catatan' => 'Untuk stok produksi minggu ini',
                    'status' => $status,
                    'diproses_at' => in_array($status, ['diproses', 'dikirim', 'diterima'], true) ? $tanggal->copy()->addDay() : null,
                    'dikirim_at' => in_array($status, ['dikirim', 'diterima'], true) ? $tanggal->copy()->addDays(2) : null,
                    'diterima_at' => $status === 'diterima' ? $tanggal->copy()->addDays(3) : null,
                    'catatan_pengiriman' => $catatanKirim,
                    'created_at' => $tanggal,
                    'updated_at' => $tanggal,
                ]);
            }
        }

        $batches = [
            ['PB-2610-002', 'Gula Pasir', 'GP-2610-A', 30, 'disiapkan', null, 240],
            ['PB-2610-003', 'Mentega', 'MT-2610-A', 20, 'dikirim', null, 20],
            ['PB-2610-004', 'Telur', 'TL-2610-A', 300, 'tersedia', 9, 12],
        ];

        foreach ($batches as [$kode, $namaBahan, $kodeBatch, $jumlah, $status, $hariMasuk, $hariKadaluarsa]) {
            if (! DB::table('batch_bahan')
                ->where('supplier_id', $supplierId)
                ->where('kode_batch', $kodeBatch)
                ->exists()) {
                DB::table('batch_bahan')->insert([
                    'bahan_baku_id' => $bahan[$namaBahan],
                    'supplier_id' => $supplierId,
                    'kode_batch' => $kodeBatch,
                    'pembelian_bahan_id' => DB::table('pembelian_bahan')->where('kode_pembelian', $kode)->value('id'),
                    'jumlah' => $jumlah,
                    'tanggal_masuk' => $hariMasuk === null ? $now->toDateString() : $now->copy()->subDays($hariMasuk)->toDateString(),
                    'tanggal_kadaluarsa' => $now->copy()->addDays($hariKadaluarsa)->toDateString(),
                    'status' => $status,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $this->command?->info('Data supplier demo tersedia jika belum ada.');
    }
}
