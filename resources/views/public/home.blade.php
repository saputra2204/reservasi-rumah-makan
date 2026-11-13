@extends('layouts.app')

@section('title', 'MYCI - Kedai Receh | Reservasi Rumah Makan')
@section('meta_description', 'MYCI adalah kedai receh dengan menu nasi ayam, nasi paru, dan sate taichan. Reservasi meja dan pemesanan menu dapat dilakukan langsung melalui website.')

@section('content')

@php
$myciPhoneDisplay = '0823-3595-2330';
$myciWhatsappNumber = '6282335952330';
@endphp

<section class="hero-myci">
    <div class="container">
        <div class="hero-content">
            <span class="hero-badge mb-4">
                <i class="bi bi-shop"></i>
                Kedai Receh • Est. 2019
            </span>

            <h1 class="mb-4">
                Makan Enak, Reservasi Lebih Mudah.
            </h1>

            <p class="lead mb-4">
                Pilih meja favoritmu, pesan menu sejak awal, dan nikmati pengalaman makan
                yang lebih nyaman di MYCI.
            </p>

            <div class="hero-actions mb-4">
                <a href="{{ route('reservasi') }}" class="btn btn-myci-primary">
                    <i class="bi bi-calendar2-check me-2"></i>
                    Reservasi Sekarang
                </a>

                <a href="{{ route('menu') }}" class="btn btn-myci-outline">
                    Lihat Menu
                    <i class="bi bi-arrow-right ms-2"></i>
                </a>
            </div>

            <div class="hero-service-list">
                <div class="hero-service-item">
                    <div class="hero-service-icon">
                        <i class="bi bi-grid-3x3-gap"></i>
                    </div>
                    <div>
                        <strong>Pilih Meja</strong>
                        <span>Tersedia</span>
                    </div>
                </div>

                <div class="hero-service-item">
                    <div class="hero-service-icon">
                        <i class="bi bi-basket"></i>
                    </div>
                    <div>
                        <strong>Pesan Menu</strong>
                        <span>Lebih Praktis</span>
                    </div>
                </div>

                <div class="hero-service-item">
                    <div class="hero-service-icon">
                        <i class="bi bi-receipt"></i>
                    </div>
                    <div>
                        <strong>Nota Reservasi</strong>
                        <span>Jelas & Rapi</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-padding">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <div class="about-logo-box">
                    <img src="{{ asset('assets/images/logo/myci-logo.png') }}" alt="Logo MYCI">
                </div>
            </div>

            <div class="col-lg-7">
                <div class="about-card">
                    <span class="hero-badge mb-3">
                        <i class="bi bi-cup-hot"></i>
                        Tentang MYCI
                    </span>

                    <h2 class="section-title mb-3">
                        Kedai receh dengan rasa yang tetap serius.
                    </h2>

                    <p class="mb-3">
                        MYCI hadir sebagai tempat makan sederhana, nyaman, dan ramah di kantong.
                        Konsep kedai receh digunakan untuk menampilkan pengalaman makan yang santai,
                        praktis, dan tetap berkualitas.
                    </p>

                    <p class="mb-4">
                        Melalui sistem reservasi online, pelanggan dapat memilih meja, memesan menu,
                        dan memperoleh nota reservasi secara jelas sebelum datang ke kedai.
                    </p>

                    <a href="{{ route('reservasi') }}" class="btn btn-myci-primary">
                        Buat Reservasi
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-padding bg-white">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title">Menu Favorite</h2>
            <p class="section-subtitle">
                Beberapa menu utama MYCI yang dapat dipilih pelanggan saat melakukan reservasi.
            </p>
        </div>

        <div class="row g-4">
            @forelse ($favoriteMenus as $menu)
                <div class="col-md-6 col-lg-4">
                    <div class="menu-card">
                        <div
                            class="menu-img"
                            @if ($menu->image)
                                style="background-image: url('{{ asset($menu->image) }}');"
                            @endif
                        ></div>

                        <div class="menu-card-body">
                            <h5>{{ $menu->name }}</h5>

                            <p class="text-muted">
                                {{ $menu->description }}
                            </p>

                            <div class="d-flex justify-content-between align-items-center">
                                <span class="menu-price">{{ $menu->formattedPrice() }}</span>
                                <span class="badge rounded-pill text-bg-light">Favorit</span>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted">
                    Belum ada menu favorit.
                </div>
            @endforelse
        </div>

        <div class="text-center mt-5">
            <a href="{{ route('menu') }}" class="btn btn-myci-outline">
                Lihat Semua Menu
            </a>
        </div>
    </div>
