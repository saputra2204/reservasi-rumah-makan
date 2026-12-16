@extends('layouts.utama')

@section('title', 'Status Meja Kasir MYCI')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card">

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-grid-3x3-gap"></i>
                        Status Meja
                    </span>

                    <h1 class="section-title mb-2">
                        Status Meja
                    </h1>

                    <p class="text-muted mb-0">
                        Tekan <strong>Meja Tersedia</strong> jika pelanggan sudah selesai,
                        agar meja bisa dipesan lagi.
                    </p>
                </div>

                <a href="{{ route('kasir.dashboard') }}" class="btn btn-myci-outline">
                    Kembali ke Dashboard
                </a>
            </div>

            @if (session('success'))
                <div class="alert alert-success mb-4">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger mb-4">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row g-3">
                @forelse ($tables as $table)
                    @php
                        $info = $occupancy[$table->id] ?? null;
                        $state = $info['state'] ?? 'free';
                    @endphp

                    <div class="col-md-6 col-lg-4">
                        <div class="border rounded-3 p-3 h-100 {{ $state === 'free' ? '' : 'bg-light' }}">
                            <div class="d-flex justify-content-between align-items-start">
                                <strong>{{ $table->displayName() }}</strong>

                                <span class="badge {{ $state === 'free' ? 'bg-success' : ($state === 'upcoming' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                    @if ($state === 'free')
                                        Meja tersedia
                                    @elseif ($state === 'upcoming')
                                        Dipesan jam {{ $info['time'] }}
                                    @else
                                        Meja digunakan
                                    @endif
                                </span>
                            </div>

                            <small class="text-muted d-block mt-1">
                                Kapasitas {{ $table->capacity }} orang
                            </small>

                            @if ($state === 'occupied')
                                <small class="text-muted d-block">
                                    Dipakai sejak {{ $info['time'] }}
                                </small>

                                @if ($info['overtime'])
                                    <span class="badge bg-danger mt-2">
                                        Melebihi estimasi
                                    </span>
                                @endif

                                <form
                                    action="{{ route('kasir.meja.bebaskan', $table) }}"
                                    method="POST"
                                    class="mt-3"
                                    onsubmit="return confirm('Pelanggan di {{ $table->displayName() }} sudah selesai?');"
                                >
                                    @csrf

                                    <button type="submit" class="btn btn-sm btn-myci-outline">
                                        Meja Tersedia
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="alert alert-warning mb-0">
                            Belum ada meja aktif.
                        </div>
                    </div>
                @endforelse
            </div>

        </div>
    </div>
</section>

@endsection