<?php

namespace App\Http\Controllers;

use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminTableController extends Controller
{
    public function index(): View
    {
        $this->admin();

        $tables = RestaurantTable::query()
            ->withCount('reservations')
            ->orderBy('table_number')
            ->get();

        return view('internal.admin-tables.index', compact('tables'));
    }

    public function create(): View
    {
        $this->admin();

        return view('internal.admin-tables.create');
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
            ->route('admin.tables.index')
            ->with('success', 'Meja berhasil ditambahkan.');
    }

    public function edit(RestaurantTable $restaurantTable): View
    {
        $this->admin();

        return view('internal.admin-tables.edit', compact('restaurantTable'));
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
            ->route('admin.tables.index')
            ->with('success', 'Meja berhasil diperbarui.');
    }
    
    private function admin(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->role === User::ROLE_ADMIN, 403);

        return $user;
    }
}