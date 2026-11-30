@extends('layouts.utama')

@section(
    'title',
    ($isWalkIn ?? false)
        ? 'Pesanan Walk-In Kasir MYCI'
        : 'Buat Reservasi Manual Kasir MYCI'
)

@section(
    'meta_description',
    ($isWalkIn ?? false)
        ? 'Halaman kasir untuk membuat pesanan Walk-In MYCI Kedai Receh.'
        : 'Halaman kasir untuk membuat reservasi manual MYCI Kedai Receh.'
)

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="reservation-form-card">

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <span class="hero-badge mb-3">
                        @if ($isWalkIn)
                            <i class="bi bi-person-walking"></i>
                            Pesanan Walk-In
                        @else
                            <i class="bi bi-journal-plus"></i>
                            Reservasi Manual
                        @endif
                    </span>

                    <h1 class="section-title mb-2">
                        @if ($isWalkIn)
                            Buat Pesanan Walk-In
                        @else
                            Buat Reservasi Pelanggan
                        @endif
                    </h1>

                    <p class="text-muted mb-0">
                        @if ($isWalkIn)
                            Gunakan halaman ini untuk pelanggan yang datang langsung tanpa reservasi sebelumnya.
                        @else
                            Gunakan halaman ini jika pelanggan melakukan reservasi melalui WhatsApp atau telepon.
                        @endif
                    </p>
                </div>

                <a
                    href="{{ route('kasir.dashboard') }}"
                    class="btn btn-myci-outline"
                >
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
                    <strong>
                        {{ $isWalkIn ? 'Pesanan belum valid.' : 'Reservasi belum valid.' }}
                    </strong>

                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($favoriteMenus->isEmpty() && $otherMenus->isEmpty())
                <div class="alert alert-warning mb-4">
                    Tidak ada menu aktif yang tersedia.
                    Periksa kembali data menu.
                </div>
            @endif

            @php
                $oldItems = collect(old('items', request('items', [])))
                    ->filter(
                        fn ($item) =>
                            is_array($item)
                            && filled($item['menu_id'] ?? null)
                    )
                    ->keyBy(
                        fn ($item) => (int) $item['menu_id']
                    );

                $oldTableIds = collect(old('table_ids', []))
                    ->map(
                        fn ($id) => (int) $id
                    )
                    ->all();

                /*
                 * Walk-In selalu mengikuti tanggal dan jam
                 * yang diberikan Controller.
                 *
                 * Reservasi manual mempertahankan old input
                 * apabila validasi gagal.
                 */
                $displayDate = $isWalkIn
                    ? $selectedDate
                    : old('reservation_date', $selectedDate);

                $displayTime = $isWalkIn
                    ? $selectedTime
                    : old('reservation_time', $selectedTime);
            @endphp

            <form
                action="{{ route('kasir.reservasi-manual.store') }}"
                method="POST"
            >
                @csrf

                <input
                    type="hidden"
                    name="mode"
                    value="{{ $isWalkIn ? 'walk_in' : 'reservation' }}"
                >

                <div class="row g-4">

                    {{-- DATA PELANGGAN --}}
                    <div class="col-lg-6">
                        <h5 class="mb-3">
                            {{ $isWalkIn ? 'Catatan Pesanan' : 'Data Pelanggan' }}
                        </h5>

                        <div class="row g-3">

                            {{-- Walk-In tidak memakai nama, telepon, tanggal, jam, dan jumlah tamu --}}
                            @unless ($isWalkIn)
                            <div class="col-md-6">
                                <label
                                    for="customer_name"
                                    class="form-label"
                                >
                                    Nama Pelanggan
                                </label>

                                <input
                                    type="text"
                                    id="customer_name"
                                    name="customer_name"
                                    class="form-control"
                                    value="{{ old('customer_name', request('customer_name')) }}"
                                >
                            </div>

                            <div class="col-md-6">
                                <label
                                    for="customer_phone"
                                    class="form-label"
                                >
                                    Nomor Telepon
                                </label>

                                <input
                                    type="text"
                                    id="customer_phone"
                                    name="customer_phone"
                                    class="form-control"
                                    value="{{ old('customer_phone', request('customer_phone')) }}"
                                >
                            </div>

                            <div class="col-md-4">
                                <label
                                    for="reservation_date"
                                    class="form-label"
                                >
                                    Tanggal
                                </label>

                                <input
                                    type="date"
                                    id="reservation_date"
                                    name="reservation_date"
                                    class="form-control"
                                    min="{{ now('Asia/Jakarta')->toDateString() }}"
                                    value="{{ $displayDate }}"
                                    {{ $isWalkIn ? 'readonly' : '' }}
                                >
                            </div>

                            <div class="col-md-4">
                                <label
                                    for="reservation_time"
                                    class="form-label"
                                >
                                    Jam
                                </label>

                                <input
                                    type="time"
                                    id="reservation_time"
                                    name="reservation_time"
                                    class="form-control"
                                    value="{{ $displayTime }}"
                                    {{ $isWalkIn ? 'readonly' : '' }}
                                >
                            </div>

                            <div class="col-md-4">
                                <label
                                    for="guest_count"
                                    class="form-label"
                                >
                                    Jumlah Tamu
                                </label>

                                <input
                                    type="number"
                                    id="guest_count"
                                    name="guest_count"
                                    class="form-control"
                                    min="1"
                                    value="{{ old('guest_count', request('guest_count', 1)) }}"
                                >
                            </div>
                            @endunless

                            @if ($isWalkIn)
                                <div class="col-12">
                                    <div class="alert alert-info mb-0">
                                        <strong>Walk-In:</strong>
                                        tanggal dan jam tercatat otomatis
                                        saat pesanan disimpan.
                                    </div>
                                </div>
                            @else
                                <div class="col-12">
                                    <button
                                        type="button"
                                        id="checkAvailabilityButton"
                                        class="btn btn-myci-outline"
                                    >
                                        Cek Meja Tersedia
                                    </button>

                                    <small class="text-muted ms-md-2 d-block d-md-inline mt-2 mt-md-0">
                                        Wajib dicek setelah memilih tanggal dan jam.
                                    </small>
                                </div>
                            @endif

                            @unless ($isWalkIn)
                            <div class="col-12">
                                <label
                                    for="notes"
                                    class="form-label"
                                >
                                    Catatan
                                </label>

                                <textarea
                                    id="notes"
                                    name="notes"
                                    class="form-control"
                                    rows="3"
                                    placeholder="{{ $isWalkIn ? 'Contoh: es teh kurang manis' : '' }}"
                                >{{ old('notes', request('notes')) }}</textarea>
                            </div>
                            @endunless

                        </div>
                    </div>

                    {{-- PILIH MEJA --}}
                    <div class="col-lg-6" id="tableColumn">
                        <h5 class="mb-3">
                            Pilih Meja

                        @if (! $isSlotSelected)
                            <div class="alert alert-info mb-0">
                                Pilih tanggal dan jam reservasi,
                                lalu klik
                                <strong>Cek Meja Tersedia</strong>.
                                Meja tidak ditampilkan sebelum jadwal dicek.
                            </div>

                        @elseif (! $isWithinBusinessHours)
                            <div class="alert alert-warning mb-0">
                                @if ($isWalkIn)
                                    Pesanan Walk-In hanya dapat dibuat
                                    pada jam operasional 10:00 - 22:00.
                                @else
                                    Reservasi hanya bisa dilakukan
                                    antara jam 10:00 - 22:00.
                                    Silakan pilih jam lain.
                                @endif
                            </div>

                        @elseif ($isWalkIn)
                            {{-- Walk-In: semua meja tampil dengan status, meja digunakan tidak bisa dipilih --}}
                            <div class="row g-3">
                                @forelse ($allTables as $table)
                                    @php
                                        $isTableFree = in_array(
                                            $table->id,
                                            $availableTableIds,
                                            true
                                        );

                                        $tableInfo = $occupancy[$table->id] ?? null;
                                        $isUpcoming = ($tableInfo['state'] ?? null) === 'upcoming';
                                    @endphp

                                    <div class="col-md-6">
                                        <label class="border rounded-3 p-3 w-100 h-100 {{ $isTableFree ? '' : 'bg-light text-muted' }}">
                                            <div class="form-check">
                                                <input
                                                    class="form-check-input"
                                                    type="checkbox"
                                                    name="table_ids[]"
                                                    value="{{ $table->id }}"
                                                    id="table_{{ $table->id }}"
                                                    {{ $isTableFree ? '' : 'disabled' }}
                                                    {{ $isTableFree && in_array($table->id, $oldTableIds, true) ? 'checked' : '' }}
                                                >

                                                <span class="form-check-label">
                                                    <strong>
                                                        {{ $table->displayName() }}
                                                    </strong>

                                                    <span class="badge {{ $isTableFree ? 'bg-success' : ($isUpcoming ? 'bg-warning text-dark' : 'bg-secondary') }} ms-1">
                                                        @if ($isTableFree)
                                                            Meja tersedia
                                                        @elseif ($isUpcoming)
                                                            Dipesan jam {{ $tableInfo['time'] }}
                                                        @else
                                                            Meja digunakan
                                                        @endif
                                                    </span>

                                                    @if (($tableInfo['overtime'] ?? false) === true)
                                                        <span class="badge bg-danger ms-1">
                                                            Melebihi estimasi
                                                        </span>
                                                    @endif

                                                    <br>

                                                    <small class="text-muted">
                                                        Kapasitas
                                                        {{ $table->capacity }}
                                                        orang
                                                    </small>
                                                </span>
                                            </div>

                                            @if (! $isTableFree && ! $isUpcoming)
                                                <button
                                                    type="submit"
                                                    form="releaseTableForm"
                                                    formmethod="POST"
                                                    formaction="{{ route('kasir.meja.bebaskan', $table) }}"
                                                    class="btn btn-sm btn-myci-outline mt-2"
                                                >
                                                    Meja Tersedia
                                                </button>
                                            @endif
                                        </label>
                                    </div>
                                @empty
                                    <div class="col-12">
                                        <div class="alert alert-warning mb-0">
                                            Belum ada meja aktif.
                                        </div>
                                    </div>
                                @endforelse
                            </div>

                        @else
                            <div class="row g-3">
                                @forelse ($tables as $table)
                                    <div class="col-md-6">
                                        <label class="border rounded-3 p-3 w-100 h-100">
                                            <div class="form-check">
                                                <input
                                                    class="form-check-input"
                                                    type="checkbox"
                                                    name="table_ids[]"
                                                    value="{{ $table->id }}"
                                                    id="table_{{ $table->id }}"
                                                    {{ in_array($table->id, $oldTableIds, true) ? 'checked' : '' }}
                                                >

                                                <span class="form-check-label">
                                                    <strong>
                                                        {{ $table->displayName() }}
                                                    </strong>

                                                    <br>

                                                    <small class="text-muted">
                                                        Kapasitas
                                                        {{ $table->capacity }}
                                                        orang
                                                    </small>
                                                </span>
                                            </div>
                                        </label>
                                    </div>
                                @empty
                                    <div class="col-12">
                                        <div class="alert alert-warning mb-0">
                                            Tidak ada meja yang tersedia
                                            pada jadwal tersebut.
                                        </div>
                                    </div>
                                @endforelse
                            </div>
                        @endif
                    </div>

                    {{-- PILIH MENU --}}
                    <div class="col-12">
                        <hr class="my-2">

                        <h5 class="mb-3">
                            Pilih Menu
                        </h5>

                        @if ($favoriteMenus->isNotEmpty())
                            <h6 class="mb-3">
                                Menu Favorit
                            </h6>

                            <div class="row g-3 mb-4">
                                @foreach ($favoriteMenus as $menu)
                                    @php
                                        $selected = $oldItems->has(
                                            $menu->id
                                        );

                                        $quantity = $selected
                                            ? (
                                                $oldItems->get(
                                                    $menu->id
                                                )['quantity'] ?? 1
                                            )
                                            : '';
                                    @endphp

                                    <div class="col-md-6 col-lg-4">
                                        <div class="border rounded-3 p-3 h-100">

                                            <div class="form-check mb-3">
                                                <input
                                                    class="form-check-input manual-menu-checkbox"
                                                    type="checkbox"
                                                    id="menu_{{ $menu->id }}"
                                                    name="items[{{ $menu->id }}][menu_id]"
                                                    value="{{ $menu->id }}"
                                                    data-menu-checkbox
                                                    data-menu-price="{{ $menu->price }}"
                                                    {{ $selected ? 'checked' : '' }}
                                                >

                                                <label
                                                    class="form-check-label"
                                                    for="menu_{{ $menu->id }}"
                                                >
                                                    <strong>
                                                        {{ $menu->name }}
                                                    </strong>

                                                    <br>

                                                    <small class="text-muted">
                                                        {{ $menu->formattedPrice() }}
                                                    </small>
                                                </label>
                                            </div>

                                            <label
                                                class="form-label small"
                                                for="quantity_{{ $menu->id }}"
                                            >
                                                Jumlah
                                            </label>

                                            <input
                                                type="number"
                                                id="quantity_{{ $menu->id }}"
                                                name="items[{{ $menu->id }}][quantity]"
                                                class="form-control"
                                                min="1"
                                                value="{{ $quantity }}"
                                                data-menu-quantity="{{ $menu->id }}"
                                                {{ $selected ? '' : 'disabled' }}
                                            >

                                            @if ($isWalkIn)
                                                <input
                                                    type="text"
                                                    name="items[{{ $menu->id }}][notes]"
                                                    class="form-control form-control-sm mt-2"
                                                    maxlength="150"
                                                    placeholder="Catatan (opsional)"
                                                    value="{{ $selected ? ($oldItems->get($menu->id)['notes'] ?? '') : '' }}"
                                                    data-menu-note="{{ $menu->id }}"
                                                    {{ $selected ? '' : 'disabled' }}
                                                >
                                            @endif

                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if ($otherMenus->isNotEmpty())
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0">
                                    Menu Lainnya
                                </h6>

                                <button
                                    class="btn btn-sm btn-myci-outline"
                                    type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#otherMenus"
                                    aria-expanded="false"
                                    aria-controls="otherMenus"
                                >
                                    Lihat Menu Lainnya
                                </button>
                            </div>

                            <div
                                class="collapse {{ collect(old('items', []))->isNotEmpty() ? 'show' : '' }}"
                                id="otherMenus"
                            >
                                <div class="row g-3 mb-4">
                                    @foreach ($otherMenus as $menu)
                                        @php
                                            $selected = $oldItems->has(
                                                $menu->id
                                            );

                                            $quantity = $selected
                                                ? (
                                                    $oldItems->get(
                                                        $menu->id
                                                    )['quantity'] ?? 1
                                                )
                                                : '';
                                        @endphp

                                        <div class="col-md-6 col-lg-4">
                                            <div class="border rounded-3 p-3 h-100">

                                                <div class="form-check mb-3">
                                                    <input
                                                        class="form-check-input manual-menu-checkbox"
                                                        type="checkbox"
                                                        id="menu_{{ $menu->id }}"
                                                        name="items[{{ $menu->id }}][menu_id]"
                                                        value="{{ $menu->id }}"
                                                        data-menu-checkbox
                                                        data-menu-price="{{ $menu->price }}"
                                                        {{ $selected ? 'checked' : '' }}
                                                    >

                                                    <label
                                                        class="form-check-label"
                                                        for="menu_{{ $menu->id }}"
                                                    >
                                                        <strong>
                                                            {{ $menu->name }}
                                                        </strong>

                                                        <br>

                                                        <small class="text-muted">
                                                            {{ $menu->formattedPrice() }}
                                                        </small>
                                                    </label>
                                                </div>

                                                <label
                                                    class="form-label small"
                                                    for="quantity_{{ $menu->id }}"
                                                >
                                                    Jumlah
                                                </label>

                                                <input
                                                    type="number"
                                                    id="quantity_{{ $menu->id }}"
                                                    name="items[{{ $menu->id }}][quantity]"
                                                    class="form-control"
                                                    min="1"
                                                    value="{{ $quantity }}"
                                                    data-menu-quantity="{{ $menu->id }}"
                                                    {{ $selected ? '' : 'disabled' }}
                                                >

                                                @if ($isWalkIn)
                                                    <input
                                                        type="text"
                                                        name="items[{{ $menu->id }}][notes]"
                                                        class="form-control form-control-sm mt-2"
                                                        maxlength="150"
                                                        placeholder="Catatan (opsional)"
                                                        value="{{ $selected ? ($oldItems->get($menu->id)['notes'] ?? '') : '' }}"
                                                        data-menu-note="{{ $menu->id }}"
                                                        {{ $selected ? '' : 'disabled' }}
                                                    >
                                                @endif

                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                    </div>
                </div>

                @if ($isWalkIn)
                    <div class="row g-4 mt-1">
                        <div class="col-12">
                            <hr class="my-2">

                            <h5 class="mb-3">
                                Pembayaran
                            </h5>

                            <div class="row g-3 align-items-start">
                                <div class="col-md-6">
                                    <label class="form-label d-block">
                                        Metode Pembayaran
                                    </label>

                                    <div class="form-check form-check-inline">
                                        <input
                                            class="form-check-input"
                                            type="radio"
                                            name="payment_method"
                                            id="payment_method_cash"
                                            value="cash"
                                            data-payment-method
                                            {{ old('payment_method', 'cash') === 'cash' ? 'checked' : '' }}
                                        >

                                        <label
                                            class="form-check-label"
                                            for="payment_method_cash"
                                        >
                                            Cash
                                        </label>
                                    </div>

                                    <div class="form-check form-check-inline">
                                        <input
                                            class="form-check-input"
                                            type="radio"
                                            name="payment_method"
                                            id="payment_method_qris"
                                            value="qris"
                                            data-payment-method
                                            {{ old('payment_method') === 'qris' ? 'checked' : '' }}
                                        >

                                        <label
                                            class="form-check-label"
                                            for="payment_method_qris"
                                        >
                                            QRIS
                                        </label>
                                    </div>

                                    <div id="cashFields" class="mt-3">
                                        <label
                                            for="cash_received"
                                            class="form-label"
                                        >
                                            Uang Diterima
                                        </label>

                                        <input
                                            type="number"
                                            id="cash_received"
                                            name="cash_received"
                                            class="form-control"
                                            min="0"
                                            step="500"
                                            value="{{ old('cash_received') }}"
                                        >
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="border rounded-3 p-3 h-100">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Total Tagihan</span>

                                            <strong id="walkInTotalDisplay">
                                                Rp 0
                                            </strong>
                                        </div>

                                        <div class="d-flex justify-content-between" id="walkInChangeRow">
                                            <span>Kembalian</span>

                                            <strong id="walkInChangeDisplay">
                                                Rp 0
                                            </strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="reservation-disclaimer mt-4 mb-0">
                    @if ($isWalkIn)
                        <strong>Walk-In:</strong>
                        meja yang dipilih akan tercatat sebagai meja
                        yang digunakan pelanggan pada jadwal saat ini
                        dan ikut diperhitungkan dalam pengecekan bentrok meja.
                    @else
                        <strong>Catatan:</strong>
                        setelah reservasi manual dibuat,
                        meja tidak dikunci permanen.
                        Meja dianggap tidak tersedia apabila
                        jadwalnya bentrok dengan reservasi lain.
                    @endif
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button
                        type="submit"
                        id="walkInSubmitButton"
                        class="btn btn-myci-primary"
                        {{
                            ! $isSlotSelected
                            || ! $isWithinBusinessHours
                            || $tables->isEmpty()
                            || (
                                $favoriteMenus->isEmpty()
                                && $otherMenus->isEmpty()
                            )
                                ? 'disabled'
                                : ''
                        }}
                    >
                        @if ($isWalkIn)
                            Simpan Pesanan Walk-In
                        @else
                            Simpan Reservasi Manual
                        @endif
                    </button>
                </div>

            </form>

            {{-- Form untuk tombol "Meja Tersedia" (tidak boleh di dalam form utama) --}}
            <form id="releaseTableForm" method="POST">
                @csrf
            </form>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
    const checkAvailabilityButton =
        document.getElementById('checkAvailabilityButton');

    const dateInput =
        document.getElementById('reservation_date');

    const timeInput =
        document.getElementById('reservation_time');

    if (
        checkAvailabilityButton
        && dateInput
        && timeInput
    ) {
        checkAvailabilityButton.addEventListener(
            'click',
            function () {
                if (
                    !dateInput.value
                    || !timeInput.value
                ) {
                    alert(
                        'Pilih tanggal dan jam reservasi terlebih dahulu.'
                    );

                    return;
                }

                const url = new URL(window.location.href);
                url.searchParams.set('reservation_date', dateInput.value);
                url.searchParams.set('reservation_time', timeInput.value);

                checkAvailabilityButton.disabled = true;
                checkAvailabilityButton.textContent = 'Memeriksa...';

                fetch(url.toString())
                    .then(function (response) { return response.text(); })
                    .then(function (html) {
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const newColumn = doc.getElementById('tableColumn');
                        const newSubmit = doc.getElementById('walkInSubmitButton');

                        if (newColumn) {
                            document.getElementById('tableColumn').innerHTML =
                                newColumn.innerHTML;
                        }

                        const submit = document.getElementById('walkInSubmitButton');
                        if (submit && newSubmit) {
                            submit.disabled = newSubmit.disabled;
                        }

                        history.replaceState(null, '', url.toString());
                    })
                    .catch(function () {
                        alert('Gagal memeriksa meja. Coba lagi.');
                    })
                    .finally(function () {
                        checkAvailabilityButton.disabled = false;
                        checkAvailabilityButton.textContent = 'Cek Meja Tersedia';
                    });

                url.searchParams.set(
                    'reservation_date',
                    dateInput.value
                );

                url.searchParams.set(
                    'reservation_time',
                    timeInput.value
                );

                // Simpan isian lain agar tidak hilang saat halaman dimuat ulang
                ['customer_name', 'customer_phone', 'guest_count', 'notes']
                    .forEach(function (field) {
                        const input = document.getElementById(field);

                        if (input && input.value) {
                            url.searchParams.set(field, input.value);
                        }
                    });

                document
                    .querySelectorAll('[data-menu-checkbox]:checked')
                    .forEach(function (checkbox) {
                        const id = checkbox.value;
                        const quantity = document.querySelector(
                            '[data-menu-quantity="' + id + '"]'
                        );

                        url.searchParams.set(
                            'items[' + id + '][menu_id]',
                            id
                        );

                        url.searchParams.set(
                            'items[' + id + '][quantity]',
                            quantity && quantity.value ? quantity.value : 1
                        );
                    });

                window.location.href =
                    url.toString();
            }
        );
    }

    document
        .querySelectorAll('[data-menu-checkbox]')
        .forEach(function (checkbox) {
            checkbox.addEventListener(
                'change',
                function () {
                    const quantityInput =
                        document.querySelector(
                            '[data-menu-quantity="'
                            + checkbox.value
                            + '"]'
                        );

                    const noteInput =
                        document.querySelector(
                            '[data-menu-note="'
                            + checkbox.value
                            + '"]'
                        );

                    if (noteInput) {
                        noteInput.disabled = !checkbox.checked;

                        if (!checkbox.checked) {
                            noteInput.value = '';
                        }
                    }

                    if (checkbox.checked) {
                        if (quantityInput) {
                            quantityInput.disabled = false;

                            if (!quantityInput.value) {
                                quantityInput.value = 1;
                            }
                        }
                    } else {
                        if (quantityInput) {
                            quantityInput.value = '';
                            quantityInput.disabled = true;
                        }
                    }

                    updateWalkInSummary();
                }
            );
        });

    function formatRupiah(value) {
        const rounded = Math.round(value || 0);

        return 'Rp ' + rounded.toLocaleString('id-ID');
    }

    function computeWalkInTotal() {
        let total = 0;

        document
            .querySelectorAll('[data-menu-checkbox]')
            .forEach(function (checkbox) {
                if (!checkbox.checked) {
                    return;
                }

                const price = parseFloat(
                    checkbox.dataset.menuPrice || '0'
                );

                const quantityInput =
                    document.querySelector(
                        '[data-menu-quantity="'
                        + checkbox.value
                        + '"]'
                    );

                const quantity = quantityInput
                    ? parseInt(quantityInput.value || '0', 10)
                    : 0;

                total += price * quantity;
            });

        return total;
    }

    function updateWalkInSummary() {
        const totalDisplay =
            document.getElementById('walkInTotalDisplay');

        if (!totalDisplay) {
            return;
        }

        const total = computeWalkInTotal();

        totalDisplay.textContent = formatRupiah(total);

        const cashInput =
            document.getElementById('cash_received');

        const cashFields =
            document.getElementById('cashFields');

        const changeRow =
            document.getElementById('walkInChangeRow');

        const changeDisplay =
            document.getElementById('walkInChangeDisplay');

        const submitButton =
            document.getElementById('walkInSubmitButton');

        const selectedMethod =
            document.querySelector(
                '[data-payment-method]:checked'
            );

        const isCash =
            selectedMethod
                ? selectedMethod.value === 'cash'
                : true;

        if (cashFields) {
            cashFields.style.display =
                isCash ? '' : 'none';
        }

        if (changeRow) {
            changeRow.style.display =
                isCash ? '' : 'none';
        }

        let hasEnoughCash = true;

        if (isCash && cashInput) {
            const cashReceived =
                parseFloat(cashInput.value || '0');

            const change = cashReceived - total;

            hasEnoughCash =
                total > 0 && change >= 0;

            if (changeDisplay) {
                changeDisplay.textContent =
                    formatRupiah(Math.max(change, 0));
            }
        }

        if (submitButton) {
            submitButton.disabled =
                total <= 0 || (isCash && !hasEnoughCash);
        }
    }

    document
        .querySelectorAll('[data-menu-quantity]')
        .forEach(function (input) {
            input.addEventListener('input', updateWalkInSummary);
        });

    document
        .querySelectorAll('[data-payment-method]')
        .forEach(function (radio) {
            radio.addEventListener('change', updateWalkInSummary);
        });

    const cashReceivedInput =
        document.getElementById('cash_received');

    if (cashReceivedInput) {
        cashReceivedInput.addEventListener(
            'input',
            updateWalkInSummary
        );
    }

    updateWalkInSummary();
</script>
@endpush