<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Menghitung subtotal, total, dan DP reservasi dari menu yang dipilih.
 */
class PenghitungTotalReservasi
{
    /**
     * Menghitung nominal reservasi berdasarkan menu yang dipilih pelanggan.
     *
     * Format input:
     * [
     *     ['menu_id' => 1, 'quantity' => 2, 'variant_type' => 'hot', 'sugar_level' => 'normal'],
     *     ['menu_id' => 2, 'quantity' => 1, 'variant_type' => 'ice', 'sugar_level' => 'less'],
     * ]
     *
     * @param  array<int, array{menu_id:int, quantity:int, variant_type?:?string, sugar_level?:?string}>  $selectedItems
     * @return array{
     *     items: array<int, array{
     *         menu_id:int,
     *         menu_name:string,
     *         unit_price:float,
     *         quantity:int,
     *         subtotal:float,
     *         variant_type:?string,
     *         sugar_level:?string
     *     }>,
     *     subtotal_amount:float,
     *     dp_amount:float,
     *     promo_amount:float,
     *     total_amount:float,
     *     paid_amount:float,
     *     remaining_amount:float
     * }
     */
    public function calculate(array $selectedItems, KebijakanPembayaran $paymentPolicy): array
    {
        if (empty($selectedItems)) {
            throw new InvalidArgumentException('Pelanggan wajib memilih minimal satu menu.');
        }

        $normalizedItems = $this->normalizeItems($selectedItems);

        $menuIds = $normalizedItems->pluck('menu_id')->unique()->values()->all();

        $menus = Menu::query()
            ->available()
            ->whereIn('id', $menuIds)
            ->get()
            ->keyBy('id');

        if ($menus->count() !== count($menuIds)) {
            throw new InvalidArgumentException('Terdapat menu yang tidak tersedia atau tidak valid.');
        }

        $items = [];
        $subtotalAmount = 0;

        foreach ($normalizedItems as $selectedItem) {
            /** @var Menu $menu */
            $menu = $menus->get($selectedItem['menu_id']);

            $quantity = $selectedItem['quantity'];
            $unitPrice = (float) $menu->price;
            $subtotal = $unitPrice * $quantity;

            $items[] = [
                'menu_id' => $menu->id,
                'menu_name' => $menu->name,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'subtotal' => $subtotal,
                'variant_type' => $selectedItem['variant_type'],
                'sugar_level' => $selectedItem['sugar_level'],
                'notes' => $selectedItem['notes'],
            ];

            $subtotalAmount += $subtotal;
        }

        $promoAmount = 0;
        $totalAmount = max(0, $subtotalAmount - $promoAmount);

        $dpAmount = $paymentPolicy->calculateDpAmount($totalAmount);

        return [
            'items' => $items,
            'subtotal_amount' => $subtotalAmount,
            'dp_amount' => $dpAmount,
            'promo_amount' => $promoAmount,
            'total_amount' => $totalAmount,
            'paid_amount' => 0,
            'remaining_amount' => $totalAmount,
        ];
    }

    private function normalizeItems(array $selectedItems): Collection
    {
        return collect($selectedItems)
            ->map(function (array $item): array {
                $menuId = (int) ($item['menu_id'] ?? 0);
                $quantity = (int) ($item['quantity'] ?? 0);
                $variantType = $item['variant_type'] ?? null;
                $sugarLevel = $item['sugar_level'] ?? null;
                $notes = filled($item['notes'] ?? null) ? trim((string) $item['notes']) : null;

                if ($menuId <= 0) {
                    throw new InvalidArgumentException('Menu tidak valid.');
                }

                if ($quantity <= 0) {
                    throw new InvalidArgumentException('Jumlah menu harus lebih dari 0.');
                }

                return [
                    'menu_id' => $menuId,
                    'quantity' => $quantity,
                    'variant_type' => $variantType,
                    'sugar_level' => $sugarLevel,
                    'notes' => $notes,
                ];

            })
            ->groupBy(function (array $item): string {
                return $item['menu_id']
                    . '|' . ($item['variant_type'] ?? '-')
                    . '|' . ($item['sugar_level'] ?? '-')
                    . '|' . ($item['notes'] ?? '-');
            })
            ->map(function (Collection $items): array {
                $first = $items->first();

                return [
                    'menu_id' => $first['menu_id'],
                    'quantity' => $items->sum('quantity'),
                    'variant_type' => $first['variant_type'],
                    'sugar_level' => $first['sugar_level'],
                    'notes' => $first['notes'],
                ];
            })
            ->values();
    }
}
