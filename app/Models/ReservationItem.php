<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_id',
        'menu_id',
        'menu_name',
        'unit_price',
        'unit_cost',
        'quantity',
        'subtotal',
        'cost_subtotal',
        'variant_type',
        'sugar_level',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'variant_type' => 'string',
            'sugar_level' => 'string',
            'unit_cost' => 'decimal:2',
            'quantity' => 'integer',
            'subtotal' => 'decimal:2',
            'cost_subtotal' => 'decimal:2',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function calculateSubtotal(): float
    {
        return (float) $this->unit_price
            * (int) $this->quantity;
    }

    public function calculateCostSubtotal(): float
    {
        return (float) $this->unit_cost
            * (int) $this->quantity;
    }

    public function formattedUnitPrice(): string
    {
        return 'Rp ' . number_format(
            (float) $this->unit_price,
            0,
            ',',
            '.'
        );
    }

    public function formattedSubtotal(): string
    {
        return 'Rp ' . number_format(
            (float) $this->subtotal,
            0,
            ',',
            '.'
        );
    }

    public function formattedCostSubtotal(): string
    {
        return 'Rp ' . number_format(
            (float) $this->cost_subtotal,
            0,
            ',',
            '.'
        );
    }

    public function variantLabel(): string
    {
        return match ($this->variant_type) {
            'hot' => 'Hot',
            'ice' => 'Ice',
            default => '-',
        };
    }

    public function sugarLevelLabel(): string
    {
        return match ($this->sugar_level) {
            'normal' => 'Gula Normal',
            'less' => 'Kurang Gula',
            'no_sugar' => 'Tanpa Gula',
            default => '-',
        };
    }
}
