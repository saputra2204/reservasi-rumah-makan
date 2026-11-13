<nav class="navbar navbar-expand-lg myci-navbar">
    <div class="container">
        <a
            class="navbar-brand d-flex align-items-center gap-2"
            href="{{ auth()->user()?->isKasir() ? route('kasir.dashboard') : route('admin.dashboard') }}">

            <span class="fw-bold text-uppercase" style="color: var(--myci-brown);">
                MYCI
            </span>

            <span class="text-muted small">
                Internal
            </span>
        </a>


        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#internalNavbar"
            aria-controls="internalNavbar"
            aria-expanded="false"
            aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>
        </button>


        <div class="collapse navbar-collapse" id="internalNavbar">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">

                @if (auth()->user()?->isKasir())

                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('kasir.dashboard') || request()->routeIs('kasir.reservations.*') ? 'active' : '' }}"
                            href="{{ route('kasir.dashboard') }}">

                            Dashboard Kasir
                        </a>
                    </li>


                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('kasir.manual-reservations.*') && request()->query('mode') !== 'walk_in' ? 'active' : '' }}"
                            href="{{ route('kasir.manual-reservations.create') }}">

                            Buat Reservasi
                        </a>
                    </li>


                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('kasir.manual-reservations.*') && request()->query('mode') === 'walk_in' ? 'active' : '' }}"
                            href="{{ route('kasir.manual-reservations.create', ['mode' => 'walk_in']) }}">

                            Pesanan Walk-In
                        </a>
                    </li>


                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('kasir.tutup-shift.*') ? 'active' : '' }}"
                            href="{{ route('kasir.tutup-shift.index') }}">

                            Tutup Shift
                        </a>
                    </li>

                @endif


                @if (auth()->user()?->isAdmin())

                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                            href="{{ route('admin.dashboard') }}">

                            Dashboard Admin
                        </a>
                    </li>


                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('admin.menus.*') ? 'active' : '' }}"
                            href="{{ route('admin.menus.index') }}">

                            Menu
                        </a>
                    </li>


                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('admin.tables.*') ? 'active' : '' }}"
                            href="{{ route('admin.tables.index') }}">

                            Meja
                        </a>
                    </li>


                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('admin.promos.*') ? 'active' : '' }}"
                            href="{{ route('admin.promos.index') }}">

                            Promo
                        </a>
                    </li>


                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('admin.cashiers.*') ? 'active' : '' }}"
                            href="{{ route('admin.cashiers.index') }}">

                            Kasir
                        </a>
                    </li>


                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('admin.bahan-baku.*') ? 'active' : '' }}"
                            href="{{ route('admin.bahan-baku.index') }}">

                            Bahan Baku
                        </a>
                    </li>


                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}"
                            href="{{ route('admin.reports.index') }}">

                            Laporan
                        </a>
                    </li>


                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}"
                            href="{{ route('admin.settings.edit') }}">

                            DP & Pembayaran
                        </a>
                    </li>

                @endif


                <li class="nav-item ms-lg-3">
                    <form
                        action="{{ route('logout') }}"
                        method="POST"
                        class="d-inline">

                        @csrf

                        <button
                            type="submit"
                            class="btn btn-myci-outline">

                            Keluar
                        </button>
                    </form>
                </li>

            </ul>
        </div>
    </div>
</nav>