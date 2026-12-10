<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produk extends Model
{
    protected $table = 'produk';

    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'nama_produk',
        'deskripsi',
        'harga',
        'stok',
        'satuan',
        'gambar',
        'kategori',
        'resep',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'resep' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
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
