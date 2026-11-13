<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promo extends Model
{
    use HasFactory;

    public const TYPE_FIXED = 'fixed';
    public const TYPE_PERCENT = 'percent';

    /**
     * Kolom yang boleh diisi melalui mass assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'type',
        'value',
        'is_active',
    ];

    /**
     * Casting atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function acceptedReservations(): HasMany
    {
        return $this->reservations()->where('status', Reservation::STATUS_ACCEPTED);
    }

    public function completedReservations(): HasMany
    {
        return $this->reservations()->where('status', Reservation::STATUS_COMPLETED);
    }

    public function cancelledReservations(): HasMany
    {
        return $this->reservations()->where('status', Reservation::STATUS_CANCELLED);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isActive(): bool
    {
        return $this->is_active === true;
    }

    public function isFixed(): bool
    {
        return $this->type === self::TYPE_FIXED;
    }

    public function isPercent(): bool
    {
        return $this->type === self::TYPE_PERCENT;
    }

    public function calculateDiscount(float|int $subtotal): float
    {
        $subtotal = max(0, (float) $subtotal);
        $value = max(0, (float) $this->value);

        if ($this->isFixed()) {
            return min($value, $subtotal);
        }

        if ($this->isPercent()) {
            $percentage = min($value, 100);

            return min(($subtotal * $percentage) / 100, $subtotal);
        }

        return 0;
    }

    public function totalUsage(): int
    {
        return $this->reservations()->count();
    }

    public function totalDiscountGiven(): float
    {
        return (float) $this->reservations()->sum('promo_amount');
    }

    public function formattedValue(): string
    {
        if ($this->isPercent()) {
            return rtrim(rtrim(number_format((float) $this->value, 2, ',', '.'), '0'), ',') . '%';
        }

        return 'Rp ' . number_format((float) $this->value, 0, ',', '.');
    }

    public function formattedTotalDiscountGiven(): string
    {
        return 'Rp ' . number_format($this->totalDiscountGiven(), 0, ',', '.');
    }
}