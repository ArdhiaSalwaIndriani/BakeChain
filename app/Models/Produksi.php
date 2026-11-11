<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produksi extends Model
{
    protected $table = 'produksi';

    protected $fillable = [
        'produk_id',
        'tanggal_produksi',
        'jumlah',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_produksi' => 'date',
        ];
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailProduksi::class, 'produksi_id');
    }
}
