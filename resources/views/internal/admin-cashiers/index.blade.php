@extends('layouts.app')

@section('title', 'Kelola Kasir Admin MYCI')
@section('meta_description', 'Halaman admin untuk mengelola akun kasir MYCI Kedai Receh.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-person-badge"></i>
                        Admin Kasir
                    </span>

                    <h1 class="section-title mb-2">
                        Kelola Akun Kasir
                    </h1>

                    <p class="text-muted mb-0">
                        Atur akun kasir yang dapat mengakses dashboard kasir, pelunasan, dan pembatalan reservasi.
                    </p>
                </div>

                <a href="{{ route('admin.cashiers.create') }}" class="btn btn-myci-primary">
                    Tambah Kasir
                </a>
            </div>
        </div>

        @if (session('success'))
        <div class="alert alert-success mb-4">
            {{ session('success') }}
        </div>
        @endif

        <div class="reservation-form-card">
            @if ($cashiers->isEmpty())
            <div class="alert alert-warning mb-0">
                Belum ada akun kasir yang tersimpan.
            </div>
            @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>No. Telepon</th>
                            <th>Status</th>
                            <th>Dibuat</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($cashiers as $cashier)
                        <tr>
                            <td>
                                <strong>{{ $cashier->name }}</strong>
                            </td>

                            <td>
                                {{ $cashier->email }}
                            </td>

                            <td>
                                {{ $cashier->phone ?: '-' }}
                            </td>

                            <td>
                                @if ($cashier->isActive())
                                <span class="badge bg-success">
                                    Aktif
                                </span>
                                @else
                                <span class="badge bg-secondary">
                                    Nonaktif
                                </span>
                                @endif
                            </td>

                            <td>
                                {{ $cashier->created_at?->format('d M Y H:i') }}
                            </td>

                            <td class="text-end">
                                <div class="d-flex flex-wrap justify-content-end gap-2">
                                    <a
                                        href="{{ route('admin.cashiers.edit', $cashier) }}"
                                        class="btn btn-sm btn-myci-outline">
                                        Edit
                                    </a>

                                    <form
                                        action="{{ route('admin.cashiers.toggle', $cashier) }}"
                                        method="POST"
                                        onsubmit="return confirm('Ubah status akun kasir ini?');">
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            class="btn btn-sm {{ $cashier->isActive() ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                                            {{ $cashier->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="reservation-disclaimer mt-4 mb-0">
                <strong>Catatan:</strong>
                kasir nonaktif tidak seharusnya dapat digunakan untuk operasional. Jika kasir tidak dipakai lagi,
                cukup nonaktifkan akunnya, tidak perlu dihapus.
            </div>
            @endif
        </div>
    </div>
</section>

@endsection