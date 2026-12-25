<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Reservation;
use App\Models\RestaurantSetting;
use App\Models\RestaurantTable;
use App\Services\PembuatReservasi;
use App\Services\PengecekKetersediaanMeja;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

/**
 * Halaman publik: beranda, menu, galeri, kontak, dan kirim pesan.
 */
class HalamanPublikController extends Controller
{
    public function index()
    {
        $favoriteMenus = Menu::query()
            ->available()
            ->featured()
            ->orderBy('name')
            ->take(3)
            ->get();

        return view('publik.beranda', compact('favoriteMenus'));
    }

    public function menu()
    {
        $menus = Menu::query()
            ->available()
            ->featured()
            ->orderBy('name')
            ->get();

        $menuListFood = RestaurantSetting::menuListImage('makanan');
        $menuListDrink = RestaurantSetting::menuListImage('minuman');

        return view(
            'publik.menu',
            compact('menus', 'menuListFood', 'menuListDrink')
        );
    }

    public function galeri()
    {
        return view('publik.galeri');
    }

    public function kontak()
    {
        return view('publik.kontak');
    }

    private function isWithinBusinessHours(): bool
    {
        $now = now('Asia/Jakarta');

        return \App\Models\RestaurantSetting::isOpenAt(
            $now->toDateString(),
            $now->format('H:i')
        );
    }
    
    /**
     * Halaman pesan dari QR meja: /pesan?meja={id meja}
     */

    public function pesan(
        Request $request,
        PengecekKetersediaanMeja $checker
    ) {
        $table = RestaurantTable::query()
            ->available()
            ->active()
            ->find((int) $request->query('meja'));

        if (! $table) {
            return view('publik.kirim-pesan', ['table' => null]);
        }

        $now = now('Asia/Jakarta');

        $isFree = $checker
            ->availableTablesForSlot(
                $now->toDateString(),
                $now->format('H:i'),
                true
            )
            ->contains('id', $table->id);

        $menus = Menu::query()
            ->available()
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->get();

        $isOpen = $this->isWithinBusinessHours();

        return view('publik.kirim-pesan', compact('table', 'isFree', 'isOpen', 'menus'));
    }

    public function pesanStore(
        Request $request,
        PembuatReservasi $creator
    ) {
        if (! $this->isWithinBusinessHours()) {
            return back()->withErrors([
                'reservation' => 'Kedai sedang tutup. Pesanan belum dapat dibuat saat ini.',
            ]);
        }
        
        $validated = $request->validate([
            'table_id' => [
                'required',
                'integer',
                Rule::exists('restaurant_tables', 'id')->where('is_active', true),
            ],
            'items' => ['required', 'array'],
            'items.*.menu_id' => ['nullable', 'integer', 'exists:menus,id'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'items.*.notes' => ['nullable', 'string', 'max:150'],
        ]);

        $items = collect($validated['items'])
            ->filter(fn($item) => is_array($item) && filled($item['menu_id'] ?? null))
            ->map(fn($item) => [
                'menu_id' => (int) $item['menu_id'],
                'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
                'notes' => filled($item['notes'] ?? null)
                    ? trim((string) $item['notes'])
                    : null,
            ])
            ->take(30)
            ->values()
            ->all();

        if (empty($items)) {
            return back()->withErrors([
                'items' => 'Pilih minimal satu menu.',
            ]);
        }

        $now = now('Asia/Jakarta');

        try {
            $reservation = $creator->create([
                'reservation_date' => $now->toDateString(),
                'reservation_time' => $now->format('H:i'),
                'table_ids' => [(int) $validated['table_id']],
                'items' => $items,
                'order_type' => Reservation::ORDER_TYPE_WALK_IN,
                'pay_later' => true,
            ]);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors([
                'reservation' => $exception->getMessage(),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'reservation' => 'Pesanan belum dapat dikirim. Silakan coba lagi atau hubungi kasir.',
            ]);
        }

        // Susun ringkasan pesanan untuk ditampilkan setelah pesanan terkirim.
        $menuList = Menu::query()
            ->whereIn('id', collect($items)->pluck('menu_id'))
            ->get()
            ->keyBy('id');

        $summaryItems = collect($items)
            ->map(function (array $item) use ($menuList): array {
                $menu = $menuList->get($item['menu_id']);
                $price = (int) ($menu?->price ?? 0);

                return [
                    'name' => $menu?->name ?? 'Menu',
                    'quantity' => $item['quantity'],
                    'notes' => $item['notes'],
                    'subtotal' => $price * $item['quantity'],
                ];
            })
            ->values();

        return redirect()
            ->route('kirim-pesan', ['meja' => $validated['table_id']])
            ->with('queue_number', $reservation->queue_number)
            ->with('order_summary', [
                'items' => $summaryItems->all(),
                'total' => $summaryItems->sum('subtotal'),
            ]);
    }
}