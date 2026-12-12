<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    use HasFactory;

    public const CATEGORY_FOOD = 'makanan';
    public const CATEGORY_DRINK = 'minuman';

    protected $fillable = [
        'name',
        'category',
        'slug',
        'description',
        'price',
        'image',
        'is_featured',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_featured' => 'boolean',
            'is_available' => 'boolean',
        ];
    }

    public function reservationItems(): HasMany
    {
        return $this->hasMany(ReservationItem::class);
    }

    public function reservations(): BelongsToMany
    {
        return $this->belongsToMany(
            Reservation::class,
            'reservation_items',
            'menu_id',
            'reservation_id'
        )->withPivot([
            'id',
            'menu_name',
            'unit_price',
            'unit_cost',
            'quantity',
            'subtotal',
            'cost_subtotal',
        ])->withTimestamps();
    }

    public function bahanBaku(): BelongsToMany
    {
        return $this->belongsToMany(
            BahanBaku::class,
            'menu_bahan_baku',
            'menu_id',
            'bahan_baku_id'
        )->withPivot('quantity')
            ->withTimestamps();
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function isAvailable(): bool
    {
        return $this->is_available === true;
    }

    public function isFeatured(): bool
    {
        return $this->is_featured === true;
    }

    public function formattedPrice(): string
    {
        return 'Rp ' . number_format(
            (float) $this->price,
            0,
            ',',
            '.'
        );
    }
}
