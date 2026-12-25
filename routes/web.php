<?php

use App\Http\Controllers\AdminBahanBakuController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminKasirController;
use App\Http\Controllers\AdminLaporanController;
use App\Http\Controllers\AdminMejaController;
use App\Http\Controllers\AdminMenuController;
use App\Http\Controllers\AdminPengaturanController;
use App\Http\Controllers\AdminPromoController;
use App\Http\Controllers\AutentikasiController;
use App\Http\Controllers\HalamanPublikController;
use App\Http\Controllers\KasirRefundController;
use App\Http\Controllers\KasirReservasiController;
use App\Http\Controllers\KasirReservasiManualController;
use App\Http\Controllers\KasirShiftController;
use App\Http\Controllers\PembayaranMidtransController;
use App\Http\Controllers\ReservasiPublikController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/

Route::get(
    '/',
    [HalamanPublikController::class, 'index']
)->name('home');

Route::get(
    '/menu',
    [HalamanPublikController::class, 'menu']
)->name('menu');

Route::get(
    '/galeri',
    [HalamanPublikController::class, 'galeri']
)->name('galeri');

Route::get(
    '/reservasi',
    [ReservasiPublikController::class, 'formulir']
)->name('reservasi');

Route::post(
    '/reservasi',
    [ReservasiPublikController::class, 'store']
)->name('reservasi.store');

Route::post(
    '/reservasi/{reservation:reservation_code}/payment/sync',
    [PembayaranMidtransController::class, 'sync']
)->middleware('signed:relative')
    ->name('reservasi.pembayaran.sinkron');

Route::get(
    '/reservasi/{reservation:reservation_code}/payment/status',
    [PembayaranMidtransController::class, 'status']
)->middleware('signed:relative')
    ->name('reservasi.pembayaran.status');

Route::post(
    '/reservasi/{reservation:reservation_code}/payment/settlement',
    [ReservasiPublikController::class, 'createMidtransSettlement']
)->middleware('signed:relative')
    ->name('reservasi.pembayaran.pelunasan');

Route::get(
    '/reservasi/{reservation:reservation_code}',
    [ReservasiPublikController::class, 'show']
)->middleware('signed:relative')
    ->name('reservasi.detail');

Route::post(
    '/midtrans/notification',
    [PembayaranMidtransController::class, 'notification']
)->name('midtrans.notification');

Route::get(
    '/kontak',
    [HalamanPublikController::class, 'kontak']
)->name('kontak');

Route::get(
    '/pesan',
    [HalamanPublikController::class, 'pesan']
)->name('kirim-pesan');

Route::post(
    '/pesan',
    [HalamanPublikController::class, 'pesanStore']
)->middleware('throttle:6,1')
    ->name('kirim-pesan.store');

