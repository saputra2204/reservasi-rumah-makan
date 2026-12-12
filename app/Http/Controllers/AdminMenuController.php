<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin: kelola menu dan unggah gambar daftar menu.
 */
class AdminMenuController extends Controller
{
    public function index(): View
    {
        $this->admin();

        $menus = Menu::query()
            ->orderByDesc('is_featured')
            ->orderByDesc('is_available')
            ->orderBy('name')
            ->get();

        return view('admin.menu.daftar', compact('menus'));
    }

    public function create(): View
    {
        $this->admin();

        return view('admin.menu.tambah');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->admin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in([Menu::CATEGORY_FOOD, Menu::CATEGORY_DRINK])],
            'slug' => ['nullable', 'string', 'max:120', 'unique:menus,slug'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_featured' => ['required', 'boolean'],
            'is_available' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama menu wajib diisi.',
            'slug.unique' => 'Slug menu sudah digunakan.',
            'price.required' => 'Harga menu wajib diisi.',
            'price.numeric' => 'Harga menu harus berupa angka.',
            'price.min' => 'Harga menu tidak boleh kurang dari 0.',
            'image.image' => 'File yang diupload harus berupa gambar.',
            'image.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        $validated['slug'] = $validated['slug']
            ? Str::slug($validated['slug'])
            : Str::slug($validated['name']);

        if (Menu::query()->where('slug', $validated['slug'])->exists()) {
            return back()
                ->withInput()
                ->withErrors([
                    'slug' => 'Slug menu sudah digunakan.',
                ]);
        }

        if ($request->hasFile('image')) {
            $validated['image'] = $this->storeMenuImage($request->file('image'));
        } else {
            unset($validated['image']);
        }

        Menu::query()->create($validated);

        return redirect()
            ->route('admin.menu.index')
            ->with('success', 'Menu berhasil ditambahkan.');
    }

    public function edit(Menu $menu): View
    {
        $this->admin();

        return view('admin.menu.ubah', compact('menu'));
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $this->admin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in([Menu::CATEGORY_FOOD, Menu::CATEGORY_DRINK])],
            'slug' => [
                'nullable',
                'string',
                'max:120',
                Rule::unique('menus', 'slug')->ignore($menu->id),
            ],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_featured' => ['required', 'boolean'],
            'is_available' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama menu wajib diisi.',
            'slug.unique' => 'Slug menu sudah digunakan.',
            'price.required' => 'Harga menu wajib diisi.',
            'price.numeric' => 'Harga menu harus berupa angka.',
            'price.min' => 'Harga menu tidak boleh kurang dari 0.',
        ]);

        $validated['slug'] = $validated['slug']
            ? Str::slug($validated['slug'])
            : Str::slug($validated['name']);

        $slugExists = Menu::query()
            ->where('slug', $validated['slug'])
            ->where('id', '!=', $menu->id)
            ->exists();

        if ($slugExists) {
            return back()
                ->withInput()
                ->withErrors([
                    'slug' => 'Slug menu sudah digunakan.',
                ]);
        }

        if ($request->hasFile('image')) {
            $validated['image'] = $this->storeMenuImage($request->file('image'));
        } else {
            unset($validated['image']);
        }

        $menu->update($validated);

        return redirect()
            ->route('admin.menu.index')
            ->with('success', 'Menu berhasil diperbarui.');
    }

    public function toggleAvailability(Menu $menu): RedirectResponse
    {
        $this->admin();

        $menu->update([
            'is_available' => ! $menu->isAvailable(),
        ]);

        return redirect()
            ->route('admin.menu.index')
            ->with('success', 'Status ketersediaan menu berhasil diperbarui.');
    }

    private function storeMenuImage(\Illuminate\Http\UploadedFile $file): string
    {
        $filename = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();

        $file->move(public_path('assets/images/menu'), $filename);

        return 'assets/images/menu/' . $filename;
    }

    private function admin(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->role === User::ROLE_ADMIN, 403);

        return $user;
    }
}
