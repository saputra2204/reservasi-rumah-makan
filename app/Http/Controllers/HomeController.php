<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Reservation;
use App\Models\RestaurantSetting;
use App\Models\RestaurantTable;
use App\Services\ReservationCreator;
use App\Services\ReservationTableAvailabilityChecker;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

class HomeController extends Controller
{
    public function index()
    {
        $favoriteMenus = Menu::query()
            ->available()
            ->featured()
            ->orderBy('name')
            ->take(3)
            ->get();

        return view('public.home', compact('favoriteMenus'));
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
            'public.menu',
            compact('menus', 'menuListFood', 'menuListDrink')
        );
    }

    public function galeri()
    {
        return view('public.galeri');
    }

    public function reservasi(Request $request, ReservationTableAvailabilityChecker $tableAvailabilityChecker)
    {
        $setting = RestaurantSetting::main();

        $selectedDate = $request->query('reservation_date');
        $selectedTime = $request->query('reservation_time');
        $isSlotSelected = filled($selectedDate) && filled($selectedTime);
        $isWithinBusinessHours = ! $isSlotSelected || ($selectedTime >= '10:00' && $selectedTime <= '22:00');

        $tables = ($isSlotSelected && $isWithinBusinessHours)
            ? $tableAvailabilityChecker->availableTablesForSlot($selectedDate, $selectedTime)
            : collect();

        $favoriteMenus = Menu::query()
            ->available()
            ->featured()
            ->orderBy('name')
            ->get();

        $otherMenus = Menu::query()
            ->available()
            ->where('is_featured', false)
            ->orderBy('name')
            ->get();

        $reservationDurationMinutes = ReservationTableAvailabilityChecker::RESERVATION_DURATION_MINUTES;

        return view('public.reservasi', compact(
            'setting',
            'tables',
            'favoriteMenus',
            'otherMenus',
            'selectedDate',
            'selectedTime',
            'isWithinBusinessHours',
            'isSlotSelected',
            'reservationDurationMinutes'
        ));
    }

    public function kontak()
    {
        return view('public.kontak');
    }

    /**
     * Halaman pesan dari QR meja: /pesan?meja={id meja}
     */
    public function pesan(
        Request $request,
        ReservationTableAvailabilityChecker $checker
    ) {
        $table = RestaurantTable::query()
            ->available()
            ->find((int) $request->query('meja'));

        if (! $table) {
            return view('public.pesan', ['table' => null]);
        }

        $now = now('Asia/Jakarta');

        $isFree = $checker
            ->availableTablesForSlot(
                $now->toDateString(),
                $now->format('H:i')
            )
            ->contains('id', $table->id);

        $menus = Menu::query()
            ->available()
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->get();

        return view('public.pesan', compact('table', 'isFree', 'menus'));
    }

    public function pesanStore(
        Request $request,
        ReservationCreator $creator
    ) {
        $validated = $request->validate([
            'table_id' => ['required', 'integer', 'exists:restaurant_tables,id'],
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
        } catch (Throwable) {
            return back()->withErrors([
                'reservation' => 'Pesanan belum dapat dikirim. Silakan coba lagi atau hubungi kasir.',
            ]);
        }

        return redirect()
            ->route('pesan', ['meja' => $validated['table_id']])
            ->with('queue_number', $reservation->queue_number);
    }
}