@extends('layouts.app')

@section('title', 'Pengaturan Pembayaran Admin MYCI')
@section('meta_description', 'Halaman Admin untuk mengatur kebijakan pembayaran dan pembatalan reservasi MYCI.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card">
            <div class="mb-4">
                <span class="hero-badge mb-3">
                    <i class="bi bi-gear"></i>
                    DP & Pembayaran
                </span>

                <h1 class="section-title mb-2">
                    Kebijakan Pembayaran
                </h1>

                <p class="text-muted mb-0">
                    Atur DP, batas pembayaran, dan batas waktu pembatalan reservasi.
                </p>
            </div>

            @if (session('success'))
            <div class="alert alert-success mb-4">
                {{ session('success') }}
            </div>
            @endif

            @if ($errors->any())
            <div class="alert alert-danger mb-4">
                <strong>Data belum valid.</strong>

                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <form action="{{ route('admin.settings.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="dp_percentage" class="form-label">
                            Persentase DP
                        </label>

                        <div class="input-group">
                            <input
                                type="number"
                                id="dp_percentage"
                                name="dp_percentage"
                                class="form-control"
                                min="1"
                                max="100"
                                step="1"
                                required
                                value="{{ old('dp_percentage', $setting->dp_percentage) }}">

                            <span class="input-group-text">%</span>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="minimum_dp_amount" class="form-label">
                            Minimum DP
                        </label>

                        <div class="input-group">
                            <span class="input-group-text">Rp</span>

                            <input
                                type="number"
                                id="minimum_dp_amount"
                                name="minimum_dp_amount"
                                class="form-control"
                                min="0"
                                step="1"
                                required
                                value="{{ old('minimum_dp_amount', (float) $setting->minimum_dp_amount) }}">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="payment_timeout_minutes" class="form-label">
                            Batas Pembayaran
                        </label>

                        <div class="input-group">
                            <input
                                type="number"
                                id="payment_timeout_minutes"
                                name="payment_timeout_minutes"
                                class="form-control"
                                min="1"
                                max="1440"
                                step="1"
                                required
                                value="{{ old('payment_timeout_minutes', $setting->payment_timeout_minutes) }}">

                            <span class="input-group-text">menit</span>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="cancellation_cutoff_hours" class="form-label">
                            Batas Pembatalan
                        </label>

                        <div class="input-group">
                            <input
                                type="number"
                                id="cancellation_cutoff_hours"
                                name="cancellation_cutoff_hours"
                                class="form-control"
                                min="0"
                                max="720"
                                step="1"
                                required
                                value="{{ old('cancellation_cutoff_hours', $setting->cancellation_cutoff_hours) }}">

                            <span class="input-group-text">jam sebelum jadwal</span>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-myci-primary">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>

        <div class="reservation-form-card mt-4">
            <div class="mb-4">
                <span class="hero-badge mb-3">
                    <i class="bi bi-card-image"></i>
                    Daftar Menu
                </span>

                <h2 class="section-title mb-2">
                    Gambar Daftar Menu
                </h2>

                <p class="text-muted mb-0">
                    Gambar ini tampil di halaman Menu pelanggan. Unggah gambar baru
                    untuk menggantikan yang lama (JPG, PNG, atau WEBP, maksimal 5 MB).
                </p>
            </div>

            <form
                action="{{ route('admin.settings.menu-list') }}"
                method="POST"
                enctype="multipart/form-data">
                @csrf

                <div class="row g-4">
                    @foreach (['makanan' => 'Daftar Menu Makanan', 'minuman' => 'Daftar Menu Minuman'] as $kind => $label)
                        @php
                            $currentImage = \App\Models\RestaurantSetting::menuListImage($kind);
                        @endphp

                        <div class="col-md-6">
                            <label for="{{ $kind }}" class="form-label fw-bold">
                                {{ $label }}
                            </label>

                            @if ($currentImage)
                                <a href="{{ $currentImage }}" target="_blank">
                                    <img
                                        src="{{ $currentImage }}"
                                        alt="{{ $label }}"
                                        class="img-fluid rounded border mb-2">
                                </a>
                            @else
                                <p class="text-muted">Belum ada gambar.</p>
                            @endif

                            <input
                                type="file"
                                id="{{ $kind }}"
                                name="{{ $kind }}"
                                class="form-control"
                                accept="image/png,image/jpeg,image/webp">
                        </div>
                    @endforeach
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-myci-primary">
                        Unggah Gambar
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

@endsection