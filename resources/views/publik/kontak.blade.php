@extends('layouts.utama')

@section('title', 'Kontak MYCI - Kedai Receh')
@section('meta_description', 'Hubungi MYCI Kedai Receh untuk informasi alamat, nomor telepon, WhatsApp, lokasi, dan reservasi.')

@section('content')

@php
$myciPhoneDisplay = '0823-3595-2330';
$myciWhatsappNumber = '6282335952330';
$myciAddress = 'Jl. Sriwijaya No.11, Paal Satu, Kec. Tj. Pandan, Kabupaten Belitung, Kepulauan Bangka Belitung 33411';;
$hariIniTutup = \App\Models\RestaurantSetting::isClosedOn(now('Asia/Jakarta')->toDateString());
$jamOperasional = \App\Models\RestaurantSetting::operatingHoursLabel();
@endphp

<section class="section-padding contact-section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="hero-badge mb-3">
                <i class="bi bi-telephone"></i>
                Kontak MYCI
            </span>

            <h1 class="section-title">
                Hubungi MYCI
            </h1>

            <p class="section-subtitle">
                Temukan lokasi MYCI, hubungi kasir melalui WhatsApp, atau lanjutkan ke halaman reservasi
                untuk memilih meja dan menu.
            </p>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-6 col-lg-3">
                <div class="contact-info-card">
                    <div class="contact-info-icon">
                        <i class="bi bi-geo-alt"></i>
                    </div>

                    <h5>Alamat Kedai</h5>

                    <p>
                        {{ $myciAddress }}
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="contact-info-card">
                    <div class="contact-info-icon">
                        <i class="bi bi-telephone"></i>
                    </div>

                    <h5>Nomor Telpon</h5>

                    <p>
                        {{ $myciPhoneDisplay }}
                    </p>
                </div>
            </div>

                        <div class="col-md-6 col-lg-3">
                <div class="contact-info-card">
                    <div class="contact-info-icon">
                        <i class="bi bi-whatsapp"></i>
                    </div>

                    <h5>WhatsApp MYCI</h5>

                    <p class="mb-4">
                        Hubungi MYCI melalui WhatsApp untuk informasi reservasi, ketersediaan meja,
                        dan konfirmasi layanan.
                    </p>

                    <a href="https://wa.me/{{ $myciWhatsappNumber }}" target="_blank" class="btn btn-myci-primary">
                        <i class="bi bi-whatsapp me-2"></i>
                        Chat WhatsApp
                    </a>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="contact-info-card">
                    <div class="contact-info-icon">
                        <i class="bi bi-clock"></i>
                    </div>

                    <h5>Jam Operasional</h5>

                    <p class="mb-2">
                        Setiap hari, {{ $jamOperasional }}
                    </p>

                    @if ($hariIniTutup)
                        <p class="mb-0 fw-bold text-danger">
                            Hari ini kedai tutup.
                        </p>
                    @else
                        <p class="mb-0 fw-bold text-success">
                            Hari ini kedai buka.
                        </p>
                    @endif
                </div>
            </div>
        </div>

        <div class="row g-4 align-items-stretch mb-5">
            <div class="col-lg-5">
                <div class="about-card h-100 d-flex flex-column justify-content-center">
                    <div>
                        <span class="hero-badge mb-3">
                            <i class="bi bi-shop"></i>
                            Lokasi Kedai
                        </span>
                    </div>

                    <h2 class="section-title mb-3">
                        Datang langsung ke MYCI.
                    </h2>

                    <p class="fw-bold mb-2">
                        <i class="bi bi-geo-alt me-2"></i>{{ $myciAddress }}
                    </p>

                    <p class="fw-bold mb-4">
                        <i class="bi bi-telephone me-2"></i>{{ $myciPhoneDisplay }}
                    </p>

                    <div>
                        <a href="{{ route('reservasi') }}" class="btn btn-myci-primary">
                            <i class="bi bi-calendar2-check me-2"></i>
                            Reservasi Sekarang
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="contact-map-wrapper h-100">
                    <iframe
                        src="https://www.google.com/maps?q=-2.7359355,107.644299&z=17&output=embed"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </div>
        </div>

        <div class="contact-cta-card">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <h2 class="mb-3">
                        Ingin makan di MYCI?
                    </h2>

                    <p class="mb-0">
                        Buat reservasi lebih awal, pilih meja yang tersedia, tentukan menu,
                        dan dapatkan nota reservasi yang jelas.
                    </p>
                </div>

                <div class="col-lg-4 text-lg-end">
                    <a href="{{ route('reservasi') }}" class="btn btn-light">
                        Reservasi Sekarang
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection