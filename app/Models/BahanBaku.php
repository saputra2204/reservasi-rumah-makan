<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BahanBaku extends Model
{
    use HasFactory;

    protected $table = 'bahan_baku';

    protected $fillable = [
        'name',
        'unit',
        'current_stock',
        'minimum_stock',
        'average_cost',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'current_stock' => 'decimal:3',
            'minimum_stock' => 'decimal:3',
            'average_cost' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(
            Menu::class,
            'menu_bahan_baku',
            'bahan_baku_id',
            'menu_id'
        )->withPivot('quantity')
            ->withTimestamps();
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(
            MutasiStokBahanBaku::class,
            'bahan_baku_id'
        );
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeStokMenipis(Builder $query): Builder
    {
        return $query->whereColumn(
            'current_stock',
            '<=',
            'minimum_stock'
        );
    }

    public function stokMenipis(): bool
    {
        return (float) $this->current_stock
            <= (float) $this->minimum_stock;
    }

    public function stokHarian(): HasMany
    {
        return $this->hasMany(StokHarianBahanBaku::class, 'bahan_baku_id');
    }

}