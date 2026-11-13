@extends('layouts.app')

@section('title', 'Edit Meja Admin MYCI')
@section('meta_description', 'Halaman admin untuk mengedit meja MYCI Kedai Receh.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-pencil-square"></i>
                        Edit Meja
                    </span>

                    <h1 class="section-title mb-2">
                        Edit {{ $restaurantTable->displayName() }}
                    </h1>

                    <p class="text-muted mb-0">
                        Perbarui nomor meja dan kapasitas.
                    </p>
                </div>

                <a href="{{ route('admin.tables.index') }}" class="btn btn-myci-outline">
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

            <form action="{{ route('admin.tables.update', $restaurantTable) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="table_number" class="form-label">
                            Nomor Meja
                        </label>

                        <input
                            type="number"
                            id="table_number"
                            name="table_number"
                            class="form-control"
                            min="1"
                            value="{{ old('table_number', $restaurantTable->table_number) }}">
                    </div>

                    <div class="col-md-6">
                        <label for="capacity" class="form-label">
                            Kapasitas
                        </label>

                        <input
                            type="number"
                            id="capacity"
                            name="capacity"
                            class="form-control"
                            min="1"
                            value="{{ old('capacity', $restaurantTable->capacity) }}">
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