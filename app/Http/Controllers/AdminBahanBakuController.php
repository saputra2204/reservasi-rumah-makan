<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\MutasiStokBahanBaku;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admin: kelola bahan baku dan stok.
 */
class AdminBahanBakuController extends Controller
{
    public function index(): View
    {
        $this->admin();

        return view('admin.bahan-baku.daftar');
    }

    public function data(Request $request): JsonResponse
    {
        $this->admin();

        $query = BahanBaku::query();

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('unit', 'like', "%{$search}%");
            });
        }

        if ($request->status === 'active') {
            $query->where('is_active', true);
        }

        if ($request->status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($request->status === 'low_stock') {
            $query->whereColumn(
                'current_stock',
                '<=',
                'minimum_stock'
            );
        }

        $bahanBaku = $query
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(function (BahanBaku $item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'unit' => $item->unit,

                    'current_stock' => (float) $item->current_stock,
                    'minimum_stock' => (float) $item->minimum_stock,
                    'average_cost' => (float) $item->average_cost,

                    'stock_value' =>
                    (float) $item->current_stock
                        * (float) $item->average_cost,

                    'is_active' => (bool) $item->is_active,
                    'low_stock' => $item->stokMenipis(),

                    'created_at' => optional(
                        $item->created_at
                    )->format('d-m-Y H:i'),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $bahanBaku,

            'summary' => [
                'total' => BahanBaku::query()->count(),

                'active' => BahanBaku::query()
                    ->where('is_active', true)
                    ->count(),

                'low_stock' => BahanBaku::query()
                    ->where('is_active', true)
                    ->whereColumn(
                        'current_stock',
                        '<=',
                        'minimum_stock'
                    )
                    ->count(),

                'stock_value' => (float) BahanBaku::query()
                    ->selectRaw(
                        'COALESCE(
                            SUM(current_stock * average_cost),
                            0
                        ) AS total'
                    )
                    ->value('total'),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $admin = $this->admin();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                'unique:bahan_baku,name',
            ],

            'unit' => [
                'required',
                'string',
                'max:20',
            ],

            'current_stock' => [
                'required',
                'numeric',
                'min:0',
            ],

            'minimum_stock' => [
                'required',
                'numeric',
                'min:0',
            ],

            'average_cost' => [
                'required',
                'numeric',
                'min:0',
            ],
        ], [
            'name.required' => 'Nama bahan baku wajib diisi.',
            'name.unique' => 'Nama bahan baku sudah digunakan.',
            'unit.required' => 'Satuan bahan baku wajib diisi.',
            'current_stock.required' => 'Stok awal wajib diisi.',
            'current_stock.min' => 'Stok awal tidak boleh negatif.',
            'minimum_stock.required' => 'Stok minimum wajib diisi.',
            'minimum_stock.min' => 'Stok minimum tidak boleh negatif.',
            'average_cost.required' => 'Harga rata-rata wajib diisi.',
            'average_cost.min' => 'Harga rata-rata tidak boleh negatif.',
        ]);

        $bahanBaku = DB::transaction(function () use (
            $validated,
            $admin
        ) {
            $bahanBaku = BahanBaku::query()->create([
                'name' => trim($validated['name']),
                'unit' => trim($validated['unit']),
                'current_stock' => $validated['current_stock'],
                'minimum_stock' => $validated['minimum_stock'],
                'average_cost' => $validated['average_cost'],
                'is_active' => true,
            ]);

            $stokAwal = (float) $validated['current_stock'];
            $harga = (float) $validated['average_cost'];

            if ($stokAwal > 0) {
                MutasiStokBahanBaku::query()->create([
                    'bahan_baku_id' => $bahanBaku->id,
                    'reservation_id' => null,

                    'movement_type' =>
                    MutasiStokBahanBaku::PENYESUAIAN,

                    'quantity_change' => $stokAwal,
                    'stock_before' => 0,
                    'stock_after' => $stokAwal,

                    'unit_cost' => $harga,
                    'total_cost' => $stokAwal * $harga,

                    'notes' => 'Stok awal bahan baku.',
                    'created_by' => $admin->id,
                ]);
            }

            return $bahanBaku;
        });

        return response()->json([
            'success' => true,
            'message' => 'Bahan baku berhasil ditambahkan.',
            'data' => $bahanBaku,
        ], 201);
    }

    public function update(
        Request $request,
        BahanBaku $bahanBaku
    ): JsonResponse {
        $this->admin();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',

                Rule::unique(
                    'bahan_baku',
                    'name'
                )->ignore($bahanBaku->id),
            ],

            'unit' => [
                'required',
                'string',
                'max:20',
            ],

            'minimum_stock' => [
                'required',
                'numeric',
                'min:0',
            ],

            'average_cost' => [
                'required',
                'numeric',
                'min:0',
            ],
        ], [
            'name.required' => 'Nama bahan baku wajib diisi.',
            'name.unique' => 'Nama bahan baku sudah digunakan.',
            'unit.required' => 'Satuan bahan baku wajib diisi.',
            'minimum_stock.required' => 'Stok minimum wajib diisi.',
            'minimum_stock.min' => 'Stok minimum tidak boleh negatif.',
            'average_cost.required' => 'Harga rata-rata wajib diisi.',
            'average_cost.min' => 'Harga rata-rata tidak boleh negatif.',
        ]);

        $bahanBaku->update([
            'name' => trim($validated['name']),
            'unit' => trim($validated['unit']),
            'minimum_stock' => $validated['minimum_stock'],
            'average_cost' => $validated['average_cost'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bahan baku berhasil diperbarui.',
            'data' => $bahanBaku->fresh(),
        ]);
    }

    public function updateStock(
        Request $request,
        BahanBaku $bahanBaku
    ): JsonResponse {
        $admin = $this->admin();

        $validated = $request->validate([
            'movement_type' => [
                'required',

                Rule::in([
                    MutasiStokBahanBaku::PEMBELIAN,
                    MutasiStokBahanBaku::PENYESUAIAN,
                    MutasiStokBahanBaku::PENGEMBALIAN,
                ]),
            ],

            /*
             * Positif untuk menambah stok.
             * Negatif untuk mengurangi stok.
             */
            'quantity_change' => [
                'required',
                'numeric',
                'not_in:0',
            ],

            'unit_cost' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:500',
            ],
        ], [
            'movement_type.required' => 'Jenis perubahan stok wajib dipilih.',
            'movement_type.in' => 'Jenis perubahan stok tidak valid.',
            'quantity_change.required' => 'Jumlah perubahan stok wajib diisi.',
            'quantity_change.not_in' => 'Jumlah perubahan tidak boleh nol.',
            'unit_cost.min' => 'Harga satuan tidak boleh negatif.',
        ]);

        $hasil = DB::transaction(function () use (
            $validated,
            $bahanBaku,
            $admin
        ) {
            $item = BahanBaku::query()
                ->lockForUpdate()
                ->findOrFail($bahanBaku->id);

            $jenis = $validated['movement_type'];
            $perubahan = (float) $validated['quantity_change'];

            if (
                in_array($jenis, [
                    MutasiStokBahanBaku::PEMBELIAN,
                    MutasiStokBahanBaku::PENGEMBALIAN,
                ], true)
                && $perubahan < 0
            ) {
                throw ValidationException::withMessages([
                    'quantity_change' =>
                    'Pembelian atau pengembalian harus menambah stok.',
                ]);
            }

            $stokSebelum = (float) $item->current_stock;
            $stokSesudah = $stokSebelum + $perubahan;

            if ($stokSesudah < 0) {
                throw ValidationException::withMessages([
                    'quantity_change' =>
                    'Stok tidak mencukupi untuk dikurangi.',
                ]);
            }

            $hargaLama = (float) $item->average_cost;

            $hargaSatuan = array_key_exists(
                'unit_cost',
                $validated
            )
                && $validated['unit_cost'] !== null
                ? (float) $validated['unit_cost']
                : $hargaLama;

            $hargaRataRataBaru = $hargaLama;

            /*
             * Harga rata-rata tertimbang hanya dihitung
             * ketika ada pembelian stok.
             */
            if (
                $jenis === MutasiStokBahanBaku::PEMBELIAN
                && $perubahan > 0
                && $stokSesudah > 0
            ) {
                $nilaiStokLama = $stokSebelum * $hargaLama;
                $nilaiPembelian = $perubahan * $hargaSatuan;

                $hargaRataRataBaru = (
                    $nilaiStokLama + $nilaiPembelian
                ) / $stokSesudah;
            }

            $item->update([
                'current_stock' => $stokSesudah,
                'average_cost' => $hargaRataRataBaru,
            ]);

            MutasiStokBahanBaku::query()->create([
                'bahan_baku_id' => $item->id,
                'reservation_id' => null,
                'movement_type' => $jenis,

                'quantity_change' => $perubahan,
                'stock_before' => $stokSebelum,
                'stock_after' => $stokSesudah,

                'unit_cost' => $hargaSatuan,
                'total_cost' => abs($perubahan) * $hargaSatuan,

                'notes' => $validated['notes'] ?? null,
                'created_by' => $admin->id,
            ]);

            return $item->fresh();
        });

        return response()->json([
            'success' => true,
            'message' => 'Stok bahan baku berhasil diperbarui.',
            'data' => $hasil,
        ]);
    }

    public function toggleStatus(
        BahanBaku $bahanBaku
    ): JsonResponse {
        $this->admin();

        $bahanBaku->update([
            'is_active' => ! $bahanBaku->is_active,
        ]);

        return response()->json([
            'success' => true,

            'message' => $bahanBaku->is_active
                ? 'Bahan baku berhasil diaktifkan.'
                : 'Bahan baku berhasil dinonaktifkan.',

            'data' => $bahanBaku->fresh(),
        ]);
    }

    private function admin(): User
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User
                && $user->role === User::ROLE_ADMIN,
            403
        );

        return $user;
    }
}
