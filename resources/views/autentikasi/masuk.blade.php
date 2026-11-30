@extends('layouts.utama')

@section('title', 'Masuk Internal MYCI - Kedai Receh')
@section('meta_description', 'Halaman masuk internal Admin dan Kasir MYCI Kedai Receh.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-5">
                <div class="text-center mb-4">
                    <span class="hero-badge mb-3">
                        <i class="bi bi-shield-lock"></i>
                        Internal MYCI
                    </span>

                    <h1 class="section-title">
                        Masuk Admin/Kasir
                    </h1>

                    <p class="section-subtitle">
                        Halaman ini hanya untuk akun internal MYCI.
                    </p>
                </div>

                <div class="reservation-form-card">
                    @if (session('success'))
                    <div class="alert alert-success mb-4">
                        {{ session('success') }}
                    </div>
                    @endif

                    @if ($errors->any())
                    <div class="alert alert-danger mb-4">
                        <strong>Login gagal.</strong>

                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <form action="{{ route('login.process') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label for="email" class="form-label">
                                Email
                            </label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control"
                                value="{{ old('email') }}"
                                placeholder="Masukan email"
                                autofocus>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">
                                Password
                            </label>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                placeholder="Masukkan password">
                        </div>

                        <button type="submit" class="btn btn-myci-primary w-100">
                            Masuk
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection