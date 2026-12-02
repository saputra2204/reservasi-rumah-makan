@extends('layouts.utama')

@section('title', 'Dashboard Kasir MYCI')
@section('meta_description', 'Dashboard internal Kasir MYCI Kedai Receh.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">

        <div class="reservation-form-card mb-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3 mb-4">
                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-cash-register"></i>
                        Dashboard Kasir
                    </span>

                    <h1 class="section-title mb-2">
                        Kasir MYCI
                    </h1>

                    <p class="text-muted mb-0">
                        Anda masuk sebagai {{ auth()->user()->name }}.
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a
                        href="{{ route('kasir.reservasi-manual.create') }}"
                        class="btn btn-myci-outline"
                    >
                        <i class="bi bi-journal-plus me-1"></i>
                        Buat Reservasi
                    </a>

                    <a
                        href="{{ route('kasir.reservasi-manual.create', ['mode' => 'walk_in']) }}"
                        class="btn btn-myci-outline"
                    >
                        <i class="bi bi-person-walking me-1"></i>
                        Pesanan Walk-In
                    </a>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-3">
                    <div class="reservation-disclaimer mb-0">
                        <strong>Hari Ini</strong>
                        <br>
                        {{ $reservationStats['today'] }} transaksi
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="reservation-disclaimer mb-0">
                        <strong>Transaksi Aktif</strong>
                        <br>
                        {{ $reservationStats['active'] }} transaksi
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="reservation-disclaimer mb-0">
                        <strong>Sudah Lunas</strong>
                        <br>
                        {{ $reservationStats['completed'] }} transaksi
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="reservation-disclaimer mb-0">
                        <strong>Dibatalkan</strong>
                        <br>
                        {{ $reservationStats['cancelled'] }} transaksi
                    </div>
                </div>
            </div>
        </div>

        @if (($tableAlerts ?? collect())->isNotEmpty())
            <div class="reservation-form-card mb-4">
                <h5 class="mb-3">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    Perhatian Meja
                </h5>

                @foreach ($tableAlerts as $alert)
                    <div class="alert {{ $alert['type'] === 'konflik' ? 'alert-danger' : 'alert-warning' }} mb-2">
                        {{ $alert['message'] }}
                    </div>
                @endforeach

                <a
                    href="{{ route('kasir.reservasi-manual.create', ['mode' => 'walk_in']) }}"
                    class="btn btn-sm btn-myci-outline mt-2"
                >
                    Buka daftar meja
                </a>
            </div>
        @endif

        @php
            $sections = [
                [
                    'title' => 'Pesanan Walk-In',
                    'description' => 'Pesanan Walk-In yang dibuat Kasir.',
                    'empty' => 'Belum ada pesanan Walk-In.',
                    'rows' => $walkIns,
                ],
                [
                    'title' => 'Reservasi',
                    'description' => 'Reservasi yang masih aktif, baik DP, lunas, maupun pembayaran di Kasir.',
                    'empty' => 'Belum ada reservasi aktif.',
                    'rows' => $reservationList,
                ],
            ];
        @endphp

        @foreach ($sections as $section)
        <div class="reservation-form-card mb-4">
            <div class="mb-4">
                <h4 class="reservation-group-title mb-1">
                    {{ $section['title'] }}
                </h4>

                <p class="text-muted mb-0">
                    {{ $section["description"] }}
                </p>
            </div>

            @if ($section['rows']->isEmpty())
                <div class="alert alert-warning mb-0">
                    {{ $section["empty"] }}
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Jenis</th>
                                <th>Pelanggan</th>
                                <th>Jadwal</th>
                                <th>Meja</th>
                                <th>Menu</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($section['rows'] as $reservation)
                                @php
                                    $tableNames = $reservation->restaurantTables
                                        ->map(fn ($table) => $table->displayName())
                                        ->implode(', ');

                                    $menuSummary = $reservation->items
                                        ->map(
                                            fn ($item) =>
                                                $item->menu_name
                                                . ' x'
                                                . $item->quantity
                                        )
                                        ->implode(', ');

                                    $isToday = $reservation->reservation_date
                                        ->isSameDay(
                                            now('Asia/Jakarta')
                                        );
                                @endphp

                                <tr class="{{ $isToday ? 'table-warning' : '' }}">
                                    <td>
                                        <strong>
                                            {{ $reservation->reservation_code }}
                                        </strong>

                                        @if ($isToday)
                                            <br>

                                            <span class="badge bg-warning text-dark mt-1">
                                                Hari Ini
                                            </span>
                                        @endif
                                    </td>

                                    <td>
                                        @if ($reservation->isWalkIn())
                                            <span class="badge bg-primary">
                                                Walk-In
                                            </span>
                                        @else
                                            <span class="badge bg-secondary">
                                                Reservasi
                                            </span>
                                        @endif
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
                                        {{ $reservation->reservation_date->format('d/m/Y') }}

                                        <br>

                                        <strong>
                                            {{ substr((string) $reservation->reservation_time, 0, 5) }}
                                            WIB
                                        </strong>
                                    </td>

                                    <td>
                                        {{ $tableNames ?: '-' }}
                                    </td>

                                    <td>
                                        <small>
                                            {{ $menuSummary ?: '-' }}
                                        </small>
                                    </td>

                                    <td>
                                        <strong>
                                            {{ $reservation->formattedTotalAmount() }}
                                        </strong>
                                    </td>

                                    <td>
                                        @if ($reservation->isCompleted())
                                            <span class="badge bg-success">
                                                Lunas
                                            </span>
                                        @elseif ((float) $reservation->paid_amount > 0)
                                            <span class="badge bg-warning text-dark">
                                                DP
                                            </span>
                                        @else
                                            <span class="badge bg-secondary">
                                                Bayar di Kasir
                                            </span>
                                        @endif

                                        <br>

                                        <small class="text-muted">
                                            {{ $reservation->statusLabel() }}
                                        </small>
                                    </td>

                                    <td class="text-end">
                                        <div class="d-flex flex-wrap justify-content-end gap-2">
                                            <a
                                                href="{{ route('kasir.reservasi.detail', $reservation) }}"
                                                class="btn btn-sm btn-myci-outline"
                                            >
                                                Lihat Detail
                                            </a>

                                            {{-- Walk-In tidak punya nomor WhatsApp pelanggan --}}
                                            @unless ($reservation->isWalkIn())
                                                <a
                                                    href="{{ $reservation->whatsAppReceiptUrl() }}"
                                                    target="_blank"
                                                    class="btn btn-sm btn-myci-outline"
                                                >
                                                    Kirim Struk
                                                </a>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        @endforeach

    </div>
</section>

@endsection