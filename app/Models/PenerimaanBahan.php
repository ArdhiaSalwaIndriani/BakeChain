<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenerimaanBahan extends Model
{
    protected $table = 'penerimaan_bahan';

    protected $fillable = [
        'pembelian_bahan_id',
        'tanggal_terima',
        'jumlah',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terima' => 'date',
            'jumlah' => 'decimal:3',
        ];
    }

    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(PembelianBahan::class, 'pembelian_bahan_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(BatchBahan::class, 'penerimaan_bahan_id');
    }
}
