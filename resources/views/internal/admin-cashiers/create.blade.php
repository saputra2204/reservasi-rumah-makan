@extends('layouts.app')

@section('title', 'Tambah Kasir Admin MYCI')
@section('meta_description', 'Halaman admin untuk menambahkan akun kasir MYCI Kedai Receh.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-person-plus"></i>
                        Tambah Kasir
                    </span>

                    <h1 class="section-title mb-2">
                        Tambah Akun Kasir
                    </h1>

                    <p class="text-muted mb-0">
                        Tambahkan akun kasir baru untuk mengakses dashboard operasional MYCI.
                    </p>
                </div>

                <a href="{{ route('admin.cashiers.index') }}" class="btn btn-myci-outline">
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

            <form action="{{ route('admin.cashiers.store') }}" method="POST">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">
                            Nama Kasir
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            class="form-control"
                            value="{{ old('name') }}">
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">
                            Email Login
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            value="{{ old('email') }}">
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">
                            Nomor Telepon
                        </label>

                        <input
                            type="text"
                            id="phone"
                            name="phone"
                            class="form-control"
                            value="{{ old('phone') }}">
                    </div>

                    <div class="col-md-6">
                        <label for="is_active" class="form-label">
                            Status Akun
                        </label>

                        <select id="is_active" name="is_active" class="form-select">
                            <option value="1" {{ old('is_active', '1') === '1' ? 'selected' : '' }}>
                                Aktif
                            </option>

                            <option value="0" {{ old('is_active', '1') === '0' ? 'selected' : '' }}>
                                Nonaktif
                            </option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label">
                            Password
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            placeholder="Minimal 8 karakter">
                    </div>

                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label">
                            Konfirmasi Password
                        </label>

                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-control"
                            placeholder="Ulangi password">
                    </div>
                </div>

                <div class="reservation-disclaimer mt-4 mb-0">
                    <strong>Catatan:</strong>
                    akun yang dibuat dari halaman ini otomatis memiliki role kasir.
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-myci-primary">
                        Simpan Kasir
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

@endsection