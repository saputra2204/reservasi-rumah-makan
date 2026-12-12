@extends('layouts.utama')

@section('title', 'Tambah Menu Admin MYCI')
@section('meta_description', 'Halaman admin untuk menambahkan menu MYCI Kedai Receh.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-plus-circle"></i>
                        Tambah Menu
                    </span>

                    <h1 class="section-title mb-2">
                        Tambah Menu MYCI
                    </h1>

                    <p class="text-muted mb-0">
                        Tambahkan menu baru untuk ditampilkan pada halaman reservasi.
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

            <form action="{{ route('admin.menu.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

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
                            value="{{ old('name') }}">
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
                            value="{{ old('slug') }}">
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
                            value="{{ old('price') }}">
                    </div>

                    <div class="col-md-6">
                        <label for="image" class="form-label">
                            Gambar Menu
                        </label>

                        <input
                            type="file"
                            id="image"
                            name="image"
                            class="form-control"
                            accept="image/*">

                        <small class="text-muted">Format JPG/PNG, maksimal 2MB.</small>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label">
                            Deskripsi
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            class="form-control"
                            rows="3"
                            placeholder="Tulis deskripsi singkat menu">{{ old('description') }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label for="category" class="form-label">
                            Jenis Menu
                        </label>

                        <select id="category" name="category" class="form-select">
                            <option value="makanan" {{ old('category', 'makanan') === 'makanan' ? 'selected' : '' }}>
                                Makanan
                            </option>

                            <option value="minuman" {{ old('category', 'makanan') === 'minuman' ? 'selected' : '' }}>
                                Minuman
                            </option>
                        </select>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="is_featured" class="form-label">
                            Kategori Tampilan
                        </label>

                        <select id="is_featured" name="is_featured" class="form-select">
                            <option value="1" {{ old('is_featured', '0') === '1' ? 'selected' : '' }}>
                                Menu Favorit
                            </option>

                            <option value="0" {{ old('is_featured', '0') === '0' ? 'selected' : '' }}>
                                Menu Lainnya
                            </option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="is_available" class="form-label">
                            Status
                        </label>

                        <select id="is_available" name="is_available" class="form-select">
                            <option value="1" {{ old('is_available', '1') === '1' ? 'selected' : '' }}>
                                Tersedia
                            </option>

                            <option value="0" {{ old('is_available', '1') === '0' ? 'selected' : '' }}>
                                Nonaktif
                            </option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-myci-primary">
                        Simpan Menu
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

@endsection