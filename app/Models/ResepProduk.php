<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResepProduk extends Model
{
    protected $table = 'resep_produk';

    protected $fillable = [
        'produk_id',
        'bahan_baku_id',
        'jumlah_per_produk',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_per_produk' => 'decimal:3',
        ];
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }
}