/*
|--------------------------------------------------------------------------
| Guest
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get(
        '/masuk',
        [AutentikasiController::class, 'showLoginForm']
    )->name('login');

    Route::post(
        '/masuk',
        [AutentikasiController::class, 'login']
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
        [AutentikasiController::class, 'logout']
    )->name('logout');


    /*
    |--------------------------------------------------------------------------
    | Admin Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin',
        [AdminDashboardController::class, 'index']
    )->name('admin.dashboard');


    /*
    |--------------------------------------------------------------------------
    | Admin - Menu
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin/menu',
        [AdminMenuController::class, 'index']
    )->name('admin.menu.index');

    Route::get(
        '/admin/menu/tambah',
        [AdminMenuController::class, 'create']
    )->name('admin.menu.create');

    Route::post(
        '/admin/menu',
        [AdminMenuController::class, 'store']
    )->name('admin.menu.store');

    Route::get(
        '/admin/menu/{menu}/edit',
        [AdminMenuController::class, 'edit']
    )->name('admin.menu.edit');

    Route::put(
        '/admin/menu/{menu}',
        [AdminMenuController::class, 'update']
    )->name('admin.menu.update');

    Route::patch(
        '/admin/menu/{menu}/toggle',
        [AdminMenuController::class, 'toggleAvailability']
    )->name('admin.menu.toggle');


    /*
    |--------------------------------------------------------------------------
    | Admin - Meja
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin/meja',
        [AdminMejaController::class, 'index']
    )->name('admin.meja.index');

    Route::get(
        '/admin/meja/tambah',
        [AdminMejaController::class, 'create']
    )->name('admin.meja.create');

    Route::post(
        '/admin/meja',
        [AdminMejaController::class, 'store']
    )->name('admin.meja.store');

    Route::get(
        '/admin/meja/{restaurantTable}/edit',
        [AdminMejaController::class, 'edit']
    )->name('admin.meja.edit');

    Route::put(
        '/admin/meja/{restaurantTable}',
        [AdminMejaController::class, 'update']
    )->name('admin.meja.update');

    Route::patch(
        '/admin/meja/{restaurantTable}/toggle',
        [AdminMejaController::class, 'toggleActive']
    )->name('admin.meja.toggle');


    /*
    |--------------------------------------------------------------------------
    | Admin - Promo
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin/promo',
        [AdminPromoController::class, 'index']
    )->name('admin.promo.index');

    Route::get(
        '/admin/promo/tambah',
        [AdminPromoController::class, 'create']
    )->name('admin.promo.create');

    Route::post(
        '/admin/promo',
        [AdminPromoController::class, 'store']
    )->name('admin.promo.store');

    Route::get(
        '/admin/promo/{promo}/edit',
        [AdminPromoController::class, 'edit']
    )->name('admin.promo.edit');

    Route::put(
        '/admin/promo/{promo}',
        [AdminPromoController::class, 'update']
    )->name('admin.promo.update');

    Route::patch(
        '/admin/promo/{promo}/toggle',
        [AdminPromoController::class, 'toggleActive']
    )->name('admin.promo.toggle');


    /*
    |--------------------------------------------------------------------------
    | Admin - Kasir
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin/kasir',
        [AdminKasirController::class, 'index']
    )->name('admin.kasir.index');

    Route::get(
        '/admin/kasir/tambah',
        [AdminKasirController::class, 'create']
    )->name('admin.kasir.create');

    Route::post(
        '/admin/kasir',
        [AdminKasirController::class, 'store']
    )->name('admin.kasir.store');

    Route::get(
        '/admin/kasir/{cashier}/edit',
        [AdminKasirController::class, 'edit']
    )->name('admin.kasir.edit');

    Route::put(
        '/admin/kasir/{cashier}',
        [AdminKasirController::class, 'update']
    )->name('admin.kasir.update');

    Route::patch(
        '/admin/kasir/{cashier}/toggle',
        [AdminKasirController::class, 'toggleActive']
    )->name('admin.kasir.toggle');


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
    )->name('admin.bahan-baku.stok');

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
        [AdminLaporanController::class, 'index']
    )->name('admin.laporan.index');

    Route::get(
        '/admin/laporan/cetak',
        [AdminLaporanController::class, 'printable']
    )->name('admin.laporan.cetak');


    /*
    |--------------------------------------------------------------------------
    | Admin - Pengaturan
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin/pengaturan',
        [AdminPengaturanController::class, 'edit']
    )->name('admin.pengaturan.edit');

    Route::put(
        '/admin/pengaturan',
        [AdminPengaturanController::class, 'update']
    )->name('admin.pengaturan.update');

    Route::post(
        '/admin/pengaturan/daftar-menu',
        [AdminPengaturanController::class, 'updateMenuList']
    )->name('admin.pengaturan.daftar-menu');

    Route::get(
        '/admin/jam-operasional',
        [AdminPengaturanController::class, 'editJamOperasional']
    )->name('admin.jam-operasional.edit');

    Route::put(
        '/admin/jam-operasional',
        [AdminPengaturanController::class, 'updateJamOperasional']
    )->name('admin.jam-operasional.update');

    /*
    |--------------------------------------------------------------------------
    | Kasir - Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/kasir',
        [KasirReservasiController::class, 'index']
    )->name('kasir.dashboard');


    /*
    |--------------------------------------------------------------------------
    | Kasir - Reservasi Manual
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/kasir/reservasi-manual',
        [KasirReservasiManualController::class, 'create']
    )->name('kasir.reservasi-manual.create');

    Route::post(
        '/kasir/reservasi-manual',
        [KasirReservasiManualController::class, 'store']
    )->name('kasir.reservasi-manual.store');
    Route::get(
        '/kasir/meja',
        [KasirReservasiManualController::class, 'tables']
    )->name('kasir.meja.index');
    Route::post(
        '/kasir/meja/{restaurantTable}/tersedia',
        [KasirReservasiManualController::class, 'releaseTable']
    )->name('kasir.meja.bebaskan');


    /*
    |--------------------------------------------------------------------------
    | Kasir - Reservasi
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/kasir/reservasi/{reservation:reservation_code}',
        [KasirReservasiController::class, 'show']
    )->name('kasir.reservasi.detail');

    Route::get(
        '/kasir/reservasi/{reservation:reservation_code}/struk',
        [KasirReservasiController::class, 'receipt']
    )->name('kasir.reservasi.struk');

    Route::post(
        '/kasir/reservasi/{reservation:reservation_code}/pelunasan',
        [KasirReservasiController::class, 'settle']
    )->name('kasir.reservasi.pelunasan');

    Route::post(
        '/kasir/reservasi/{reservation:reservation_code}/batalkan',
        [KasirReservasiController::class, 'cancel']
    )->name('kasir.reservasi.batalkan');


    /*
    |--------------------------------------------------------------------------
    | Kasir - Refund
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/kasir/reservasi/{reservation:reservation_code}/refund/{paymentRefund}/selesai',
        [KasirRefundController::class, 'complete']
    )->name('kasir.refund.selesai');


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
