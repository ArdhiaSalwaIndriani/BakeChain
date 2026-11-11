<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailProduksi extends Model
{
    protected $table = 'detail_produksi';

    protected $fillable = [
        'produksi_id',
        'batch_bahan_id',
        'jumlah',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:3',
        ];
    }

    public function produksi(): BelongsTo
    {
        return $this->belongsTo(Produksi::class, 'produksi_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(BatchBahan::class, 'batch_bahan_id');
    }
}
