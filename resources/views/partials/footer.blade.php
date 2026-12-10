<footer class="footer-myci">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="{{ asset('assets/images/logo/myci-logo.png') }}" alt="Logo MYCI" class="footer-logo">
                    <div>
                        <h5 class="mb-1">MYCI</h5>
                        <small>Kedai Receh • Est. 2019</small>
                    </div>
                </div>

                <p class="mb-0">
                    Temukan pilihan makanan favoritmu di MYCI. Nikmati waktu makan yang menyenangkan bersama teman maupun keluarga dengan kemudahan reservasi langsung melalui website.
                </p>
            </div>

            <div class="col-lg-2 col-md-4">
                <h6 class="mb-3">Navigasi</h6>
                <ul class="list-unstyled d-grid gap-2">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><a href="{{ route('menu') }}">Menu</a></li>
                    <li><a href="{{ route('galeri') }}">Galeri</a></li>
                    <li><a href="{{ route('reservasi') }}">Reservasi</a></li>
                    <li><a href="{{ route('kontak') }}">Kontak</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-4">
                <h6 class="mb-3">Layanan</h6>
                <ul class="list-unstyled d-grid gap-2">
                    <li>Reservasi Meja</li>
                    <li>Pemesanan Menu</li>
                    <li>DP Online</li>
                    <li>Nota Reservasi</li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-4">
                <h6 class="mb-3">Kontak</h6>

                <p class="mb-2">
                    Jl. Sriwijaya No.11, Paal Satu, Kec. Tj. Pandan, Kabupaten Belitung, Kepulauan Bangka Belitung 33411
                </p>

                <p class="mb-2">
                    <i class="bi bi-telephone me-2"></i>0823-3595-2330
                </p>

                <p class="mb-0">
                    <a href="https://wa.me/6282335952330" target="_blank">
                        <i class="bi bi-whatsapp me-2"></i>WhatsApp MYCI
                    </a>
                </p>
            </div>
        </div>

        <hr class="border-light opacity-10 my-4">

        <div class="d-flex flex-column flex-md-row justify-content-between gap-2">
            <small>© {{ date('Y') }} MYCI. All rights reserved.</small>
        </div>
    </div>
</footer>