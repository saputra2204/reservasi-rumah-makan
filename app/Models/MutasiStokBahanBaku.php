<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiStokBahanBaku extends Model
{
    use HasFactory;

    protected $table = 'mutasi_stok_bahan_baku';

    public const PEMBELIAN = 'purchase';
    public const PEMAKAIAN = 'usage';
    public const PENYESUAIAN = 'adjustment';
    public const PENGEMBALIAN = 'return';

    protected $fillable = [
        'bahan_baku_id',
        'reservation_id',
        'movement_type',
        'quantity_change',
        'stock_before',
        'stock_after',
        'unit_cost',
        'total_cost',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity_change' => 'decimal:3',
            'stock_before' => 'decimal:3',
            'stock_after' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
        ];
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(
            BahanBaku::class,
            'bahan_baku_id'
        );
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }
}
