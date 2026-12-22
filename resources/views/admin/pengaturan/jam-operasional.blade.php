@extends('layouts.utama')

@section('title', 'Jam Operasional Admin MYCI')
@section('meta_description', 'Halaman Admin untuk mengatur jam operasional dan hari tutup MYCI.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card">
            <div class="mb-4">
                <span class="hero-badge mb-3">
                    <i class="bi bi-clock"></i>
                    Jam Operasional
                </span>

                <h1 class="section-title mb-2">
                    Jam Operasional
                </h1>

                <p class="text-muted mb-0">
                    Atur jam buka, jam tutup, dan hari kedai tidak beroperasi.
                </p>
            </div>

            @if (session('success'))
            <div class="alert alert-success mb-4">
                {{ session('success') }}
            </div>
            @endif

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

            <form action="{{ route('admin.jam-operasional.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="opening_time" class="form-label">Jam Buka</label>

                        <input
                            type="time"
                            id="opening_time"
                            name="opening_time"
                            class="form-control"
                            required
                            value="{{ old('opening_time', substr((string) $setting->opening_time, 0, 5)) }}">
                    </div>

                    <div class="col-md-6">
                        <label for="closing_time" class="form-label">Jam Tutup</label>

                        <input
                            type="time"
                            id="closing_time"
                            name="closing_time"
                            class="form-control"
                            required
                            value="{{ old('closing_time', substr((string) $setting->closing_time, 0, 5)) }}">
                    </div>

                    <div class="col-12">
                        <label for="weekly_closed_day" class="form-label">Libur Mingguan</label>

                        @php
                            $hariLibur = old('weekly_closed_day', $setting->weekly_closed_day);
                            $namaHari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu'];
                        @endphp

                        <select id="weekly_closed_day" name="weekly_closed_day" class="form-select">
                            <option value="">Tidak ada (buka setiap hari)</option>
                            @foreach ($namaHari as $nomor => $nama)
                                <option value="{{ $nomor }}" @selected((string) $hariLibur === (string) $nomor)>
                                    Tutup setiap hari {{ $nama }}
                                </option>
                            @endforeach
                        </select>

                        <small class="text-muted d-block mt-1">
                            Hari yang dipilih otomatis tutup setiap minggu tanpa perlu diisi ulang.
                        </small>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Tutup pada Tanggal Tertentu (libur khusus)</label>

                        <div class="row g-2">
                            <div class="col-md-6">
                                <label for="closed_date" class="form-label small text-muted mb-1">Dari tanggal</label>
                                <input
                                    type="date"
                                    id="closed_date"
                                    name="closed_date"
                                    class="form-control"
                                    value="{{ old('closed_date', $setting->closed_date?->toDateString()) }}">
                            </div>

                            <div class="col-md-6">
                                <label for="closed_until_date" class="form-label small text-muted mb-1">Sampai tanggal</label>
                                <input
                                    type="date"
                                    id="closed_until_date"
                                    name="closed_until_date"
                                    class="form-control"
                                    value="{{ old('closed_until_date', $setting->closed_until_date?->toDateString()) }}">
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-2">
                            <button
                                type="button"
                                class="btn btn-myci-outline"
                                onclick="document.getElementById('closed_date').value = '{{ now('Asia/Jakarta')->toDateString() }}'; document.getElementById('closed_until_date').value = '{{ now('Asia/Jakarta')->toDateString() }}'">
                                Tutup hari ini
                            </button>

                            <button
                                type="button"
                                class="btn btn-myci-outline"
                                onclick="document.getElementById('closed_date').value = ''; document.getElementById('closed_until_date').value = ''">
                                Kosongkan
                            </button>
                        </div>

                        <small class="text-muted d-block mt-1">
                            Untuk libur beberapa hari berturut-turut (misalnya Lebaran), isi tanggal mulai dan tanggal akhir.
                            Untuk satu hari saja, isi keduanya dengan tanggal yang sama. Kosongkan jika tidak ada libur khusus.
                        </small>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-myci-primary">
                        Simpan Jam Operasional
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

@endsection