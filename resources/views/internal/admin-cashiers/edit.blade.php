@extends('layouts.app')

@section('title', 'Edit Kasir Admin MYCI')
@section('meta_description', 'Halaman admin untuk mengedit akun kasir MYCI Kedai Receh.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-pencil-square"></i>
                        Edit Kasir
                    </span>

                    <h1 class="section-title mb-2">
                        Edit Akun Kasir
                    </h1>

                    <p class="text-muted mb-0">
                        Perbarui data akun kasir. Password boleh dikosongkan jika tidak ingin diubah.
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

            <form action="{{ route('admin.cashiers.update', $cashier) }}" method="POST">
                @csrf
                @method('PUT')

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
                            value="{{ old('name', $cashier->name) }}">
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
                            value="{{ old('email', $cashier->email) }}">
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
                            value="{{ old('phone', $cashier->phone) }}">
                    </div>

                    <div class="col-md-6">
                        <label for="is_active" class="form-label">
                            Status Akun
                        </label>

                        <select id="is_active" name="is_active" class="form-select">
                            <option value="1" {{ (string) old('is_active', (int) $cashier->is_active) === '1' ? 'selected' : '' }}>
                                Aktif
                            </option>

                            <option value="0" {{ (string) old('is_active', (int) $cashier->is_active) === '0' ? 'selected' : '' }}>
                                Nonaktif
                            </option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label">
                            Password Baru
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label">
                            Konfirmasi Password Baru
                        </label>

                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-control"
                            placeholder="Ulangi password baru">
                    </div>
                </div>

                <div class="reservation-disclaimer mt-4 mb-0">
                    <strong>Catatan:</strong>
                    jika password dikosongkan, password lama tetap digunakan.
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