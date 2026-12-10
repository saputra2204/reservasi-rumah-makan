@extends('layouts.utama')

@section('title', 'Pembayaran Reservasi MYCI')
@section('meta_description', 'Selesaikan pembayaran reservasi MYCI melalui Midtrans.')

@section('content')

<style>
    .pay-card {
        background: #fff;
        border: 1px solid #eadfd6;
        border-radius: 24px;
        box-shadow: 0 18px 45px rgba(0, 0, 0, .08);
    }

    .pay-timer {
        display: inline-block;
        padding: 12px 24px;
        border-radius: 14px;
        background: #fff3cd;
        color: #7a4c00;
        font-size: 1.7rem;
        font-weight: 800;
    }

    .pay-total {
        padding: 18px;
        border-radius: 16px;
        background: #f8f9fa;
        font-size: 1.6rem;
        font-weight: 800;
    }

    .pay-icon {
        width: 80px;
        height: 80px;
        margin: 0 auto 20px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        font-size: 2.2rem;
    }
</style>

<section class="section-padding reservation-section">

    <div
        id="paymentApp"
        class="d-none"
        data-status="{{ $reservation->status }}"
        data-payment-pending="{{ $payment?->isPending() ? 'true' : 'false' }}"
        data-snap-token="{{ $snapToken }}"
        data-sync-url="{{ $paymentSyncUrl }}"
        data-status-url="{{ $paymentStatusUrl }}"
        data-reservation-url="{{ route('reservasi') }}"
        data-csrf="{{ csrf_token() }}"
    ></div>

    <div class="container">

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                {{ $errors->first() }}
            </div>
        @endif

        @if ($reservation->isPendingPayment())

            <div class="text-center mb-5">
                <span class="hero-badge mb-3">
                    <i class="bi bi-credit-card"></i>
                    Pembayaran Reservasi
                </span>

                <h1 class="section-title">
                    Selesaikan Pembayaran
                </h1>

                <p class="section-subtitle">
                    Meja ditahan selama
                    {{ $reservation->payment_timeout_minutes_snapshot }} menit
                    sampai pembayaran berhasil.
                </p>
            </div>

            <div class="row g-4 align-items-start">

                <div class="col-lg-8">
                    <div class="pay-card p-4 p-lg-5">

                        <div class="text-center mb-4">
                            <p class="text-muted mb-2">
                                Sisa waktu pembayaran
                            </p>

                            <div
                                id="paymentCountdown"
                                class="pay-timer"
                                data-expires-at="{{ ($payment?->expires_at ?? $reservation->payment_expires_at)?->toIso8601String() }}"
                            >
                                {{ $reservation->payment_timeout_minutes_snapshot }}:00
                            </div>

                            <p class="text-muted mt-2 mb-0">
                                Batas:

                                {{ ($payment?->expires_at ?? $reservation->payment_expires_at)
                                    ?->timezone('Asia/Jakarta')
                                    ->format('d/m/Y H:i') }}

                                WIB
                            </p>
                        </div>

                        @if ($paymentError)
                            <div class="alert alert-danger">
                                {{ $paymentError }}
                            </div>
                        @endif

                        <div class="pay-total d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">

                            <div>
                                <small class="d-block text-muted">
                                    {{ $payment?->typeLabel() ?? 'Total pembayaran' }}
                                </small>

                                {{ $payment?->formattedAmount() ?? $reservation->formattedTotalAmount() }}
                            </div>

                            <button
                                id="payButton"
                                type="button"
                                class="btn btn-myci-primary btn-lg"
                                {{ blank($snapToken) || blank($midtransClientKey) ? 'disabled' : '' }}
                            >
                                Bayar Sekarang
                            </button>

                        </div>

                        <div class="alert alert-warning mt-4 mb-0">
                            Jika tidak dilakukan pembayaran dalam
                            {{ $reservation->payment_timeout_minutes_snapshot }} menit,
                            reservasi akan kedaluwarsa dan meja kembali tersedia.
                        </div>

                    </div>
                </div>

                <div class="col-lg-4">

                    <div class="reservation-side-card mb-4">
                        <h4 class="reservation-group-title">
                            Detail Reservasi
                        </h4>

                        <ul class="reservation-summary-list">
                            <li>
                                <span>Kode</span>
                                <strong>
                                    {{ $reservation->reservation_code }}
                                </strong>
                            </li>

                            <li>
                                <span>Nama</span>
                                <strong>
                                    {{ $reservation->customer_name }}
                                </strong>
                            </li>

                            <li>
                                <span>Tanggal</span>
                                <strong>
                                    {{ $reservation->reservation_date->format('d/m/Y') }}
                                </strong>
                            </li>

                            <li>
                                <span>Jam</span>
                                <strong>
                                    {{ substr((string) $reservation->reservation_time, 0, 5) }}
                                </strong>
                            </li>

                            <li>
                                <span>Tamu</span>
                                <strong>
                                    {{ $reservation->guest_count }} orang
                                </strong>
                            </li>
                        </ul>
                    </div>

                    <div class="reservation-side-card">
                        <h4 class="reservation-group-title">
                            Pesanan
                        </h4>

                        <ul class="reservation-summary-list">

                            @foreach ($reservation->items as $item)
                                <li>
                                    <span>
                                        {{ $item->menu_name }}
                                        ×
                                        {{ $item->quantity }}
                                    </span>

                                    <strong>
                                        {{ $item->formattedSubtotal() }}
                                    </strong>
                                </li>
                            @endforeach

                            <li>
                                <span>Total</span>
                                <strong>
                                    {{ $reservation->formattedTotalAmount() }}
                                </strong>
                            </li>

                            <li>
                                <span>Pilihan pembayaran</span>
                                <strong>
                                    {{ $reservation->initialPaymentLabel() }}
                                </strong>
                            </li>

                        </ul>
                    </div>

                </div>
            </div>

        @elseif ($reservation->isAccepted())

            <div
                class="pay-card p-5 text-center mx-auto"
                style="max-width: 760px;"
            >
                <div class="pay-icon bg-success-subtle text-success">
                    <i class="bi bi-check-lg"></i>
                </div>

                <h1 class="section-title">
                    {{ $payment ? 'Selesaikan Pelunasan' : 'DP Berhasil' }}
                </h1>

                <p>
                    Reservasi telah dikonfirmasi. Pelunasan dapat dilakukan
                    melalui Midtrans atau Kasir MYCI.
                </p>

                <ul class="reservation-summary-list text-start my-4">
                    <li>
                        <span>Sudah dibayar</span>
                        <strong>
                            Rp {{ number_format((float) $reservation->paid_amount, 0, ',', '.') }}
                        </strong>
                    </li>

                    <li>
                        <span>Sisa pembayaran</span>
                        <strong>
                            {{ $reservation->formattedRemainingAmount() }}
                        </strong>
                    </li>
                </ul>

                @include('publi.rincian-reservasi')

                @if ($payment)
                    <div class="text-center mb-4">
                        <p class="text-muted mb-2">
                            Sisa waktu pelunasan
                        </p>

                        <div
                            id="paymentCountdown"
                            class="pay-timer"
                            data-expires-at="{{ $payment->expires_at?->toIso8601String() }}"
                        >
                            {{ $reservation->payment_timeout_minutes_snapshot }}:00
                        </div>

                        <p class="text-muted mt-2 mb-0">
                            Batas:
                            {{ $payment->expires_at
                                ?->timezone('Asia/Jakarta')
                                ->format('d/m/Y H:i') }} WIB
                        </p>
                    </div>

                    @if ($paymentError)
                        <div class="alert alert-danger text-start">
                            {{ $paymentError }}
                        </div>
                    @endif

                    <div class="pay-total d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 text-start">
                        <div>
                            <small class="d-block text-muted">
                                Pelunasan Midtrans
                            </small>

                            {{ $payment->formattedAmount() }}
                        </div>

                        <button
                            id="payButton"
                            type="button"
                            class="btn btn-myci-primary btn-lg"
                            {{ blank($snapToken) || blank($midtransClientKey) ? 'disabled' : '' }}
                        >
                            Bayar Sisa Sekarang
                        </button>
                    </div>

                    <div class="alert alert-info text-start mt-4 mb-0">
                        Jika waktu habis, reservasi tetap dikonfirmasi dan
                        pelunasan dapat dicoba kembali.
                    </div>
                @else
                    <div class="d-flex flex-column flex-md-row justify-content-center gap-3 mt-4">
                        <form
                            method="POST"
                            action="{{ $settlementCreateUrl }}"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="btn btn-myci-primary"
                            >
                                Bayar Sisa via Midtrans
                            </button>
                        </form>

                        <a
                            href="{{ route('home') }}"
                            class="btn btn-myci-outline"
                        >
                            Bayar Nanti / di Kasir
                        </a>
                    </div>
                @endif
            </div>

        @elseif ($reservation->isCompleted())

            <div
                class="pay-card p-5 text-center mx-auto"
                style="max-width: 760px;"
            >
                <div class="pay-icon bg-success-subtle text-success">
                    <i class="bi bi-check-lg"></i>
                </div>

                <h1 class="section-title">
                    Pembayaran Lunas Berhasil
                </h1>

                <p>
                    Reservasi telah dibayar lunas.
                </p>

                @include('publik.rincian-reservasi')

                <div class="pay-total my-4">
                    {{ $reservation->reservation_code }}
                </div>

                <a
                    href="{{ route('home') }}"
                    class="btn btn-myci-primary"
                >
                    Kembali ke Beranda
                </a>
            </div>

        @elseif ($reservation->isCancelled())

            <div
                class="pay-card p-5 text-center mx-auto"
                style="max-width: 760px;"
            >
                <div class="pay-icon bg-danger-subtle text-danger">
                    <i class="bi bi-x-lg"></i>
                </div>

                <h1 class="section-title">
                    Reservasi Dibatalkan
                </h1>

                <p>
                    Meja telah dilepas. Pengembalian dana mengikuti metode
                    pembayaran yang digunakan.
                </p>

                @if ($reservation->paymentRefunds->isEmpty())
                    <div class="alert alert-secondary my-4">
                        Tidak ada pembayaran yang perlu dikembalikan.
                    </div>
                @else
                    <ul class="reservation-summary-list text-start my-4">
                        @foreach ($reservation->paymentRefunds as $refund)
                            <li>
                                <span>
                                    {{ $refund->payment->typeLabel() }}
                                    <br>
                                    <small>{{ $refund->channelLabel() }}</small>
                                </span>

                                <strong>
                                    {{ $refund->formattedAmount() }}
                                    <br>
                                    <small>{{ $refund->statusLabel() }}</small>
                                </strong>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <a
                    href="{{ route('home') }}"
                    class="btn btn-myci-primary"
                >
                    Kembali ke Beranda
                </a>
            </div>

        @elseif ($reservation->isExpired())

            <div
                class="pay-card p-5 text-center mx-auto"
                style="max-width: 760px;"
            >
                <div class="pay-icon bg-danger-subtle text-danger">
                    <i class="bi bi-hourglass-bottom"></i>
                </div>

                <h1 class="section-title">
                    Waktu Pembayaran Habis
                </h1>

                <p>
                    Reservasi kedaluwarsa dan meja sudah tersedia kembali.
                </p>

                <p>
                    Kembali ke halaman reservasi dalam

                    <strong id="redirectCountdown">
                        5
                    </strong>

                    detik.
                </p>

                <a
                    href="{{ route('reservasi') }}"
                    class="btn btn-myci-primary"
                >
                    Buat Reservasi Kembali
                </a>
            </div>

        @else

            <div
                class="pay-card p-5 text-center mx-auto"
                style="max-width: 760px;"
            >
                <h1 class="section-title">
                    {{ $reservation->statusLabel() }}
                </h1>

                <a
                    href="{{ route('home') }}"
                    class="btn btn-myci-primary"
                >
                    Kembali ke Beranda
                </a>
            </div>

        @endif

    </div>
</section>

@endsection

@push('scripts')

@if (
    $payment?->isPending()
    && filled($snapToken)
    && filled($midtransClientKey)
)
    <script
        src="{{ $snapJsUrl }}"
        data-client-key="{{ $midtransClientKey }}"
    ></script>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const app = document.getElementById('paymentApp');

    if (!app) {
        return;
    }

    const status = app.dataset.status;
    const paymentPending =
        app.dataset.paymentPending === 'true';
    const reservationUrl = app.dataset.reservationUrl;

    async function checkStatus(sync = false) {
        try {
            const response = await fetch(
                sync
                    ? app.dataset.syncUrl
                    : app.dataset.statusUrl,
                {
                    method: sync ? 'POST' : 'GET',

                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': app.dataset.csrf
                    },

                    cache: 'no-store'
                }
            );

            if (!response.ok) {
                return;
            }

            const data = await response.json();

            if (data.reservation_status === 'expired') {
                window.location.href = reservationUrl;

                return;
            }

            if (
                data.reservation_status === 'completed'
                || (
                    data.payment_status
                    && data.payment_status !== 'pending'
                )
            ) {
                window.location.reload();
            }
        } catch (error) {
            console.error(
                'Gagal memeriksa pembayaran.',
                error
            );
        }
    }

    if (paymentPending) {
        const payButton =
            document.getElementById('payButton');

        const timer =
            document.getElementById('paymentCountdown');

        if (
            payButton
            && app.dataset.snapToken
            && window.snap
        ) {
            payButton.addEventListener(
                'click',
                function () {
                    window.snap.pay(
                        app.dataset.snapToken,
                        {
                            onSuccess: function () {
                                checkStatus(true);
                            },

                            onPending: function () {
                                checkStatus(true);
                            },

                            onError: function () {
                                checkStatus();
                            }
                        }
                    );
                }
            );
        }

        if (timer) {
            const expiresAt = new Date(
                timer.dataset.expiresAt
            ).getTime();

            const interval = setInterval(
                function () {
                    const secondsLeft = Math.max(
                        0,
                        Math.floor(
                            (
                                expiresAt
                                - Date.now()
                            ) / 1000
                        )
                    );

                    const minutes = Math.floor(
                        secondsLeft / 60
                    );

                    const seconds =
                        secondsLeft % 60;

                    timer.textContent =
                        String(minutes).padStart(2, '0')
                        + ':'
                        + String(seconds).padStart(2, '0');

                    if (secondsLeft === 0) {
                        clearInterval(interval);
                        checkStatus();
                    }
                },
                1000
            );
        }

        setInterval(
            function () {
                checkStatus();
            },
            10000
        );
    }

    if (status === 'expired') {
        let seconds = 5;

        const element =
            document.getElementById(
                'redirectCountdown'
            );

        const interval = setInterval(
            function () {
                seconds--;

                if (element) {
                    element.textContent =
                        seconds;
                }

                if (seconds <= 0) {
                    clearInterval(interval);

                    window.location.href =
                        reservationUrl;
                }
            },
            1000
        );
    }
});
</script>

@endpush
