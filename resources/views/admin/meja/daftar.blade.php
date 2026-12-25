@extends('layouts.utama')

@section('title', 'Kelola Meja Admin MYCI')
@section('meta_description', 'Halaman admin untuk mengelola meja MYCI Kedai Receh.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-grid-3x3-gap"></i>
                        Admin Meja
                    </span>

                    <h1 class="section-title mb-2">
                        Kelola Meja MYCI
                    </h1>

                    <p class="text-muted mb-0">
                        Atur nomor meja, kapasitas, dan status ketersediaan meja untuk reservasi.
                    </p>
                </div>

                <a href="{{ route('admin.meja.create') }}" class="btn btn-myci-primary">
                    Tambah Meja
                </a>
            </div>
        </div>

        @if (session('success'))
        <div class="alert alert-success mb-4">
            {{ session('success') }}
        </div>
        @endif

        <div class="reservation-form-card">
            @if ($tables->isEmpty())
            <div class="alert alert-warning mb-0">
                Belum ada meja yang tersimpan.
            </div>
            @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Nomor Meja</th>
                            <th>Kapasitas</th>
                            <th>Total Riwayat Reservasi</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($tables as $table)
                        <tr>
                            <td>
                                <strong>{{ $table->displayName() }}</strong>
                            </td>

                            <td>
                                {{ $table->capacity }} orang
                            </td>

                            <td>
                                {{ $table->reservations_count }} reservasi
                            </td>

                            <td>
                                @if ($table->isActive())
                                <span class="badge bg-success">Aktif</span>
                                @else
                                <span class="badge bg-secondary">Nonaktif</span>
                                @endif
                            </td>

                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    <a
                                        href="{{ route('admin.meja.edit', $table) }}"
                                        class="btn btn-sm btn-myci-outline">
                                        Edit
                                    </a>

                                    <form
                                        action="{{ route('admin.meja.toggle', $table) }}"
                                        method="POST"
                                        onsubmit="return confirm('Ubah status meja ini?');">
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            class="btn btn-sm {{ $table->isActive() ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                                            {{ $table->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}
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