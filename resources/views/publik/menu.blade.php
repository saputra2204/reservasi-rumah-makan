@extends('layouts.utama')

@section('title', 'Menu MYCI - Kedai Receh')
@section('meta_description', 'Menu MYCI Kedai Receh: Nasi Ayam, Nasi Paru, dan Sate Taichan.')

@section('content')

<section class="section-padding menu-slider-section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="hero-badge mb-3">
                <i class="bi bi-basket"></i>
                Menu MYCI
            </span>
        </div>

        @if ($menus->isEmpty())
            <div class="alert alert-warning text-center">
                Belum ada menu favorit.
            </div>
        @else
        <div id="menuCarousel" class="carousel slide menu-carousel-wrapper" data-bs-ride="carousel">
            <div class="carousel-indicators">
                @foreach ($menus as $menu)
                    <button
                        type="button"
                        data-bs-target="#menuCarousel"
                        data-bs-slide-to="{{ $loop->index }}"
                        @if ($loop->first) class="active" aria-current="true" @endif
                        aria-label="{{ $menu->name }}"
                    ></button>
                @endforeach
            </div>

            <div class="carousel-inner">
                @foreach ($menus as $menu)
                    <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                        <div
                            class="menu-carousel-item"
                            style="background-color: #5a321f; background-image: linear-gradient(rgba(47, 33, 25, 0.25), rgba(47, 33, 25, 0.45))@if ($menu->image), url('{{ asset($menu->image) }}')@endif;"
                        >
                            <div class="menu-carousel-content">
                                <div class="menu-carousel-box">
                                    <div class="menu-carousel-badge">
                                        <i class="bi bi-star-fill"></i>
                                        Menu Favorit
                                    </div>

                                    <h2 class="menu-carousel-title">
                                        {{ $menu->name }}
                                    </h2>

                                    <p class="menu-carousel-description">
                                        {{ $menu->description }}
                                    </p>

                                    <div class="menu-carousel-price">
                                        {{ $menu->formattedPrice() }}
                                    </div>

                                    <div class="menu-carousel-actions">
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
                @endforeach
            </div>

            <button class="carousel-control-prev" type="button" data-bs-target="#menuCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Sebelumnya</span>
            </button>

            <button class="carousel-control-next" type="button" data-bs-target="#menuCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Berikutnya</span>
            </button>
        </div>
        @endif

        @if ($menuListFood || $menuListDrink)
            <div class="mt-5">
                <div class="text-center mb-4">
                    <h2 class="section-title mb-2">Daftar Menu Lengkap</h2>
                    <p class="section-subtitle mb-0">
                        Klik gambar untuk melihat ukuran penuh.
                    </p>
                </div>

                <div class="row g-4">
                    @foreach ([['Makanan', $menuListFood], ['Minuman', $menuListDrink]] as [$label, $image])
                        @if ($image)
                            <div class="col-12">
                                <h5 class="fw-bold mb-2">{{ $label }}</h5>

                                <a href="{{ $image }}" target="_blank">
                                    <img
                                        src="{{ $image }}"
                                        alt="Daftar menu {{ strtolower($label) }} MYCI"
                                        class="img-fluid rounded-4 border w-100"
                                        loading="lazy">
                                </a>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>

@endsection