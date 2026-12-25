<?php

namespace App\Http\Controllers;

use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin: kelola data meja.
 */
class AdminMejaController extends Controller
{
    public function index(): View
    {
        $this->admin();

        $tables = RestaurantTable::query()
            ->withCount('reservations')
            ->orderBy('table_number')
            ->get();

        return view('admin.meja.daftar', compact('tables'));
    }

    public function create(): View
    {
        $this->admin();

        return view('admin.meja.tambah');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->admin();

        $validated = $request->validate([
            'table_number' => ['required', 'integer', 'min:1', 'unique:restaurant_tables,table_number'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100']
        ], [
            'table_number.required' => 'Nomor meja wajib diisi.',
            'table_number.integer' => 'Nomor meja harus berupa angka.',
            'table_number.min' => 'Nomor meja minimal 1.',
            'table_number.unique' => 'Nomor meja sudah digunakan.',
            'capacity.required' => 'Kapasitas meja wajib diisi.',
            'capacity.integer' => 'Kapasitas meja harus berupa angka.',
            'capacity.min' => 'Kapasitas meja minimal 1 orang.',
            'capacity.max' => 'Kapasitas meja maksimal 30 orang.',
        ]);

        RestaurantTable::query()->create($validated);

        return redirect()
            ->route('admin.meja.index')
            ->with('success', 'Meja berhasil ditambahkan.');
    }

    public function edit(RestaurantTable $restaurantTable): View
    {
        $this->admin();

        return view('admin.meja.ubah', compact('restaurantTable'));
    }

    public function update(Request $request, RestaurantTable $restaurantTable): RedirectResponse
    {
        $this->admin();

        $validated = $request->validate([
            'table_number' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('restaurant_tables', 'table_number')->ignore($restaurantTable->id),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:100']
        ], [
            'table_number.required' => 'Nomor meja wajib diisi.',
            'table_number.integer' => 'Nomor meja harus berupa angka.',
            'table_number.min' => 'Nomor meja minimal 1.',
            'table_number.unique' => 'Nomor meja sudah digunakan.',
            'capacity.required' => 'Kapasitas meja wajib diisi.',
            'capacity.integer' => 'Kapasitas meja harus berupa angka.',
            'capacity.min' => 'Kapasitas meja minimal 1 orang.',
            'capacity.max' => 'Kapasitas meja maksimal 30 orang.',
        ]);

        $restaurantTable->update($validated);

        return redirect()
            ->route('admin.meja.index')
            ->with('success', 'Meja berhasil diperbarui.');
    }

    public function toggleActive(RestaurantTable $restaurantTable): RedirectResponse
    {
        $this->admin();

        $restaurantTable->update([
            'is_active' => ! $restaurantTable->isActive(),
        ]);

        return redirect()
            ->route('admin.meja.index')
            ->with('success', $restaurantTable->is_active
                ? 'Meja berhasil diaktifkan.'
                : 'Meja berhasil dinonaktifkan.');
    }
    
    private function admin(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->role === User::ROLE_ADMIN, 403);

        return $user;
    }
}