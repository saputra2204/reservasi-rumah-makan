@extends('layouts.utama')

@section('title', 'Edit Menu Admin MYCI')
@section('meta_description', 'Halaman admin untuk mengedit menu MYCI Kedai Receh.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-pencil-square"></i>
                        Edit Menu
                    </span>

                    <h1 class="section-title mb-2">
                        Edit Menu MYCI
                    </h1>

                    <p class="text-muted mb-0">
                        Perbarui nama, harga, kategori tampilan, dan status menu.
                    </p>
                </div>

                <a href="{{ route('admin.menu.index') }}" class="btn btn-myci-outline">
                    Kembali
                </a>
            </div>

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

            <form action="{{ route('admin.menu.update', $menu) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">
                            Nama Menu
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            class="form-control"
                            value="{{ old('name', $menu->name) }}">
                    </div>

                    <div class="col-md-6">
                        <label for="slug" class="form-label">
                            Slug
                        </label>

                        <input
                            type="text"
                            id="slug"
                            name="slug"
                            class="form-control"
                            value="{{ old('slug', $menu->slug) }}">
                    </div>

                    <div class="col-md-6">
                        <label for="price" class="form-label">
                            Harga
                        </label>

                        <input
                            type="text"
                            inputmode="numeric"
                            data-rupiah
                            id="price"
                            name="price"
                            class="form-control"
                            value="{{ old('price', (float) $menu->price) }}">
                    </div>

                    <div class="col-md-6">
                        <label for="image" class="form-label">
                            Gambar Menu
                        </label>

                        @if ($menu->image)
                        <div class="mb-2">
                            <img src="{{ asset($menu->image) }}" alt="{{ $menu->name }}" style="max-width: 120px; border-radius: 8px;">
                        </div>
                        @endif

                        <input
                            type="file"
                            id="image"
                            name="image"
                            class="form-control"
                            accept="image/*">

                        <small class="text-muted">Kosongkan jika tidak ingin mengganti gambar.</small>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label">
                            Deskripsi
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            class="form-control"
                            rows="3">{{ old('description', $menu->description) }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label for="category" class="form-label">
                            Jenis Menu
                        </label>

                        <select id="category" name="category" class="form-select">
                            <option value="makanan" {{ old('category', $menu->category) === 'makanan' ? 'selected' : '' }}>
                                Makanan
                            </option>

                            <option value="minuman" {{ old('category', $menu->category) === 'minuman' ? 'selected' : '' }}>
                                Minuman
                            </option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="is_featured" class="form-label">
                            Kategori Tampilan
                        </label>

                        <select id="is_featured" name="is_featured" class="form-select">
                            <option value="1" {{ (string) old('is_featured', (int) $menu->is_featured) === '1' ? 'selected' : '' }}>
                                Menu Favorit
                            </option>

                            <option value="0" {{ (string) old('is_featured', (int) $menu->is_featured) === '0' ? 'selected' : '' }}>
                                Menu Lainnya
                            </option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="is_available" class="form-label">
                            Status
                        </label>

                        <select id="is_available" name="is_available" class="form-select">
                            <option value="1" {{ (string) old('is_available', (int) $menu->is_available) === '1' ? 'selected' : '' }}>
                                Tersedia
                            </option>

                            <option value="0" {{ (string) old('is_available', (int) $menu->is_available) === '0' ? 'selected' : '' }}>
                                Nonaktif
                            </option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-myci-primary">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

@endsection