<?php

namespace App\Http\Controllers;

use App\Http\Requests\PerbaruiKebijakanPembayaranRequest;
use App\Models\RestaurantSetting;
use App\Models\User;
use App\Services\KebijakanPembayaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Admin: pengaturan restoran (kebijakan pembayaran) dan gambar daftar menu.
 */
class AdminPengaturanController extends Controller
{
    public function edit(): View
    {
        $this->admin();

        $setting = $this->setting();

        return view('admin.pengaturan.ubah', compact('setting'));
    }

    public function update(PerbaruiKebijakanPembayaranRequest $request): RedirectResponse
    {
        $this->admin();

        $policy = $request->paymentPolicy();

        $this->setting()->update([
            'dp_percentage' => $policy->dpPercentage,
            'minimum_dp_amount' => $policy->minimumDpAmount,
            'payment_timeout_minutes' => $policy->paymentTimeoutMinutes,
            'cancellation_cutoff_hours' => $policy->cancellationCutoffHours,
        ]);

        return redirect()
            ->route('admin.pengaturan.edit')
            ->with('success', 'Kebijakan pembayaran berhasil diperbarui. Perubahan hanya berlaku untuk reservasi baru.');
    }

    public function editJamOperasional(): View
    {
        $this->admin();

        $setting = $this->setting();

        return view('admin.pengaturan.jam-operasional', compact('setting'));
    }

    public function updateJamOperasional(Request $request): RedirectResponse
    {
        $this->admin();

        $hours = $request->validate([
            'opening_time' => ['required', 'date_format:H:i'],
            'closing_time' => ['required', 'date_format:H:i', 'after:opening_time'],
            'closed_date' => ['nullable', 'date'],
            'closed_until_date' => ['nullable', 'date', 'required_with:closed_date', 'after_or_equal:closed_date'],
            'weekly_closed_day' => ['nullable', 'integer', 'between:0,6'],
        ], [
            'opening_time.required' => 'Jam buka wajib diisi.',
            'opening_time.date_format' => 'Format jam buka tidak valid.',
            'closing_time.required' => 'Jam tutup wajib diisi.',
            'closing_time.date_format' => 'Format jam tutup tidak valid.',
            'closing_time.after' => 'Jam tutup harus setelah jam buka.',
            'closed_date.date' => 'Tanggal mulai tutup tidak valid.',
            'closed_until_date.date' => 'Tanggal akhir tutup tidak valid.',
            'closed_until_date.required_with' => 'Tanggal akhir tutup wajib diisi jika tanggal mulai diisi.',
            'closed_until_date.after_or_equal' => 'Tanggal akhir tutup tidak boleh sebelum tanggal mulai.',
            'weekly_closed_day.between' => 'Hari libur mingguan tidak valid.',
        ]);

        $this->setting()->update([
            'opening_time' => $hours['opening_time'],
            'closing_time' => $hours['closing_time'],
            'closed_date' => $hours['closed_date'] ?? null,
            'closed_until_date' => ! empty($hours['closed_date'])
                ? ($hours['closed_until_date'] ?? $hours['closed_date'])
                : null,
            'weekly_closed_day' => isset($hours['weekly_closed_day'])
                ? (int) $hours['weekly_closed_day']
                : null,
        ]);

        return redirect()
            ->route('admin.jam-operasional.edit')
            ->with('success', 'Jam operasional berhasil diperbarui.');
    }

    /**
     * Unggah gambar daftar menu (makanan / minuman).
     * Nama file tetap, sehingga gambar baru menimpa gambar lama.
     */
    public function updateMenuList(Request $request): RedirectResponse
    {
        $this->admin();

        $request->validate([
            'makanan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'minuman' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'makanan.image' => 'Daftar menu makanan harus berupa gambar.',
            'makanan.mimes' => 'Format gambar makanan harus JPG, PNG, atau WEBP.',
            'makanan.max' => 'Ukuran gambar makanan maksimal 5 MB.',
            'minuman.image' => 'Daftar menu minuman harus berupa gambar.',
            'minuman.mimes' => 'Format gambar minuman harus JPG, PNG, atau WEBP.',
            'minuman.max' => 'Ukuran gambar minuman maksimal 5 MB.',
        ]);

        if (! $request->hasFile('makanan') && ! $request->hasFile('minuman')) {
            return back()->withErrors([
                'makanan' => 'Pilih minimal satu gambar untuk diunggah.',
            ]);
        }

        $directory = public_path('assets/images/daftar-menu');

        File::ensureDirectoryExists($directory);

        foreach (['makanan', 'minuman'] as $kind) {
            if (! $request->hasFile($kind)) {
                continue;
            }

            // Hapus gambar lama (ekstensi apa pun) lalu simpan yang baru.
            foreach (glob($directory . '/' . $kind . '.*') ?: [] as $old) {
                File::delete($old);
            }

            $file = $request->file($kind);

            $file->move(
                $directory,
                $kind . '.' . strtolower($file->getClientOriginalExtension())
            );
        }

        return redirect()
            ->route('admin.menu.index')
            ->with('success', 'Gambar daftar menu berhasil diperbarui.');
    }

    private function setting(): RestaurantSetting
    {
        return RestaurantSetting::main()
            ?? RestaurantSetting::query()->create([
                'restaurant_name' => 'MYCI',
                'dp_percentage' => KebijakanPembayaran::DEFAULT_DP_PERCENTAGE,
                'minimum_dp_amount' => KebijakanPembayaran::DEFAULT_MINIMUM_DP_AMOUNT,
                'payment_timeout_minutes' => KebijakanPembayaran::DEFAULT_PAYMENT_TIMEOUT_MINUTES,
                'cancellation_cutoff_hours' => KebijakanPembayaran::DEFAULT_CANCELLATION_CUTOFF_HOURS,
            ]);
    }

    private function admin(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->isAdmin(), 403);

        return $user;
    }
}
