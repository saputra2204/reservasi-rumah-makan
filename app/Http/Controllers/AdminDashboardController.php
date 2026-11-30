<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Admin: dashboard transaksi dan pemasukan hari ini.
 */
class AdminDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        abort_unless(
            $user && $user->role === User::ROLE_ADMIN,
            403
        );

        $today = now('Asia/Jakarta')->toDateString();

        $transactions = Reservation::query()
            ->whereDate('reservation_date', $today)
            ->with([
                'restaurantTables:id,table_number,capacity',
                'items:id,reservation_id,menu_name,quantity',
            ])
            ->orderBy('reservation_time')
            ->get();

        $revenueToday = $transactions
            ->whereIn('status', [
                Reservation::STATUS_ACCEPTED,
                Reservation::STATUS_COMPLETED,
            ])
            ->sum('paid_amount');

        return view(
            'admin.dashboard',
            compact('transactions', 'revenueToday')
        );
    }
}
