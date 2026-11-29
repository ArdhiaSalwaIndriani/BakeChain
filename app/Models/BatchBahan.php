<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BatchBahan extends Model
{
    protected $table = 'batch_bahan';

    protected $fillable = [
        'bahan_baku_id',
        'supplier_id',
        'pembelian_bahan_id',
        'penerimaan_bahan_id',
        'kode_batch',
        'jumlah',
        'jumlah_sisa',
        'tanggal_masuk',
        'tanggal_kadaluarsa',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:3',
            'jumlah_sisa' => 'decimal:3',
            'tanggal_masuk' => 'date',
            'tanggal_kadaluarsa' => 'date',
        ];
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(PembelianBahan::class, 'pembelian_bahan_id');
    }

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(PenerimaanBahan::class, 'penerimaan_bahan_id');
    }

    public function detailProduksi(): HasMany
    {
        return $this->hasMany(DetailProduksi::class, 'batch_bahan_id');
    }

    public function scopeFefo(Builder $query): Builder
    {
        return $query->orderBy('tanggal_kadaluarsa')->orderBy('tanggal_masuk');
    }
}
