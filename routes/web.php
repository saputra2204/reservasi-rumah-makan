<?php

use App\Http\Controllers\AdminBahanBakuController;
use App\Http\Controllers\AdminCashierController;
use App\Http\Controllers\AdminMenuController;
use App\Http\Controllers\AdminPromoController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminRestaurantSettingController;
use App\Http\Controllers\AdminTableController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KasirManualReservationController;
use App\Http\Controllers\KasirRefundController;
use App\Http\Controllers\KasirReservationController;
use App\Http\Controllers\KasirShiftController;
use App\Http\Controllers\MidtransPaymentController;
use App\Http\Controllers\PublicReservationController;
use App\Models\User;
use App\Models\Reservation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/

Route::get(
    '/',
    [HomeController::class, 'index']
)->name('home');

Route::get(
    '/menu',
    [HomeController::class, 'menu']
)->name('menu');

Route::get(
    '/galeri',
    [HomeController::class, 'galeri']
)->name('galeri');

Route::get(
    '/reservasi',
    [HomeController::class, 'reservasi']
)->name('reservasi');

Route::post(
    '/reservasi',
    [PublicReservationController::class, 'store']
)->name('reservasi.store');

Route::post(
    '/reservasi/{reservation:reservation_code}/payment/sync',
    [MidtransPaymentController::class, 'sync']
)->middleware('signed:relative')
    ->name('reservasi.payment.sync');

Route::get(
    '/reservasi/{reservation:reservation_code}/payment/status',
    [MidtransPaymentController::class, 'status']
)->middleware('signed:relative')
    ->name('reservasi.payment.status');

Route::post(
    '/reservasi/{reservation:reservation_code}/payment/settlement',
    [PublicReservationController::class, 'createMidtransSettlement']
)->middleware('signed:relative')
    ->name('reservasi.payment.settlement');

Route::get(
    '/reservasi/{reservation:reservation_code}',
    [PublicReservationController::class, 'show']
)->middleware('signed:relative')
    ->name('reservasi.show');

Route::post(
    '/midtrans/notification',
    [MidtransPaymentController::class, 'notification']
)->name('midtrans.notification');

Route::get(
    '/kontak',
    [HomeController::class, 'kontak']
)->name('kontak');

Route::get(
    '/pesan',
    [HomeController::class, 'pesan']
)->name('pesan');

Route::post(
    '/pesan',
    [HomeController::class, 'pesanStore']
)->middleware('throttle:6,1')
    ->name('pesan.store');

