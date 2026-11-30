@extends('layouts.utama')

@section('title', 'Dashboard Admin MYCI')
@section('meta_description', 'Dashboard internal Admin MYCI Kedai Receh.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card">
            <div class="mb-4">
                <span class="hero-badge mb-3">
                    <i class="bi bi-speedometer2"></i>
                    Dashboard Admin
                </span>

                <h1 class="section-title mb-2">
                    Admin MYCI
                </h1>

                <p class="text-muted mb-0">
                    Anda masuk sebagai {{ auth()->user()->name }}.
                </p>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="reservation-disclaimer mb-0">
                        <strong>Transaksi Hari Ini</strong>
                        <br>
                        {{ $transactions->count() }} transaksi
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="reservation-disclaimer mb-0">
                        <strong>Pendapatan Hari Ini</strong>
                        <br>
                        Rp {{ number_format((float) $revenueToday, 0, ',', '.') }}
                    </div>
                </div>
            </div>

            <h4 class="reservation-group-title mb-1">Transaksi Hari Ini</h4>

            <p class="text-muted mb-3">
                Menampilkan reservasi dan pesanan Walk-In untuk tanggal hari ini.
            </p>

            @if ($transactions->isEmpty())
                <div class="alert alert-warning mb-0">
                    Belum ada transaksi hari ini.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Jenis</th>
                                <th>Pelanggan</th>
                                <th>Jam</th>
                                <th>Meja</th>
                                <th>Menu</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($transactions as $transaction)
                                <tr>
                                    <td><strong>{{ $transaction->reservation_code }}</strong></td>

                                    <td>
                                        @if ($transaction->isWalkIn())
                                            <span class="badge bg-primary">Walk-In</span>
                                        @else
                                            <span class="badge bg-secondary">Reservasi</span>
                                        @endif
                                    </td>

                                    <td>
                                        <strong>{{ $transaction->customer_name }}</strong>
                                        @unless ($transaction->isWalkIn())
                                            <br>
                                            <small class="text-muted">{{ $transaction->customer_phone }}</small>
                                        @endunless
                                    </td>

                                    <td>
                                        <strong>{{ substr((string) $transaction->reservation_time, 0, 5) }} WIB</strong>
                                    </td>

                                    <td>
                                        {{ $transaction->restaurantTables->map(fn ($table) => $table->displayName())->implode(', ') ?: '-' }}
                                    </td>

                                    <td>
                                        <small>
                                            {{ $transaction->items->map(fn ($item) => $item->menu_name . ' x' . $item->quantity)->implode(', ') ?: '-' }}
                                        </small>
                                    </td>

                                    <td>
                                        <strong>{{ $transaction->formattedTotalAmount() }}</strong>
                                    </td>

                                    <td>
                                        @if ($transaction->status === \App\Models\Reservation::STATUS_CANCELLED)
                                            <span class="badge bg-danger">Dibatalkan</span>
                                        @elseif ($transaction->isCompleted())
                                            <span class="badge bg-success">Lunas</span>
                                        @elseif ((float) $transaction->paid_amount > 0)
                                            <span class="badge bg-warning text-dark">DP</span>
                                        @else
                                            <span class="badge bg-secondary">Belum Bayar</span>
                                        @endif

                                        <br>
                                        <small class="text-muted">{{ $transaction->statusLabel() }}</small>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</section>

@endsection