<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminCashierController extends Controller
{
    public function index(): View
    {
        $this->admin();

        $cashiers = User::query()
            ->where('role', User::ROLE_KASIR)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('internal.admin-cashiers.index', compact('cashiers'));
    }

    public function create(): View
    {
        $this->admin();

        return view('internal.admin-cashiers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->admin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama kasir wajib diisi.',
            'email.required' => 'Email kasir wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'is_active.required' => 'Status akun wajib dipilih.',
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => User::ROLE_KASIR,
            'is_active' => $validated['is_active'],
        ]);

        return redirect()
            ->route('admin.cashiers.index')
            ->with('success', 'Akun kasir berhasil ditambahkan.');
    }

    public function edit(User $cashier): View
    {
        $this->admin();
        $this->ensureCashier($cashier);

        return view('internal.admin-cashiers.edit', compact('cashier'));
    }

    public function update(Request $request, User $cashier): RedirectResponse
    {
        $this->admin();
        $this->ensureCashier($cashier);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($cashier->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama kasir wajib diisi.',
            'email.required' => 'Email kasir wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'is_active.required' => 'Status akun wajib dipilih.',
        ]);

        $cashier->fill([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'is_active' => $validated['is_active'],
        ]);

        if (! empty($validated['password'])) {
            $cashier->password = $validated['password'];
        }

        $cashier->save();

        return redirect()
            ->route('admin.cashiers.index')
            ->with('success', 'Akun kasir berhasil diperbarui.');
    }

    public function toggleActive(User $cashier): RedirectResponse
    {
        $this->admin();
        $this->ensureCashier($cashier);

        $cashier->update([
            'is_active' => ! $cashier->isActive(),
        ]);

        return redirect()
            ->route('admin.cashiers.index')
            ->with('success', 'Status akun kasir berhasil diperbarui.');
    }

    private function admin(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->role === User::ROLE_ADMIN, 403);

        return $user;
    }

    private function ensureCashier(User $user): void
    {
        abort_unless($user->role === User::ROLE_KASIR, 404);
    }
}
