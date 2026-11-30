<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\MutasiStokBahanBaku;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\ShiftHarian;
use App\Models\StokHarianBahanBaku;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kasir: tutup shift harian dan stok harian.
 */
class KasirShiftController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User && $user->isKasir(),
            403
        );

        $tanggal = $request->input(
            'tanggal',
            now('Asia/Jakarta')->toDateString()
        );

        $shift = ShiftHarian::with('stokHarian.bahanBaku')
            ->whereDate('tanggal', $tanggal)
            ->first();

        $bahanBaku = BahanBaku::query()
            ->orderBy('name')
            ->get();

        return view('kasir.tutup-shift.daftar', compact(
            'tanggal',
            'shift',
            'bahanBaku'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User && $user->isKasir(),
            403
        );

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'stok' => ['required', 'array', 'min:1'],
            'stok.*.bahan_baku_id' => [
                'required',
                'integer',
                'distinct',
                'exists:bahan_baku,id',
            ],
            'stok.*.stok_akhir' => [
                'required',
                'numeric',
                'min:0',
            ],
        ]);

        $tanggal = $data['tanggal'];
        $hariIni = now('Asia/Jakarta')->toDateString();

        if ($tanggal !== $hariIni) {
            throw ValidationException::withMessages([
                'tanggal' => 'Tutup shift hanya dapat dilakukan untuk tanggal hari ini.',
            ]);
        }

        return DB::transaction(function () use ($data, $tanggal) {

            $shift = ShiftHarian::query()
                ->whereDate('tanggal', $tanggal)
                ->lockForUpdate()
                ->first();

            if ($shift && $shift->status === 'closed') {
                throw ValidationException::withMessages([
                    'shift' => 'Shift tanggal ini sudah ditutup.',
                ]);
            }

            if (! $shift) {
                $shift = ShiftHarian::create([
                    'tanggal' => $tanggal,
                    'status' => 'open',
                ]);
            }

            /*
             * Shift terakhir yang sudah ditutup.
             * Stok akhirnya menjadi stok awal hari ini.
             */
            $shiftSebelumnya = ShiftHarian::with('stokHarian')
                ->where('status', 'closed')
                ->whereDate('tanggal', '<', $tanggal)
                ->orderByDesc('tanggal')
                ->first();

            foreach ($data['stok'] as $item) {

                $bahan = BahanBaku::query()
                    ->lockForUpdate()
                    ->findOrFail($item['bahan_baku_id']);

                $stokAkhir = round(
                    (float) $item['stok_akhir'],
                    3
                );

                /*
                 * STOK AWAL
                 *
                 * Jika ada snapshot sebelumnya:
                 * stok akhir sebelumnya menjadi stok awal hari ini.
                 *
                 * Jika belum pernah tutup shift:
                 * gunakan stock_before mutasi pertama hari ini.
                 */
                $stokSebelumnya = $shiftSebelumnya
                    ? $shiftSebelumnya->stokHarian
                    ->firstWhere('bahan_baku_id', $bahan->id)
                    : null;

                if ($stokSebelumnya) {
                    $stokAwal = (float) $stokSebelumnya->stok_akhir;
                } else {
                    $mutasiPertama = MutasiStokBahanBaku::query()
                        ->where('bahan_baku_id', $bahan->id)
                        ->whereDate('created_at', $tanggal)
                        ->orderBy('created_at')
                        ->orderBy('id')
                        ->first();

                    $stokAwal = $mutasiPertama
                        ? (float) $mutasiPertama->stock_before
                        : (float) $bahan->current_stock;
                }

                /*
                 * Semua stok masuk pada hari ini.
                 */
                $stokMasuk = (float) MutasiStokBahanBaku::query()
                    ->where('bahan_baku_id', $bahan->id)
                    ->whereDate('created_at', $tanggal)
                    ->where('quantity_change', '>', 0)
                    ->sum('quantity_change');

                /*
                 * Biaya pembelian bahan pada hari ini.
                 */
                $biayaMasuk = (float) MutasiStokBahanBaku::query()
                    ->where('bahan_baku_id', $bahan->id)
                    ->whereDate('created_at', $tanggal)
                    ->where(
                        'movement_type',
                        MutasiStokBahanBaku::PEMBELIAN
                    )
                    ->where('quantity_change', '>', 0)
                    ->sum('total_cost');

                $stokTersedia = round(
                    $stokAwal + $stokMasuk,
                    3
                );

                /*
                 * Stok fisik akhir tidak boleh lebih besar
                 * daripada stok yang tersedia.
                 */
                if ($stokAkhir > $stokTersedia) {
                    throw ValidationException::withMessages([
                        'stok' => "Stok akhir {$bahan->name} "
                            . "({$stokAkhir} {$bahan->unit}) "
                            . "melebihi stok tersedia "
                            . "({$stokTersedia} {$bahan->unit}). "
                            . 'Catat penambahan stok terlebih dahulu.',
                    ]);
                }

                /*
                 * Pemakaian aktual berdasarkan stok opname.
                 */
                $stokTerpakai = round(
                    $stokTersedia - $stokAkhir,
                    3
                );

                StokHarianBahanBaku::updateOrCreate(
                    [
                        'shift_harian_id' => $shift->id,
                        'bahan_baku_id' => $bahan->id,
                    ],
                    [
                        'stok_awal' => $stokAwal,
                        'stok_masuk' => $stokMasuk,
                        'biaya_masuk' => $biayaMasuk,
                        'stok_akhir' => $stokAkhir,
                        'stok_terpakai' => $stokTerpakai,
                    ]
                );

                /*
                 * Sesuaikan current_stock dengan stok fisik.
                 */
                $stokSistem = (float) $bahan->current_stock;

                $selisih = round(
                    $stokAkhir - $stokSistem,
                    3
                );

                if ($selisih != 0.0) {
                    MutasiStokBahanBaku::create([
                        'bahan_baku_id' => $bahan->id,
                        'reservation_id' => null,
                        'movement_type' => MutasiStokBahanBaku::PENYESUAIAN,
                        'quantity_change' => $selisih,
                        'stock_before' => $stokSistem,
                        'stock_after' => $stokAkhir,
                        'unit_cost' => $bahan->average_cost,
                        'total_cost' => 0,
                        'notes' => 'Penyesuaian stok saat tutup shift',
                        'created_by' => Auth::id(),
                    ]);
                }

                $bahan->update([
                    'current_stock' => $stokAkhir,
                ]);
            }

            /*
             * TRANSAKSI HARIAN
             *
             * Hanya transaksi Completed yang jadwalnya
             * (reservation_date) jatuh pada tanggal tersebut.
             * Acuan ini sama dengan Laporan Admin.
             */
            $transaksi = Reservation::query()
                ->where(
                    'status',
                    Reservation::STATUS_COMPLETED
                )
                ->whereDate('reservation_date', $tanggal);

            $jumlahTransaksi = (clone $transaksi)->count();

            $totalPendapatan = (float) (clone $transaksi)
                ->sum('total_amount');

            $reservationIds = (clone $transaksi)
                ->pluck('id');

            $jumlahMenuTerjual = $reservationIds->isEmpty()
                ? 0
                : (int) ReservationItem::query()
                    ->whereIn(
                        'reservation_id',
                        $reservationIds
                    )
                    ->sum('quantity');

            /*
             * Simpan snapshot hasil tutup shift.
             */
            $shift->update([
                'status' => 'closed',
                'closed_by' => Auth::id(),
                'closed_at' => now('Asia/Jakarta'),
                'jumlah_transaksi' => $jumlahTransaksi,
                'jumlah_menu_terjual' => $jumlahMenuTerjual,
                'total_pendapatan' => $totalPendapatan,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Shift berhasil ditutup.',
                'data' => [
                    'jumlah_transaksi' => $jumlahTransaksi,
                    'jumlah_menu_terjual' => $jumlahMenuTerjual,
                    'total_pendapatan' => $totalPendapatan,
                ],
            ]);
        });
    }
}
