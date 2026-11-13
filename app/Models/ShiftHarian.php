<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShiftHarian extends Model
{
    protected $table = 'shift_harian';

    protected $fillable = [
        'tanggal',
        'status',
        'closed_by',
        'closed_at',
        'jumlah_transaksi',
        'jumlah_menu_terjual',
        'total_pendapatan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'closed_at' => 'datetime',
        'jumlah_transaksi' => 'integer',
        'jumlah_menu_terjual' => 'integer',
        'total_pendapatan' => 'decimal:2',
    ];

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function stokHarian(): HasMany
    {
        return $this->hasMany(StokHarianBahanBaku::class, 'shift_harian_id');
    }
}
