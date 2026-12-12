@extends('layouts.utama')

@section('title', 'Pesan dari Meja - MYCI Kedai Receh')
@section('meta_description', 'Pesan menu langsung dari meja di MYCI Kedai Receh.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="reservation-form-card">

                    <span class="hero-badge mb-3">
                        <i class="bi bi-qr-code-scan"></i>
                        Pesan dari Meja
                    </span>

                    @if (session('queue_number'))
                        <div class="alert alert-success">
                            <strong>Pesanan diterima.</strong>
                            Nomor antrean Anda:
                            <strong>{{ str_pad((string) session('queue_number'), 3, '0', STR_PAD_LEFT) }}</strong>.
                            Silahkan lakukan pembayaran di kasir.
                        </div>
                    @endif

                    @php($summary = session('order_summary'))

                    @if (session('queue_number') && $summary)
                        <div id="ringkasanPesanan" class="border rounded-3 p-3 mb-4">
                            <h2 class="h5 mb-3">Pesanan Anda</h2>

                            @foreach ($summary['items'] as $item)
                                <div class="d-flex justify-content-between mb-2">
                                    <div>
                                        <strong>{{ $item['name'] }}</strong> × {{ $item['quantity'] }}
                                        @if (! empty($item['notes']))
                                            <small class="text-muted d-block">Catatan: {{ $item['notes'] }}</small>
                                        @endif
                                    </div>
                                    <span>Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                                </div>
                            @endforeach

                            <hr>
                            <div class="d-flex justify-content-between">
                                <strong>Total</strong>
                                <strong>Rp {{ number_format($summary['total'], 0, ',', '.') }}</strong>
                            </div>

                            <button type="button" class="btn btn-myci-primary w-100 mt-3" id="tambahPesananBtn">
                                Tambah Pesanan
                            </button>
                        </div>
                    @endif

                    @if (! $table)
                        <h1 class="section-title mb-2">Meja tidak ditemukan</h1>
                        <p class="text-muted mb-0">
                            QR ini tidak valid atau meja sedang tidak aktif.
                            Silakan hubungi kasir.
                        </p>
                    @elseif (! $isFree)
                        <h1 class="section-title mb-2">{{ $table->displayName() }}</h1>
                        <p class="text-muted mb-0">
                            Meja ini sedang tidak dapat menerima pesanan, misalnya karena sudah dipesan
                            untuk reservasi. Silakan hubungi kasir.
                        </p>
                    @else
                        <h1 class="section-title mb-2">{{ $table->displayName() }}</h1>
                        <div id="areaPesan" class="{{ session('queue_number') && session('order_summary') ? 'd-none' : '' }}">

                        <p class="text-muted mb-4">
                            Pilih menu, lalu kirim pesanan. Pembayaran dilakukan di kasir.
                        </p>

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                @foreach ($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif

                        <form action="{{ route('kirim-pesan.store') }}" method="POST" id="pesanForm">
                            @csrf
                            <input type="hidden" name="table_id" value="{{ $table->id }}">

                            @foreach ($menus as $menu)
                                <div class="border rounded-3 p-3 mb-3">
                                    <div class="form-check">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            name="items[{{ $menu->id }}][menu_id]"
                                            value="{{ $menu->id }}"
                                            id="menu_{{ $menu->id }}"
                                            data-menu-checkbox
                                            data-menu-price="{{ (int) $menu->price }}"
                                        >

                                        <label class="form-check-label w-100" for="menu_{{ $menu->id }}">
                                            <strong>{{ $menu->name }}</strong>
                                            <span class="float-end">{{ $menu->formattedPrice() }}</span>
                                        </label>
                                    </div>

                                    <div class="row g-2 mt-1">
                                        <div class="col-4">
                                            <input
                                                type="number"
                                                min="1"
                                                max="50"
                                                value="1"
                                                class="form-control form-control-sm"
                                                name="items[{{ $menu->id }}][quantity]"
                                                data-menu-quantity="{{ $menu->id }}"
                                                disabled
                                            >
                                        </div>

                                        <div class="col-8">
                                            <input
                                                type="text"
                                                maxlength="150"
                                                class="form-control form-control-sm"
                                                name="items[{{ $menu->id }}][notes]"
                                                placeholder="Catatan (opsional)"
                                                data-menu-note="{{ $menu->id }}"
                                                disabled
                                            >
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            <div class="d-flex justify-content-between align-items-center mt-4">
                                <div>
                                    <small class="text-muted d-block">Total</small>
                                    <strong class="fs-4" id="pesanTotal">Rp 0</strong>
                                </div>

                                <button type="submit" class="btn btn-myci-primary" id="pesanSubmit" disabled>
                                    Kirim Pesanan
                                </button>
                            </div>
                        </form>

                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
        (function () {
        const tambahBtn = document.getElementById('tambahPesananBtn');

        if (tambahBtn) {
            tambahBtn.addEventListener('click', function () {
                document.getElementById('ringkasanPesanan').classList.add('d-none');

                const area = document.getElementById('areaPesan');
                area.classList.remove('d-none');
                area.scrollIntoView({ behavior: 'smooth' });
            });
        }

        const checkboxes = document.querySelectorAll('[data-menu-checkbox]');
        const totalEl = document.getElementById('pesanTotal');
        const submitEl = document.getElementById('pesanSubmit');

        if (!totalEl || !submitEl) {
            return;
        }

        function update() {
            let total = 0;
            let selected = 0;

            checkboxes.forEach(function (checkbox) {
                const quantity = document.querySelector('[data-menu-quantity="' + checkbox.value + '"]');
                const note = document.querySelector('[data-menu-note="' + checkbox.value + '"]');

                quantity.disabled = !checkbox.checked;
                note.disabled = !checkbox.checked;

                if (checkbox.checked) {
                    selected++;
                    total += Number(checkbox.dataset.menuPrice) * Math.max(1, Number(quantity.value) || 1);
                }
            });

            totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
            submitEl.disabled = selected === 0;
        }

        checkboxes.forEach(function (checkbox) {
            checkbox.addEventListener('change', update);
        });

        document.querySelectorAll('[data-menu-quantity]').forEach(function (input) {
            input.addEventListener('input', update);
        });

        update();
    })();
</script>
@endpush