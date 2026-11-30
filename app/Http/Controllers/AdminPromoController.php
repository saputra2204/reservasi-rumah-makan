<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin: kelola promo.
 */
class AdminPromoController extends Controller
{
    public function index(): View
    {
        $this->admin();

        $promos = Promo::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('admin.promo.daftar', compact('promos'));
    }

    public function create(): View
    {
        $this->admin();

        return view('admin.promo.tambah');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->admin();

        $validated = $this->validatePromo($request);

        Promo::query()->create($validated);

        return redirect()
            ->route('admin.promo.index')
            ->with('success', 'Promo berhasil ditambahkan.');
    }

    public function edit(Promo $promo): View
    {
        $this->admin();

        return view('admin.promo.ubah', compact('promo'));
    }

    public function update(Request $request, Promo $promo): RedirectResponse
    {
        $this->admin();

        $validated = $this->validatePromo($request);

        $promo->update($validated);

        return redirect()
            ->route('admin.promo.index')
            ->with('success', 'Promo berhasil diperbarui.');
    }

    public function toggleActive(Promo $promo): RedirectResponse
    {
        $this->admin();

        $promo->update([
            'is_active' => ! $promo->isActive(),
        ]);

        return redirect()
            ->route('admin.promo.index')
            ->with('success', 'Status promo berhasil diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePromo(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::in([
                Promo::TYPE_FIXED,
                Promo::TYPE_PERCENT,
            ])],
            'value' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama promo wajib diisi.',
            'type.required' => 'Tipe promo wajib dipilih.',
            'type.in' => 'Tipe promo tidak valid.',
            'value.required' => 'Nilai promo wajib diisi.',
            'value.numeric' => 'Nilai promo harus berupa angka.',
            'value.min' => 'Nilai promo tidak boleh kurang dari 0.',
            'is_active.required' => 'Status promo wajib dipilih.',
        ]);

        if ($validated['type'] === Promo::TYPE_PERCENT && (float) $validated['value'] > 100) {
            return back()
                ->withInput()
                ->withErrors([
                    'value' => 'Promo persen tidak boleh lebih dari 100%.',
                ])
                ->throwResponse();
        }

        return $validated;
    }

    private function admin(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->role === User::ROLE_ADMIN, 403);

        return $user;
    }
}
