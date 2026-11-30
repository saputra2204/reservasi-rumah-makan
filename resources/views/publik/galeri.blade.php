@extends('layouts.utama')

@section('title', 'Galeri MYCI - Kedai Receh')
@section('meta_description', 'Galeri MYCI Kedai Receh menampilkan suasana tempat, area makan, dan gambaran pengalaman makan pelanggan.')

@section('content')

<section class="section-padding gallery-slider-section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="hero-badge mb-3">
                <i class="bi bi-images"></i>
                Galeri MYCI
            </span>
        </div>

        <div id="galleryCarousel" class="carousel slide gallery-carousel-wrapper" data-bs-ride="carousel">
            <div class="carousel-indicators">
                <button type="button" data-bs-target="#galleryCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Suasana Kedai"></button>
                <button type="button" data-bs-target="#galleryCarousel" data-bs-slide-to="1" aria-label="Area Makan"></button>
                <button type="button" data-bs-target="#galleryCarousel" data-bs-slide-to="2" aria-label="Ruang Makan"></button>
            </div>

            <div class="carousel-inner">
                <div class="carousel-item active">
                    <div class="gallery-carousel-item suasana-kedai-slide">
                        <div class="gallery-carousel-content">
                            <div class="gallery-carousel-box">
                                <div class="gallery-carousel-badge">
                                    <i class="bi bi-shop"></i>
                                    Suasana Kedai
                                </div>

                                <h2 class="gallery-carousel-title">
                                    Tempat Makan yang Santai
                                </h2>

                                <p class="gallery-carousel-description">
                                    MYCI mengusung konsep kedai receh yang sederhana, nyaman,
                                    dan cocok untuk makan harian bersama teman maupun keluarga.
                                </p>

                                <div class="gallery-carousel-actions">
                                    <a href="{{ route('reservasi') }}" class="btn btn-light">
                                        <i class="bi bi-calendar2-check me-2"></i>
                                        Reservasi
                                    </a>

                                    <a href="{{ route('kontak') }}" class="btn btn-outline-light">
                                        Lihat Lokasi
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="carousel-item">
                    <div class="gallery-carousel-item area-makan-slide">
                        <div class="gallery-carousel-content">
                            <div class="gallery-carousel-box">
                                <div class="gallery-carousel-badge">
                                    <i class="bi bi-people"></i>
                                    Area Makan
                                </div>

                                <h2 class="gallery-carousel-title">
                                    Nyaman untuk Makan Bersama
                                </h2>

                                <p class="gallery-carousel-description">
                                    Area makan MYCI dibuat untuk mendukung pelanggan yang ingin menikmati
                                    makanan secara santai, tertata, dan tidak terburu-buru.
                                </p>

                                <div class="gallery-carousel-actions">
                                    <a href="{{ route('reservasi') }}" class="btn btn-light">
                                        <i class="bi bi-calendar2-check me-2"></i>
                                        Reservasi
                                    </a>

                                    <a href="{{ route('menu') }}" class="btn btn-outline-light">
                                        Lihat Menu
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="carousel-item">
                    <div class="gallery-carousel-item ruang-makan-slide">
                        <div class="gallery-carousel-content">
                            <div class="gallery-carousel-box">
                                <div class="gallery-carousel-badge">
                                    <i class="bi bi-cup-hot"></i>
                                    Ruang Makan
                                </div>

                                <h2 class="gallery-carousel-title">
                                    Cocok untuk Datang Rame-rame
                                </h2>

                                <p class="gallery-carousel-description">
                                    MYCI dapat menjadi pilihan tempat makan bersama dengan sistem reservasi
                                    agar meja dan pesanan lebih siap sejak awal.
                                </p>

                                <div class="gallery-carousel-actions">
                                    <a href="{{ route('reservasi') }}" class="btn btn-light">
                                        <i class="bi bi-calendar2-check me-2"></i>
                                        Reservasi
                                    </a>

                                    <a href="{{ route('kontak') }}" class="btn btn-outline-light">
                                        Hubungi MYCI
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <button class="carousel-control-prev" type="button" data-bs-target="#galleryCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Sebelumnya</span>
            </button>

            <button class="carousel-control-next" type="button" data-bs-target="#galleryCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Berikutnya</span>
            </button>
        </div>
        </div>
    </div>
</section>

@endsection