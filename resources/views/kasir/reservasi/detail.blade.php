@extends('layouts.utama')

@section('title', 'Detail Reservasi Kasir MYCI')
@section('meta_description', 'Detail reservasi internal Kasir MYCI Kedai Receh.')

@section('content')

@php
$statusLabel = match ($reservation->status) {
'accepted' => 'Aktif',
'completed' => 'Selesai',
'cancelled' => 'Dibatalkan',
default => ucfirst($reservation->status),
};

$statusClass = match ($reservation->status) {
'accepted' => 'bg-warning text-dark',
'completed' => 'bg-success',
'cancelled' => 'bg-danger',
default => 'bg-secondary',
};
@endphp

<section class="section-padding reservation-section">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <span class="hero-badge mb-3">
                    <i class="bi bi-receipt"></i>
                    Detail Reservasi Kasir
                </span>

                <h1 class="section-title mb-2">
                    {{ $reservation->reservation_code }}
                </h1>

                <p class="text-muted mb-0">
                    Halaman internal untuk memeriksa detail reservasi pelanggan.
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('kasir.reservasi.struk', $reservation) }}" target="_blank" class="btn btn-myci-primary">
                    Cetak Struk
                </a>

                <a href="{{ route('kasir.dashboard') }}" class="btn btn-myci-outline">
                    Kembali ke Dashboard
                </a>
            </div>
        </div>

        @if (session('success'))

        <div class="alert alert-success mb-4">
            {{ session('success') }}
        </div>
        @endif

        @if ($errors->any())
        <div class="alert alert-danger mb-4">
            <strong>Proses gagal.</strong>

            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                <div class="reservation-form-card mb-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
                        <div>
                            <h4 class="reservation-group-title mb-1">
                                Informasi Pelanggan
                            </h4>

                            <p class="text-muted mb-0">
                                Data utama reservasi pelanggan.
                            </p>
                        </div>

                        <span class="badge {{ $statusClass }}">
                            {{ $statusLabel }}
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table align-middle">
                            <tbody>
                                <tr>
                                    <th style="width: 220px;">Kode Reservasi</th>
                                    <td>
                                        <strong>{{ $reservation->reservation_code }}</strong>
                                    </td>
                                </tr>

                                <tr>
                                    <th>Nama Pelanggan</th>
                                    <td>{{ $reservation->customer_name }}</td>
                                </tr>

                                <tr>
                                    <th>Nomor Telepon</th>
                                    <td>
                                        @if ($reservation->isWalkIn())
                                            -
                                        @else
                                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $reservation->customer_phone) }}" target="_blank">
                                                {{ $reservation->customer_phone }}
                                            </a>
                                        @endif
                                    </td>
                                </tr>

                                <tr>
                                    <th>Tanggal Reservasi</th>
                                    <td>{{ $reservation->reservation_date->format('d/m/Y') }}</td>
                                </tr>

                                <tr>
                                    <th>Jam Reservasi</th>
                                    <td>{{ \Illuminate\Support\Str::of($reservation->reservation_time)->substr(0, 5) }}</td>
                                </tr>

                                <tr>
                                    <th>Jumlah Tamu</th>
                                    <td>{{ $reservation->guest_count ?? '-' }}</td>
                                </tr>

                                <tr>
                                    <th>Status</th>
                                    <td>
                                        <span class="badge {{ $statusClass }}">
                                            {{ $statusLabel }}
                                        </span>
                                    </td>
                                </tr>

                                <tr>
                                    <th>Catatan</th>
                                    <td>{{ $reservation->notes ?: '-' }}</td>
                                </tr>

                                @if ($reservation->isCancelled())
                                <tr>
                                    <th>Dibatalkan Pada</th>
                                    <td>{{ $reservation->cancelled_at ? $reservation->cancelled_at->format('d/m/Y H:i') : '-' }}</td>
                                </tr>

                                <tr>
                                    <th>Dibatalkan Oleh</th>
                                    <td>{{ $reservation->cancelledBy?->name ?? '-' }}</td>
                                </tr>

                                <tr>
                                    <th>Alasan Pembatalan</th>
                                    <td>{{ $reservation->cancellation_reason ?: '-' }}</td>
                                </tr>

                                <tr>
                                    <th>WhatsApp Diverifikasi</th>
                                    <td>
                                        {{ $reservation->cancellation_wa_confirmed_at
                                            ?->format('d/m/Y H:i') ?? '-' }}
                                        WIB
                                    </td>
                                </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="reservation-form-card mb-4">
                    <h4 class="reservation-group-title mb-3">
                        Meja Dipilih
                    </h4>

                    @if ($reservation->restaurantTables->isEmpty())
                    <div class="alert alert-warning mb-0">
                        Tidak ada data meja pada reservasi ini.
                    </div>
                    @else
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($reservation->restaurantTables as $table)
                        <span class="badge bg-light text-dark border">
                            {{ $table->displayName() }} - Kapasitas {{ $table->capacity }} orang
                        </span>
                        @endforeach
                    </div>
                    @endif
                </div>

                <div class="reservation-form-card">
                    <h4 class="reservation-group-title mb-3">
                        Menu Dipesan
                    </h4>

                    @if ($reservation->items->isEmpty())
                    <div class="alert alert-warning mb-0">
                        Tidak ada item menu pada reservasi ini.
                    </div>
                    @else
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Menu</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Harga</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($reservation->items as $item)
                                <tr>
                                    <td>
                                        <strong>{{ $item->menu_name }}</strong>
                                        @if ($item->notes)
                                            <br>
                                            <small class="text-muted">Catatan: {{ $item->notes }}</small>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        {{ $item->quantity }}
                                    </td>

                                    <td class="text-end">
                                        {{ $item->formattedUnitPrice() }}
                                    </td>

                                    <td class="text-end">
                                        {{ $item->formattedSubtotal() }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>

            <div class="col-lg-4">
                <div class="reservation-side-card mb-4">
                    <span class="reservation-status-badge mb-3">
                        <i class="bi bi-cash-coin"></i>
                        Ringkasan Pembayaran
                    </span>

                    <ul class="reservation-summary-list">
                        <li>
                            <span>Subtotal</span>
                            <strong>Rp {{ number_format((float) $reservation->subtotal_amount, 0, ',', '.') }}</strong>
                        </li>

                        <li>
                            <span>Promo</span>
                            <strong>Rp {{ number_format((float) $reservation->promo_amount, 0, ',', '.') }}</strong>
                        </li>

                        <li>
                            <span>Total</span>
                            <strong>Rp {{ number_format((float) $reservation->total_amount, 0, ',', '.') }}</strong>
                        </li>

                        <li>
                            <span>Dibayar</span>
                            <strong>Rp {{ number_format((float) $reservation->paid_amount, 0, ',', '.') }}</strong>
                        </li>

                        <li>
                            <span>Sisa Bayar</span>
                            <strong>Rp {{ number_format((float) $reservation->remaining_amount, 0, ',', '.') }}</strong>
                        </li>
                    </ul>
                </div>

                <div class="reservation-side-card mb-4">
                    <span class="reservation-status-badge mb-3">
                        <i class="bi bi-credit-card"></i>
                        Riwayat Pembayaran
                    </span>

                    @if ($reservation->payments->isEmpty())
                    <div class="alert alert-light border mb-0">
                        Belum ada pembayaran tercatat.
                    </div>
                    @else
                    <ul class="reservation-summary-list">
                        @foreach ($reservation->payments as $payment)
                        <li>
                            <span>
                                {{ strtoupper($payment->payment_type) }}
                                <br>
                                <small>{{ $payment->payment_method ?: $payment->payment_provider ?: '-' }}</small>
                            </span>

                            <strong>
                                Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}
                                <br>
                                <small>{{ strtoupper($payment->status) }}</small>
                            </strong>
                        </li>
                        @endforeach
                    </ul>
                    @endif
                </div>

                @if ($reservation->paymentRefunds->isNotEmpty())
                <div class="reservation-side-card mb-4">
                    <span class="reservation-status-badge mb-3">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        Status Refund
                    </span>

                    @foreach ($reservation->paymentRefunds as $refund)
                    <div class="border rounded-3 p-3 mb-3">
                        <div class="d-flex justify-content-between gap-3 mb-2">
                            <div>
                                <strong>{{ $refund->payment->typeLabel() }}</strong>
                                <br>
                                <small class="text-muted">
                                    {{ $refund->channelLabel() }}
                                </small>
                            </div>

                            <div class="text-end">
                                <strong>{{ $refund->formattedAmount() }}</strong>
                                <br>
                                <small>{{ $refund->statusLabel() }}</small>
                            </div>
                        </div>

                        @if ($refund->last_error)
                        <div class="alert alert-warning py-2 small">
                            @if ($refund->isManual())
                                Refund otomatis tidak tersedia. Verifikasi transaksi
                                di Dashboard Midtrans sebelum mengembalikan secara manual.
                            @else
                                Proses refund Midtrans sementara terkendala dan akan
                                dicoba kembali secara otomatis.
                            @endif
                        </div>
                        @endif

                        @if ($refund->isPending() && $refund->isManual())
                        <form
                            action="{{ route('kasir.refund.selesai', [$reservation, $refund]) }}"
                            method="POST"
                            onsubmit="return confirm('Pastikan uang benar-benar sudah dikembalikan kepada pelanggan.');">
                            @csrf

                            <div class="form-check mb-3">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    value="1"
                                    id="manual_refund_confirmed_{{ $refund->id }}"
                                    name="manual_refund_confirmed"
                                    required>

                                <label
                                    class="form-check-label small"
                                    for="manual_refund_confirmed_{{ $refund->id }}">
                                    Uang sudah dikembalikan kepada pelanggan.
                                </label>
                            </div>

                            <button type="submit" class="btn btn-sm btn-outline-success w-100">
                                Konfirmasi Refund Selesai
                            </button>
                        </form>
                        @endif

                        @if ($refund->isCompleted())
                        <small class="text-success">
                            Selesai {{ $refund->completed_at?->format('d/m/Y H:i') }} WIB
                            @if ($refund->confirmedBy)
                                oleh {{ $refund->confirmedBy->name }}
                            @endif
                        </small>
                        @endif
                    </div>
                    @endforeach
                </div>
                @endif

                <div class="reservation-side-card">
                    <span class="reservation-status-badge mb-3">
                        <i class="bi bi-tools"></i>
                        Aksi Kasir
                    </span>

                    @if ($reservation->isAccepted() && $reservation->hasRemainingPayment())
                    <form
                        action="{{ route('kasir.reservasi.pelunasan', $reservation) }}"
                        method="POST"
                        class="mb-4"
                        onsubmit="return confirm('Proses pelunasan reservasi ini? Status akan berubah menjadi selesai.');">
                        @csrf

                        <h6 class="fw-bold mb-3" style="color: var(--myci-brown);">
                            Proses Pelunasan
                        </h6>

                        <div class="mb-3">
                            <label for="payment_method" class="form-label">
                                Metode Pembayaran
                            </label>

                            <select
                                id="payment_method"
                                name="payment_method"
                                class="form-select"
                                required>
                                <option value="">Pilih metode pembayaran</option>
                                <option value="cash" {{ old('payment_method') === 'cash' ? 'selected' : '' }}>Cash</option>
                                <option value="transfer" {{ old('payment_method') === 'transfer' ? 'selected' : '' }}>Transfer</option>
                                <option value="qris" {{ old('payment_method') === 'qris' ? 'selected' : '' }}>QRIS</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="promo_id" class="form-label">
                                Promo
                            </label>

                            <select
                                id="promo_id"
                                name="promo_id"
                                class="form-select">
                                <option value="">Tanpa promo</option>

                                @foreach ($promos as $promo)
                                <option value="{{ $promo->id }}" {{ (string) old('promo_id') === (string) $promo->id ? 'selected' : '' }}>
                                    {{ $promo->name }} - {{ $promo->formattedValue() }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="btn btn-myci-primary w-100">
                            Proses Pelunasan
                        </button>
                    </form>

                    <hr class="my-4">
                    @endif

                    @if (($reservation->isAccepted() || $reservation->isCompleted()) && ! $reservation->isWalkIn())
                    @if ($cancellationAllowed)
                    <form
                        action="{{ route('kasir.reservasi.batalkan', $reservation) }}"
                        method="POST"
                        onsubmit="return confirm('Yakin ingin membatalkan reservasi ini? Meja akan dikembalikan menjadi tersedia.');">
                        @csrf

                        <h6 class="fw-bold mb-3" style="color: var(--myci-brown);">
                            Batalkan Reservasi
                        </h6>

                        <div class="mb-3">
                            <label for="cancellation_reason" class="form-label">
                                Alasan Pembatalan
                            </label>

                            <textarea
                                id="cancellation_reason"
                                name="cancellation_reason"
                                class="form-control"
                                rows="3"
                                required>{{ old('cancellation_reason') }}</textarea>
                        </div>

                        <div class="alert alert-info small">
                            Pembatalan tersedia sampai
                            <strong>{{ $cancellationCutoffAt->format('d/m/Y H:i') }} WIB</strong>.
                            Seluruh pembayaran yang berhasil akan dibuatkan refund.
                        </div>

                        <div class="form-check mb-3">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                value="1"
                                id="whatsapp_confirmed"
                                name="whatsapp_confirmed"
                                required>

                            <label class="form-check-label" for="whatsapp_confirmed">
                                Saya sudah memverifikasi percakapan WhatsApp pelanggan.
                            </label>
                        </div>

                        <button type="submit" class="btn btn-outline-danger w-100">
                            Batalkan Reservasi
                        </button>
                    </form>
                    @else
                    <div class="alert alert-warning mb-0">
                        Batas pembatalan telah lewat sejak
                        {{ $cancellationCutoffAt->format('d/m/Y H:i') }} WIB.
                    </div>
                    @endif
                    @elseif ($reservation->isCancelled())
                    <div class="alert alert-danger mb-0">
                        Reservasi sudah dibatalkan dan meja telah dilepas.
                    </div>
                    @elseif (! $reservation->isWalkIn())
                    <div class="alert alert-secondary mb-0">
                        Aksi kasir tidak tersedia untuk status ini.
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
