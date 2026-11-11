<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PembelianBahan extends Model
{
    public const STATUS_DIRENCANAKAN = 'direncanakan';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_DIKIRIM = 'dikirim';
    public const STATUS_DITERIMA = 'diterima';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $table = 'pembelian_bahan';

    protected $fillable = [
        'supplier_id',
        'bahan_baku_id',
        'kode_pembelian',
        'tanggal_pesan',
        'tanggal_estimasi_kirim',
        'jumlah',
        'harga_per_unit',
        'total_estimasi',
        'status',
        'catatan',
        'diproses_at',
        'dikirim_at',
        'diterima_at',
        'catatan_pengiriman',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pesan' => 'date',
            'tanggal_estimasi_kirim' => 'date',
            'diproses_at' => 'datetime',
            'dikirim_at' => 'datetime',
            'diterima_at' => 'datetime',
            'jumlah' => 'decimal:3',
            'harga_per_unit' => 'decimal:2',
            'total_estimasi' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(BatchBahan::class, 'pembelian_bahan_id');
    }

    public function penerimaan(): HasMany
    {
        return $this->hasMany(PenerimaanBahan::class, 'pembelian_bahan_id');
    }

    public function scopeMilikSupplier(Builder $query, int $supplierId): Builder
    {
        return $query->where('supplier_id', $supplierId);
    }

    public function scopeMenunggu(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DIRENCANAKAN);
    }
}
