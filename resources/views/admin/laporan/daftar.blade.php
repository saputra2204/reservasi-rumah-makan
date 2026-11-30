@extends('layouts.utama')

@section('title', 'Laporan Admin MYCI')
@section('meta_description', 'Laporan transaksi, pendapatan, dan stok harian MYCI.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">

        <div class="reservation-form-card mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">

                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-bar-chart"></i>
                        Laporan Admin
                    </span>

                    <h1 class="section-title mb-2">
                        Laporan Operasional MYCI
                    </h1>

                    <p class="text-muted mb-0">
                        Laporan transaksi, pendapatan, menu terjual,
                        dan stok bahan baku berdasarkan tanggal.
                    </p>
                </div>

                <a
                    href="{{ route('admin.laporan.cetak', [
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                    ]) }}"
                    target="_blank"
                    class="btn btn-myci-outline"
                >
                    <i class="bi bi-printer me-1"></i>
                    Cetak / Simpan PDF
                </a>

            </div>
        </div>


        @if ($errors->any())
            <div class="alert alert-danger mb-4">
                <strong>Filter laporan belum valid.</strong>

                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif


        {{-- FILTER --}}
        <div class="reservation-form-card mb-4">
            <form
                action="{{ route('admin.laporan.index') }}"
                method="GET"
            >
                <div class="row g-3 align-items-end">

                    <div class="col-md-4">
                        <label
                            for="start_date"
                            class="form-label"
                        >
                            Tanggal Awal
                        </label>

                        <input
                            type="date"
                            id="start_date"
                            name="start_date"
                            class="form-control"
                            value="{{ $startDate }}"
                        >
                    </div>

                    <div class="col-md-4">
                        <label
                            for="end_date"
                            class="form-label"
                        >
                            Tanggal Akhir
                        </label>

                        <input
                            type="date"
                            id="end_date"
                            name="end_date"
                            class="form-control"
                            value="{{ $endDate }}"
                        >
                    </div>

                    <div class="col-md-4">
                        <button
                            type="submit"
                            class="btn btn-myci-primary w-100"
                        >
                            Tampilkan Laporan
                        </button>
                    </div>

                </div>
            </form>
        </div>


        {{-- RINGKASAN --}}
        <div class="row g-3 mb-4">

            <div class="col-md-4">
                <div class="reservation-form-card h-100">
                    <small class="text-muted">
                        Transaksi Selesai
                    </small>

                    <h3 class="mb-0">
                        {{ $summary['completed_reservations'] }}
                    </h3>
                </div>
            </div>

            <div class="col-md-4">
                <div class="reservation-form-card h-100">
                    <small class="text-muted">
                        Total Uang Masuk
                    </small>

                    <h4 class="mb-0">
                        Rp {{ number_format(
                            $summary['total_income'],
                            0,
                            ',',
                            '.'
                        ) }}
                    </h4>
                </div>
            </div>

            <div class="col-md-4">
                <div class="reservation-form-card h-100">
                    <small class="text-muted">
                        Rata-rata per Transaksi
                    </small>

                    <h4 class="mb-0">
                        Rp {{ number_format(
                            $summary['average_income'],
                            0,
                            ',',
                            '.'
                        ) }}
                    </h4>
                </div>
            </div>

            <div class="col-md-4">
                <div class="reservation-form-card h-100">
                    <small class="text-muted">
                        Total DP Masuk
                    </small>

                    <h5 class="mb-0">
                        Rp {{ number_format(
                            $summary['total_dp_payment'],
                            0,
                            ',',
                            '.'
                        ) }}
                    </h5>
                </div>
            </div>

            <div class="col-md-4">
                <div class="reservation-form-card h-100">
                    <small class="text-muted">
                        Total Pelunasan Masuk
                    </small>

                    <h5 class="mb-0">
                        Rp {{ number_format(
                            $summary['total_settlement_payment'],
                            0,
                            ',',
                            '.'
                        ) }}
                    </h5>
                </div>
            </div>

            <div class="col-md-4">
                <div class="reservation-form-card h-100">
                    <small class="text-muted">
                        Total Diskon Promo
                    </small>

                    <h5 class="mb-0">
                        Rp {{ number_format(
                            $summary['total_promo_discount'],
                            0,
                            ',',
                            '.'
                        ) }}
                    </h5>
                </div>
            </div>

        </div>


        {{-- SHIFT HARIAN --}}
        <div class="reservation-form-card mb-4">

            <h5 class="mb-3">
                Laporan Shift Harian
            </h5>

            @forelse ($shiftReports as $shift)

                @php
                    $tanggalShift = $shift->tanggal->format('Y-m-d');

                    $menuHariIni = $menuTerjual->get(
                        $tanggalShift,
                        collect()
                    );
                @endphp

                <div class="border rounded p-3 mb-3">

                    <div class="row g-3 mb-3">

                        <div class="col-md-3">
                            <small class="text-muted">
                                Tanggal
                            </small>
                            <br>

                            <strong>
                                {{ $shift->tanggal->format('d-m-Y') }}
                            </strong>
                        </div>

                        <div class="col-md-3">
                            <small class="text-muted">
                                Transaksi
                            </small>
                            <br>

                            <strong>
                                {{ $shift->jumlah_transaksi }}
                            </strong>
                        </div>

                        <div class="col-md-3">
                            <small class="text-muted">
                                Menu Terjual
                            </small>
                            <br>

                            <strong>
                                {{ $shift->jumlah_menu_terjual }}
                            </strong>
                        </div>

                        <div class="col-md-3">
                            <small class="text-muted">
                                Pendapatan
                            </small>
                            <br>

                            <strong>
                                Rp {{ number_format(
                                    $shift->total_pendapatan,
                                    0,
                                    ',',
                                    '.'
                                ) }}
                            </strong>
                        </div>

                    </div>


                    <div class="mb-3">

                        <strong>
                            Detail Menu Terjual
                        </strong>

                        @if ($menuHariIni->isEmpty())

                            <div class="text-muted mt-1">
                                Tidak ada menu terjual.
                            </div>

                        @else

                            <div class="d-flex flex-wrap gap-2 mt-2">

                                @foreach ($menuHariIni as $menu)
                                    <span class="badge bg-light text-dark border">
                                        {{ $menu->menu_name }}
                                        x{{ $menu->jumlah }}
                                    </span>
                                @endforeach

                            </div>

                        @endif

                    </div>


                    <div class="table-responsive">

                        <table class="table table-sm align-middle mb-0">

                            <thead>
                                <tr>
                                    <th>Bahan</th>
                                    <th>Stok Awal</th>
                                    <th>Stok Masuk</th>
                                    <th>Biaya Masuk</th>
                                    <th>Terpakai</th>
                                    <th>Stok Akhir</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse ($shift->stokHarian as $stok)

                                    <tr>
                                        <td>
                                            <strong>
                                                {{ $stok->bahanBaku?->name ?? '-' }}
                                            </strong>
                                        </td>

                                        <td>
                                            {{ number_format(
                                                (float) $stok->stok_awal,
                                                3,
                                                ',',
                                                '.'
                                            ) }}

                                            {{ $stok->bahanBaku?->unit }}
                                        </td>

                                        <td>
                                            {{ number_format(
                                                (float) $stok->stok_masuk,
                                                3,
                                                ',',
                                                '.'
                                            ) }}

                                            {{ $stok->bahanBaku?->unit }}
                                        </td>

                                        <td>
                                            Rp {{ number_format(
                                                $stok->biaya_masuk,
                                                0,
                                                ',',
                                                '.'
                                            ) }}
                                        </td>

                                        <td>
                                            {{ number_format(
                                                (float) $stok->stok_terpakai,
                                                3,
                                                ',',
                                                '.'
                                            ) }}

                                            {{ $stok->bahanBaku?->unit }}
                                        </td>

                                        <td>
                                            {{ number_format(
                                                (float) $stok->stok_akhir,
                                                3,
                                                ',',
                                                '.'
                                            ) }}

                                            {{ $stok->bahanBaku?->unit }}
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td
                                            colspan="6"
                                            class="text-center text-muted"
                                        >
                                            Tidak ada data stok harian.
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>

                        </table>

                    </div>

                </div>

            @empty

                <div class="alert alert-warning mb-0">
                    Belum ada data shift pada periode ini.
                </div>

            @endforelse

        </div>


        {{-- DETAIL TRANSAKSI --}}
        <div class="reservation-form-card">

            <div class="mb-3">
                <h5 class="mb-1">
                    Daftar Transaksi Selesai
                </h5>

                <p class="text-muted mb-0">
                    Periode {{ $startDate }} sampai {{ $endDate }}.
                    Tanggal laporan mengikuti jadwal reservasi.
                </p>
            </div>


            @if ($reservations->isEmpty())

                <div class="alert alert-warning mb-0">
                    Tidak ada transaksi selesai pada periode ini.
                </div>

            @else

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Pelanggan</th>
                                <th>Jadwal</th>
                                <th>Meja</th>
                                <th>Tagihan</th>
                                <th>DP Masuk</th>
                                <th>Pelunasan</th>
                                <th>Uang Masuk</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach ($reservations as $reservation)

                                @php
                                    $dpPaid = (float) $reservation->payments
                                        ->where('payment_type', 'dp')
                                        ->where('status', 'paid')
                                        ->sum('amount');

                                    $settlementPaid = (float) $reservation->payments
                                        ->whereIn(
                                            'payment_type',
                                            ['settlement', 'full']
                                        )
                                        ->where('status', 'paid')
                                        ->sum('amount');

                                    $income = $dpPaid + $settlementPaid;
                                @endphp

                                <tr>

                                    <td>
                                        <strong>
                                            {{ $reservation->reservation_code }}
                                        </strong>
                                    </td>

                                    <td>
                                        <strong>
                                            {{ $reservation->customer_name }}
                                        </strong>

                                        <br>

                                        <small class="text-muted">
                                            {{ $reservation->customer_phone }}
                                        </small>
                                    </td>

                                    <td>
                                        {{ $reservation->reservation_date->format('d-m-Y') }}

                                        <br>

                                        <small class="text-muted">
                                            {{ substr((string) $reservation->reservation_time, 0, 5) }}
                                            WIB
                                        </small>
                                    </td>

                                    <td>
                                        @forelse ($reservation->restaurantTables as $table)

                                            <span class="badge bg-light text-dark border">
                                                {{ $table->displayName() }}
                                            </span>

                                        @empty

                                            <span class="text-muted">
                                                -
                                            </span>

                                        @endforelse
                                    </td>

                                    <td>
                                        Rp {{ number_format(
                                            (float) $reservation->total_amount,
                                            0,
                                            ',',
                                            '.'
                                        ) }}
                                    </td>

                                    <td>
                                        Rp {{ number_format(
                                            $dpPaid,
                                            0,
                                            ',',
                                            '.'
                                        ) }}
                                    </td>

                                    <td>
                                        Rp {{ number_format(
                                            $settlementPaid,
                                            0,
                                            ',',
                                            '.'
                                        ) }}
                                    </td>

                                    <td>
                                        <strong>
                                            Rp {{ number_format(
                                                $income,
                                                0,
                                                ',',
                                                '.'
                                            ) }}
                                        </strong>
                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>


                <div class="reservation-disclaimer mt-4 mb-0">

                    <strong>Catatan:</strong>

                    transaksi dihitung berdasarkan tanggal jadwal
                    reservasi. Uang masuk mencakup pembayaran yang
                    sudah berhasil (DP dan pelunasan) pada transaksi
                    yang sudah selesai, walaupun dibayar di tanggal
                    yang berbeda dari jadwal.

                </div>

            @endif

        </div>

    </div>
</section>

@endsection