</section>

<section class="section-padding">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title">Kenapa Reservasi di MYCI?</h2>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-calendar2-check"></i>
                    </div>

                    <h5>Reservasi Praktis</h5>

                    <p class="text-muted mb-0">
                        Pelanggan dapat melakukan reservasi tanpa membuat akun terlebih dahulu.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-grid-3x3-gap"></i>
                    </div>

                    <h5>Pilih Meja</h5>

                    <p class="text-muted mb-0">
                        Sistem menampilkan meja yang tersedia dan mendukung pemilihan beberapa meja.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-basket"></i>
                    </div>

                    <h5>Pesan Menu</h5>

                    <p class="text-muted mb-0">
                        Menu dipilih sejak awal agar pesanan lebih jelas saat pelanggan datang.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-receipt"></i>
                    </div>

                    <h5>Nota Reservasi</h5>

                    <p class="text-muted mb-0">
                        Nota mencatat nama pelanggan, meja, daftar menu, DP, subtotal, dan total.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-padding bg-white">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title">Galeri MYCI</h2>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="gallery-item gallery-one">
                    <div class="gallery-placeholder">Suasana Kedai</div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="gallery-item gallery-two">
                    <div class="gallery-placeholder">Menu Favorit</div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="gallery-item gallery-three">
                    <div class="gallery-placeholder">Makan Bersama</div>
                </div>
            </div>
        </div>

        <div class="text-center mt-5">
            <a href="{{ route('galeri') }}" class="btn btn-myci-outline">
                Lihat Galeri
            </a>
        </div>
    </div>
</section>

<section class="section-padding">
    <div class="container">
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-5">
                <div class="about-card h-100">
                    <span class="hero-badge mb-3">
                        <i class="bi bi-geo-alt"></i>
                        Lokasi MYCI
                    </span>

                    <h2 class="section-title mb-3">
                        Datang langsung ke kedai.
                    </h2>

                    <p class="text-muted">
                        MYCI berlokasi di:
                    </p>

                    <p class="fs-5 fw-bold mb-3">
                        Jl. Pattimura, Air Saga, Kec. Tj. Pandan, Kabupaten Belitung, Kepulauan Bangka Belitung 33411
                    </p>

                    <p class="fs-6 fw-bold mb-4">
                        <i class="bi bi-telephone me-2"></i>{{ $myciPhoneDisplay }}
                    </p>

                    <a href="https://wa.me/{{ $myciWhatsappNumber }}" target="_blank" class="btn btn-myci-primary">
                        <i class="bi bi-whatsapp me-2"></i>
                        Hubungi WhatsApp
                    </a>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="location-card h-100 overflow-hidden">
                    <div class="map-box">
                        <iframe
                            src="https://maps.google.com/maps?q=-2.718714,107.630107&z=17&output=embed"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="pb-5">
    <div class="container">
        <div class="cta-myci">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <h2 class="mb-3">
                        Yuk makan di MYCI!
                    </h2>
                </div>

                <div class="col-lg-4 text-lg-end">
                    <a href="{{ route('reservasi') }}" class="btn btn-light rounded-pill px-4 py-3 fw-bold">
                        Reservasi Sekarang
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection