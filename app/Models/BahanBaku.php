<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BahanBaku extends Model
{
    protected $table = 'bahan_baku';

    protected $fillable = [
        'nama_bahan',
        'kategori',
        'satuan',
        'stok',
        'stok_minimum',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'stok' => 'decimal:3',
            'stok_minimum' => 'decimal:3',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(BatchBahan::class, 'bahan_baku_id');
    }

    public function pembelian(): HasMany
    {
        return $this->hasMany(PembelianBahan::class, 'bahan_baku_id');
    }

    public function resepProduk(): HasMany
    {
        return $this->hasMany(ResepProduk::class, 'bahan_baku_id');
    }
}
