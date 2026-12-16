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
                            Pesanan Anda sedang disiapkan. Pembayaran dilakukan di kasir setelah selesai makan.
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
                    @elseif (! $isOpen)
                        <h1 class="section-title mb-2">{{ $table->displayName() }}</h1>
                        <p class="text-muted mb-0">
                            Kedai sedang tutup. Pemesanan dari meja belum dapat dilakukan saat ini.
                        </p>
                    @elseif (! $isFree)
                        <h1 class="section-title mb-2">{{ $table->displayName() }}</h1>
                        <p class="text-muted mb-0">
                            Meja ini belum bisa menerima pesanan saat ini. Silakan hubungi kasir untuk bantuan.
                        </p>
                    @else
                        <h1 class="section-title mb-2">{{ $table->displayName() }}</h1>
                        <div id="areaPesan" class="{{ session('queue_number') && session('order_summary') ? 'd-none' : '' }}">

                        <p class="text-muted mb-4">
                            Pilih menu, lalu kirim pesanan. Pembayaran dilakukan di kasir setelah selesai makan.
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

                            @foreach (['makanan' => 'Makanan', 'minuman' => 'Minuman'] as $categoryKey => $categoryLabel)
                            @php($groupMenus = $menus->where('category', $categoryKey))
                            @if ($groupMenus->isNotEmpty())
                            <h2 class="h5 fw-bold mt-4 mb-3">{{ $categoryLabel }}</h2>

                            <div class="row g-3">
                                @foreach ($groupMenus as $menu)
                                    <div class="col-6 col-lg-4">
                                        <div class="border rounded-3 h-100 overflow-hidden bg-white" data-menu-card>

                                            <label class="d-block position-relative mb-0" for="menu_{{ $menu->id }}" style="cursor: pointer;">
                                                <div class="ratio ratio-4x3 bg-light">
                                                    @if ($menu->image)
                                                        <img
                                                            src="{{ asset($menu->image) }}"
                                                            alt="{{ $menu->name }}"
                                                            class="w-100 h-100"
                                                            style="object-fit: cover;"
                                                            loading="lazy">
                                                    @else
                                                        <div class="d-flex align-items-center justify-content-center text-muted">
                                                            <i class="bi bi-image fs-1"></i>
                                                        </div>
                                                    @endif
                                                </div>

                                                <input
                                                    class="form-check-input position-absolute top-0 start-0 m-2"
                                                    style="width: 1.5rem; height: 1.5rem;"
                                                    type="checkbox"
                                                    name="items[{{ $menu->id }}][menu_id]"
                                                    value="{{ $menu->id }}"
                                                    id="menu_{{ $menu->id }}"
                                                    data-menu-checkbox
                                                    data-menu-name="{{ $menu->name }}"
                                                    data-menu-price="{{ (int) $menu->price }}"
                                                >

                                                <div class="p-2">
                                                    <strong class="d-block small">{{ $menu->name }}</strong>
                                                    <span class="text-muted small">{{ $menu->formattedPrice() }}</span>
                                                </div>
                                            </label>

                                            <div class="px-2 pb-2 d-none" data-menu-detail>
                                                <input
                                                    type="number"
                                                    min="1"
                                                    max="50"
                                                    value="1"
                                                    class="form-control form-control-sm mb-1"
                                                    name="items[{{ $menu->id }}][quantity]"
                                                    data-menu-quantity="{{ $menu->id }}"
                                                    disabled
                                                >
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
                            </div>
                            @endif
                            @endforeach

                            <div id="pesanRingkasan" class="border rounded-3 p-3 mt-4 d-none">
                                <h2 class="h6 fw-bold mb-3">Ringkasan Pesanan</h2>
                                <div id="pesanRingkasanList"></div>
                            </div>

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

                const summaryBox = document.getElementById('pesanRingkasan');
        const summaryList = document.getElementById('pesanRingkasanList');

        function update() {
            let total = 0;
            let selected = 0;

            if (summaryList) {
                summaryList.innerHTML = '';
            }

            checkboxes.forEach(function (checkbox) {
                const quantity = document.querySelector('[data-menu-quantity="' + checkbox.value + '"]');
                const note = document.querySelector('[data-menu-note="' + checkbox.value + '"]');

                quantity.disabled = !checkbox.checked;
                note.disabled = !checkbox.checked;

                const card = checkbox.closest('[data-menu-card]');
                card.querySelector('[data-menu-detail]').classList.toggle('d-none', !checkbox.checked);
                card.classList.toggle('border-success', checkbox.checked);
                card.classList.toggle('border-2', checkbox.checked);

                if (checkbox.checked) {
                    const qty = Math.max(1, Number(quantity.value) || 1);
                    const subtotal = Number(checkbox.dataset.menuPrice) * qty;

                    selected++;
                    total += subtotal;

                    if (summaryList) {
                        const row = document.createElement('div');
                        row.className = 'd-flex justify-content-between mb-1';

                        const nameEl = document.createElement('span');
                        nameEl.textContent = checkbox.dataset.menuName + ' × ' + qty;

                        const amountEl = document.createElement('span');
                        amountEl.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');

                        row.appendChild(nameEl);
                        row.appendChild(amountEl);
                        summaryList.appendChild(row);
                    }
                }
            });

            totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
            submitEl.disabled = selected === 0;

            if (summaryBox) {
                summaryBox.classList.toggle('d-none', selected === 0);
            }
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