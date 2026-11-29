<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produk extends Model
{
    protected $table = 'produk';

    protected $fillable = [
        'nama_produk',
        'deskripsi',
        'harga',
        'stok',
        'satuan',
        'gambar',
        'kategori',
        'resep',
    ];

    protected function casts(): array
    {
        return [
            'resep' => 'array',
        ];
    }

    public function resepProduk(): HasMany
    {
        return $this->hasMany(ResepProduk::class, 'produk_id');
    }

    public function produksi(): HasMany
    {
        return $this->hasMany(Produksi::class, 'produk_id');
    }
}
