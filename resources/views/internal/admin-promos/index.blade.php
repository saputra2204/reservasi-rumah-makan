@extends('layouts.app')

@section('title', 'Kelola Promo Admin MYCI')
@section('meta_description', 'Halaman admin untuk mengelola promo MYCI Kedai Receh.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-tags"></i>
                        Admin Promo
                    </span>

                    <h1 class="section-title mb-2">
                        Kelola Promo MYCI
                    </h1>

                    <p class="text-muted mb-0">
                        Atur promo yang dapat digunakan Kasir saat proses pelunasan reservasi.
                    </p>
                </div>

                <a href="{{ route('admin.promos.create') }}" class="btn btn-myci-primary">
                    Tambah Promo
                </a>
            </div>
        </div>

        @if (session('success'))
        <div class="alert alert-success mb-4">
            {{ session('success') }}
        </div>
        @endif

        <div class="reservation-form-card">
            @if ($promos->isEmpty())
            <div class="alert alert-warning mb-0">
                Belum ada promo yang tersimpan.
            </div>
            @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Promo</th>
                            <th>Tipe</th>
                            <th>Nilai</th>
                            <th>Status</th>
                            <th>Total Pemakaian</th>
                            <th>Total Diskon</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($promos as $promo)
                        <tr>
                            <td>
                                <strong>{{ $promo->name }}</strong><br>

                                <small class="text-muted">
                                    {{ $promo->description ?: 'Tidak ada deskripsi.' }}
                                </small>
                            </td>

                            <td>
                                @if ($promo->isFixed())
                                <span class="badge bg-light text-dark border">
                                    Nominal Tetap
                                </span>
                                @else
                                <span class="badge bg-light text-dark border">
                                    Persen
                                </span>
                                @endif
                            </td>

                            <td>
                                <strong>{{ $promo->formattedValue() }}</strong>
                            </td>

                            <td>
                                @if ($promo->isActive())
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
                                {{ $promo->totalUsage() }} reservasi
                            </td>

                            <td>
                                {{ $promo->formattedTotalDiscountGiven() }}
                            </td>

                            <td class="text-end">
                                <div class="d-flex flex-wrap justify-content-end gap-2">
                                    <a
                                        href="{{ route('admin.promos.edit', $promo) }}"
                                        class="btn btn-sm btn-myci-outline">
                                        Edit
                                    </a>

                                    <form
                                        action="{{ route('admin.promos.toggle', $promo) }}"
                                        method="POST"
                                        onsubmit="return confirm('Ubah status promo ini?');">
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            class="btn btn-sm {{ $promo->isActive() ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                                            {{ $promo->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}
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
                promo yang aktif akan muncul di halaman pelunasan Kasir.
                Promo nonaktif tidak bisa dipilih saat pelunasan.
            </div>
            @endif
        </div>
    </div>
</section>

@endsection