/*
|--------------------------------------------------------------------------
| Guest
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get(
        '/masuk',
        [AuthController::class, 'showLoginForm']
    )->name('login');

    Route::post(
        '/masuk',
        [AuthController::class, 'login']
    )->name('login.process');
});


/*
|--------------------------------------------------------------------------
| Authenticated
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Logout
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/keluar',
        [AuthController::class, 'logout']
    )->name('logout');


    /*
    |--------------------------------------------------------------------------
    | Admin Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/admin', function () {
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
            'internal.admin-dashboard',
            compact('transactions', 'revenueToday')
        );
    })->name('admin.dashboard');


    /*
    |--------------------------------------------------------------------------
    | Admin - Menu
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin/menu',
        [AdminMenuController::class, 'index']
    )->name('admin.menus.index');

    Route::get(
        '/admin/menu/tambah',
        [AdminMenuController::class, 'create']
    )->name('admin.menus.create');

    Route::post(
        '/admin/menu',
        [AdminMenuController::class, 'store']
    )->name('admin.menus.store');

    Route::get(
        '/admin/menu/{menu}/edit',
        [AdminMenuController::class, 'edit']
    )->name('admin.menus.edit');

    Route::put(
        '/admin/menu/{menu}',
        [AdminMenuController::class, 'update']
    )->name('admin.menus.update');

    Route::patch(
        '/admin/menu/{menu}/toggle',
        [AdminMenuController::class, 'toggleAvailability']
    )->name('admin.menus.toggle');


    /*
    |--------------------------------------------------------------------------
    | Admin - Meja
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin/meja',
        [AdminTableController::class, 'index']
    )->name('admin.tables.index');

    Route::get(
        '/admin/meja/tambah',
        [AdminTableController::class, 'create']
    )->name('admin.tables.create');

    Route::post(
        '/admin/meja',
        [AdminTableController::class, 'store']
    )->name('admin.tables.store');

    Route::get(
        '/admin/meja/{restaurantTable}/edit',
        [AdminTableController::class, 'edit']
    )->name('admin.tables.edit');

    Route::put(
        '/admin/meja/{restaurantTable}',
        [AdminTableController::class, 'update']
    )->name('admin.tables.update');


    /*
    |--------------------------------------------------------------------------
    | Admin - Promo
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin/promo',
        [AdminPromoController::class, 'index']
    )->name('admin.promos.index');

    Route::get(
        '/admin/promo/tambah',
        [AdminPromoController::class, 'create']
    )->name('admin.promos.create');

    Route::post(
        '/admin/promo',
        [AdminPromoController::class, 'store']
    )->name('admin.promos.store');

    Route::get(
        '/admin/promo/{promo}/edit',
        [AdminPromoController::class, 'edit']
    )->name('admin.promos.edit');

    Route::put(
        '/admin/promo/{promo}',
        [AdminPromoController::class, 'update']
    )->name('admin.promos.update');

    Route::patch(
        '/admin/promo/{promo}/toggle',
        [AdminPromoController::class, 'toggleActive']
    )->name('admin.promos.toggle');


    /*
    |--------------------------------------------------------------------------
    | Admin - Kasir
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin/kasir',
        [AdminCashierController::class, 'index']
    )->name('admin.cashiers.index');

    Route::get(
        '/admin/kasir/tambah',
        [AdminCashierController::class, 'create']
    )->name('admin.cashiers.create');

    Route::post(
        '/admin/kasir',
        [AdminCashierController::class, 'store']
    )->name('admin.cashiers.store');

    Route::get(
        '/admin/kasir/{cashier}/edit',
        [AdminCashierController::class, 'edit']
    )->name('admin.cashiers.edit');

    Route::put(
        '/admin/kasir/{cashier}',
        [AdminCashierController::class, 'update']
    )->name('admin.cashiers.update');

    Route::patch(
        '/admin/kasir/{cashier}/toggle',
        [AdminCashierController::class, 'toggleActive']
    )->name('admin.cashiers.toggle');


    /*
    |--------------------------------------------------------------------------
    | Admin - Bahan Baku
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin/bahan-baku',
        [AdminBahanBakuController::class, 'index']
    )->name('admin.bahan-baku.index');

    Route::get(
        '/admin/bahan-baku/data',
        [AdminBahanBakuController::class, 'data']
    )->name('admin.bahan-baku.data');

    Route::post(
        '/admin/bahan-baku',
        [AdminBahanBakuController::class, 'store']
    )->name('admin.bahan-baku.store');

    Route::put(
        '/admin/bahan-baku/{bahanBaku}',
        [AdminBahanBakuController::class, 'update']
    )->name('admin.bahan-baku.update');

    Route::post(
        '/admin/bahan-baku/{bahanBaku}/stok',
        [AdminBahanBakuController::class, 'updateStock']
    )->name('admin.bahan-baku.stock');

    Route::patch(
        '/admin/bahan-baku/{bahanBaku}/status',
        [AdminBahanBakuController::class, 'toggleStatus']
    )->name('admin.bahan-baku.status');


    /*
    |--------------------------------------------------------------------------
    | Admin - Laporan
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin/laporan',
        [AdminReportController::class, 'index']
    )->name('admin.reports.index');

    Route::get(
        '/admin/laporan/cetak',
        [AdminReportController::class, 'printable']
    )->name('admin.reports.print');


    /*
    |--------------------------------------------------------------------------
    | Admin - Pengaturan
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin/pengaturan',
        [AdminRestaurantSettingController::class, 'edit']
    )->name('admin.settings.edit');

    Route::put(
        '/admin/pengaturan',
        [AdminRestaurantSettingController::class, 'update']
    )->name('admin.settings.update');

    Route::post(
        '/admin/pengaturan/daftar-menu',
        [AdminRestaurantSettingController::class, 'updateMenuList']
    )->name('admin.settings.menu-list');

    /*
    |--------------------------------------------------------------------------
    | Kasir - Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/kasir',
        [KasirReservationController::class, 'index']
    )->name('kasir.dashboard');


    /*
    |--------------------------------------------------------------------------
    | Kasir - Reservasi Manual
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/kasir/reservasi-manual',
        [KasirManualReservationController::class, 'create']
    )->name('kasir.manual-reservations.create');

    Route::post(
        '/kasir/reservasi-manual',
        [KasirManualReservationController::class, 'store']
    )->name('kasir.manual-reservations.store');
    Route::post(
        '/kasir/meja/{restaurantTable}/tersedia',
        [KasirManualReservationController::class, 'releaseTable']
    )->name('kasir.tables.release');


    /*
    |--------------------------------------------------------------------------
    | Kasir - Reservasi
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/kasir/reservasi/{reservation:reservation_code}',
        [KasirReservationController::class, 'show']
    )->name('kasir.reservations.show');

    Route::get(
        '/kasir/reservasi/{reservation:reservation_code}/struk',
        [KasirReservationController::class, 'receipt']
    )->name('kasir.reservations.receipt');

    Route::post(
        '/kasir/reservasi/{reservation:reservation_code}/pelunasan',
        [KasirReservationController::class, 'settle']
    )->name('kasir.reservations.settle');

    Route::post(
        '/kasir/reservasi/{reservation:reservation_code}/batalkan',
        [KasirReservationController::class, 'cancel']
    )->name('kasir.reservations.cancel');


    /*
    |--------------------------------------------------------------------------
    | Kasir - Refund
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/kasir/reservasi/{reservation:reservation_code}/refund/{paymentRefund}/selesai',
        [KasirRefundController::class, 'complete']
    )->name('kasir.refunds.complete');


    /*
    |--------------------------------------------------------------------------
    | Kasir - Tutup Shift
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/kasir/tutup-shift',
        [KasirShiftController::class, 'index']
    )->name('kasir.tutup-shift.index');

    Route::post(
        '/kasir/tutup-shift',
        [KasirShiftController::class, 'store']
    )->name('kasir.tutup-shift.store');
});
