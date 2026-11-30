<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\ShiftHarian;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Admin: laporan transaksi dan versi cetak.
 */
class AdminLaporanController extends Controller
{
    public function index(Request $request): View
    {
        $this->admin();

        return view(
            'admin.laporan.daftar',
            $this->buildReportData($request)
        );
    }

    public function printable(Request $request): View
    {
        $this->admin();

        return view(
            'admin.laporan.cetak',
            $this->buildReportData($request)
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportData(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],
        ], [
            'start_date.date' =>
            'Tanggal awal tidak valid.',

            'end_date.date' =>
            'Tanggal akhir tidak valid.',

            'end_date.after_or_equal' =>
            'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $hariIni = now('Asia/Jakarta')->toDateString();

        $startDate = $validated['start_date'] ?? $hariIni;
        $endDate = $validated['end_date'] ?? $hariIni;

        // Kolom acuan tanggal laporan (jadwal reservasi)
        $kolomTanggal = 'reservation_date';

        /*
         * TRANSAKSI SELESAI
         *
         * Acuan tanggal menggunakan reservation_date
         * (jadwal reservasi), bukan completed_at.
         */
        $baseQuery = Reservation::query()
            ->completed()
            ->whereDate($kolomTanggal, '>=', $startDate)
            ->whereDate($kolomTanggal, '<=', $endDate);

        $summaryReservations = (clone $baseQuery)
            ->get([
                'id',
                'reservation_code',
                'status',
                'subtotal_amount',
                'promo_amount',
                'total_amount',
                'paid_amount',
                'remaining_amount',
                'completed_at',
            ]);

        $reservationIds = $summaryReservations
            ->pluck('id')
            ->all();

        $totalDpPayment = empty($reservationIds)
            ? 0
            : (float) Payment::query()
                ->whereIn('reservation_id', $reservationIds)
                ->dp()
                ->paid()
                ->sum('amount');

        $totalSettlementPayment = empty($reservationIds)
            ? 0
            : (float) Payment::query()
                ->whereIn('reservation_id', $reservationIds)
                ->whereIn('payment_type', [
                    Payment::TYPE_SETTLEMENT,
                    Payment::TYPE_FULL,
                ])
                ->paid()
                ->sum('amount');

        $totalIncome =
            $totalDpPayment + $totalSettlementPayment;

        $totalPromoDiscount = (float)
        $summaryReservations->sum('promo_amount');

        $jumlahTransaksi = $summaryReservations->count();

        $summary = [
            'completed_reservations' => $jumlahTransaksi,

            'total_dp_payment' => $totalDpPayment,

            'total_settlement_payment' =>
            $totalSettlementPayment,

            'total_income' => $totalIncome,

            'total_promo_discount' =>
            $totalPromoDiscount,

            'average_income' => $jumlahTransaksi > 0
                ? $totalIncome / $jumlahTransaksi
                : 0,
        ];

        /*
         * DETAIL TRANSAKSI
         */
        $reservations = (clone $baseQuery)
            ->with([
                'restaurantTables',
                'items',
                'payments',
                'promo',
            ])
            ->orderByDesc($kolomTanggal)
            ->orderByDesc('reservation_time')
            ->get();

        /*
         * SNAPSHOT TUTUP SHIFT DAN STOK HARIAN
         */
        $shiftReports = ShiftHarian::query()
            ->with([
                'closedBy',
                'stokHarian.bahanBaku',
            ])
            ->whereDate('tanggal', '>=', $startDate)
            ->whereDate('tanggal', '<=', $endDate)
            ->orderByDesc('tanggal')
            ->get();

        /*
         * MENU TERJUAL PER TANGGAL
         * Tanggal mengikuti reservation_date.
         */
        $menuTerjual = ReservationItem::query()
            ->join(
                'reservations',
                'reservation_items.reservation_id',
                '=',
                'reservations.id'
            )
            ->where(
                'reservations.status',
                Reservation::STATUS_COMPLETED
            )
            ->whereDate(
                "reservations.$kolomTanggal",
                '>=',
                $startDate
            )
            ->whereDate(
                "reservations.$kolomTanggal",
                '<=',
                $endDate
            )
            ->selectRaw("
                DATE(reservations.$kolomTanggal) AS tanggal,
                reservation_items.menu_name,
                SUM(reservation_items.quantity) AS jumlah
            ")
            ->groupByRaw("
                DATE(reservations.$kolomTanggal),
                reservation_items.menu_name
            ")
            ->orderBy('reservation_items.menu_name')
            ->get()
            ->groupBy('tanggal');

        return compact(
            'reservations',
            'summary',
            'shiftReports',
            'menuTerjual',
            'startDate',
            'endDate'
        );
    }

    private function admin(): User
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User && $user->isAdmin(),
            403
        );

        return $user;
    }
}
