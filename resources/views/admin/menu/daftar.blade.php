@extends('layouts.utama')

@section('title', 'Kelola Menu Admin MYCI')
@section('meta_description', 'Halaman admin untuk mengelola menu MYCI Kedai Receh.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-journal-text"></i>
                        Admin Menu
                    </span>

                    <h1 class="section-title mb-2">
                        Kelola Menu MYCI
                    </h1>

                    <p class="text-muted mb-0">
                        Atur menu favorit, menu lainnya, harga, dan status ketersediaan menu.
                    </p>
                </div>

                <a href="{{ route('admin.menu.create') }}" class="btn btn-myci-primary">
                    Tambah Menu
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
            @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
            @endforeach
        </div>
        @endif

        <div class="reservation-form-card mb-4">
            <div class="mb-4">
                <h2 class="h5 fw-bold mb-2">
                    Gambar Daftar Menu
                </h2>

                <p class="text-muted mb-0">
                    Gambar ini tampil di halaman Menu pelanggan (bagian Daftar Menu Lengkap).
                    Unggah gambar baru untuk menggantikan yang lama (JPG, PNG, atau WEBP, maksimal 5 MB).
                </p>
            </div>

            <form
                action="{{ route('admin.pengaturan.daftar-menu') }}"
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
                                class="img-fluid rounded border mb-2"
                                style="max-height: 220px;">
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

        <div class="reservation-form-card">
            @if ($menus->isEmpty())
            <div class="alert alert-warning mb-0">
                Belum ada menu yang tersimpan.
            </div>
            @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Slug</th>
                            <th>Harga</th>
                            <th>Kategori Tampilan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($menus as $menu)
                        <tr>
                            <td>
                                <strong>{{ $menu->name }}</strong><br>

                                <small class="text-muted">
                                    {{ $menu->description ?: 'Tidak ada deskripsi.' }}
                                </small>
                            </td>

                            <td>
                                <code>{{ $menu->slug }}</code>
                            </td>

                            <td>
                                <strong>{{ $menu->formattedPrice() }}</strong>
                            </td>

                            <td>
                                @if ($menu->isFeatured())
                                <span class="badge bg-warning text-dark">
                                    Menu Favorit
                                </span>
                                @else
                                <span class="badge bg-light text-dark border">
                                    Menu Lainnya
                                </span>
                                @endif
                            </td>

                            <td>
                                @if ($menu->isAvailable())
                                <span class="badge bg-success">
                                    Tersedia
                                </span>
                                @else
                                <span class="badge bg-secondary">
                                    Nonaktif
                                </span>
                                @endif
                            </td>

                            <td class="text-end">
                                <div class="d-flex flex-wrap justify-content-end gap-2">
                                    <a
                                        href="{{ route('admin.menu.edit', $menu) }}"
                                        class="btn btn-sm btn-myci-outline">
                                        Edit
                                    </a>

                                    <form
                                        action="{{ route('admin.menu.toggle', $menu) }}"
                                        method="POST"
                                        onsubmit="return confirm('Ubah status ketersediaan menu ini?');">
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            class="btn btn-sm {{ $menu->isAvailable() ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                                            {{ $menu->isAvailable() ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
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