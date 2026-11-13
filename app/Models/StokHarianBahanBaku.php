<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokHarianBahanBaku extends Model
{
    protected $table = 'stok_harian_bahan_baku';

    protected $fillable = [
        'shift_harian_id',
        'bahan_baku_id',
        'stok_awal',
        'stok_masuk',
        'biaya_masuk',
        'stok_akhir',
        'stok_terpakai',
    ];

    protected $casts = [
        'stok_awal' => 'decimal:3',
        'stok_masuk' => 'decimal:3',
        'biaya_masuk' => 'decimal:2',
        'stok_akhir' => 'decimal:3',
        'stok_terpakai' => 'decimal:3',
    ];

    public function shiftHarian(): BelongsTo
    {
        return $this->belongsTo(ShiftHarian::class, 'shift_harian_id');
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }
}
