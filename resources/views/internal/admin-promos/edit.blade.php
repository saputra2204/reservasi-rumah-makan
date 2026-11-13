@extends('layouts.app')

@section('title', 'Edit Promo Admin MYCI')
@section('meta_description', 'Halaman admin untuk mengedit promo MYCI Kedai Receh.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-pencil-square"></i>
                        Edit Promo
                    </span>

                    <h1 class="section-title mb-2">
                        Edit Promo MYCI
                    </h1>

                    <p class="text-muted mb-0">
                        Perbarui nama, tipe, nilai, dan status promo.
                    </p>
                </div>

                <a href="{{ route('admin.promos.index') }}" class="btn btn-myci-outline">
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

            <form action="{{ route('admin.promos.update', $promo) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">
                            Nama Promo
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            class="form-control"
                            value="{{ old('name', $promo->name) }}">
                    </div>

                    <div class="col-md-3">
                        <label for="type" class="form-label">
                            Tipe Promo
                        </label>

                        <select id="type" name="type" class="form-select">
                            <option value="fixed" {{ old('type', $promo->type) === 'fixed' ? 'selected' : '' }}>
                                Nominal Tetap
                            </option>

                            <option value="percent" {{ old('type', $promo->type) === 'percent' ? 'selected' : '' }}>
                                Persen
                            </option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="value" class="form-label">
                            Nilai Promo
                        </label>

                        <input
                            type="number"
                            id="value"
                            name="value"
                            class="form-control"
                            min="0"
                            step="1"
                            value="{{ old('value', (float) $promo->value) }}">
                    </div>

                    <div class="col-md-4">
                        <label for="is_active" class="form-label">
                            Status
                        </label>

                        <select id="is_active" name="is_active" class="form-select">
                            <option value="1" {{ (string) old('is_active', (int) $promo->is_active) === '1' ? 'selected' : '' }}>
                                Aktif
                            </option>

                            <option value="0" {{ (string) old('is_active', (int) $promo->is_active) === '0' ? 'selected' : '' }}>
                                Nonaktif
                            </option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label">
                            Deskripsi
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            class="form-control"
                            rows="3">{{ old('description', $promo->description) }}</textarea>
                    </div>
                </div>

                <div class="reservation-disclaimer mt-4 mb-0">
                    <strong>Panduan:</strong>
                    untuk tipe nominal tetap, isi nilai seperti 5000.
                    Untuk tipe persen, isi nilai seperti 10 untuk diskon 10%.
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