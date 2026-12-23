@extends('layouts.utama')

@section('title', 'Reservasi MYCI - Kedai Receh')
@section('meta_description', 'Reservasi meja MYCI Kedai Receh. Pilih jadwal, cek meja tersedia, pilih menu, dan simpan reservasi.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="hero-badge mb-3">
                <i class="bi bi-calendar2-check"></i>
                Reservasi MYCI
            </span>

            <h1 class="section-title">
                Buat Reservasi Meja
            </h1>

            <p class="section-subtitle">
                Pilih tanggal dan jam terlebih dahulu agar sistem menampilkan meja yang benar-benar tersedia.
                Durasi penggunaan meja dihitung {{ $reservationDurationMinutes }} menit.
            </p>
        </div>

        <div class="row g-4 align-items-start justify-content-center">
            <div class="col-lg-10 col-xl-9">
                <div class="reservation-form-card">

                    <form
                        id="reservationForm"
                        action="{{ route('reservasi.store') }}"
                        method="POST">
                        @csrf

                        @if (session('success'))
                        <div class="alert alert-success mb-4">
                            {{ session('success') }}
                        </div>
                        @endif

                        @if ($errors->any())
                        <div class="alert alert-danger mb-4">
                            <strong>Reservasi belum dapat diproses.</strong>

                            <ul class="mb-0 mt-2">
                                @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif

                        @php
                        $displayDate = old('reservation_date', $selectedDate);
                        $displayTime = old('reservation_time', $selectedTime);
                        $extraSeats = \App\Services\PembuatReservasi::EXTRA_SEATS_PER_TABLE;
                        @endphp

                        {{-- DATA PELANGGAN --}}
                        <div class="mb-4">
                            <h4 class="reservation-group-title">
                                Data Pelanggan
                            </h4>

                            <div class="row g-3">

                                <div class="col-md-6">
                                    <label for="customer_name" class="form-label">
                                        Nama Pelanggan
                                    </label>

                                    <input
                                        type="text"
                                        id="customer_name"
                                        name="customer_name"
                                        class="form-control"
                                        value="{{ old('customer_name') }}"
                                        placeholder="Masukkan nama pelanggan"
                                        autocomplete="name">
                                </div>

                                <div class="col-md-6">
                                    <label for="customer_phone" class="form-label">
                                        Nomor Telepon
                                    </label>

                                    <input
                                        type="text"
                                        id="customer_phone"
                                        name="customer_phone"
                                        class="form-control"
                                        value="{{ old('customer_phone') }}"
                                        autocomplete="tel">
                                </div>

                                <div class="col-md-4">
                                    <label for="reservation_date" class="form-label">
                                        Tanggal Reservasi
                                    </label>

                                    <input
                                        type="date"
                                        id="reservation_date"
                                        name="reservation_date"
                                        class="form-control"
                                        min="{{ now('Asia/Jakarta')->toDateString() }}"
                                        value="{{ $displayDate }}">
                                </div>

                                <div class="col-md-4">
                                    <label for="reservation_time" class="form-label">
                                        Jam Reservasi
                                    </label>

                                    <input
                                        type="time"
                                        id="reservation_time"
                                        name="reservation_time"
                                        class="form-control"
                                        value="{{ $displayTime }}">
                                </div>

                                <div class="col-md-4">
                                    <label for="guest_count" class="form-label">
                                        Jumlah Tamu
                                    </label>

                                    <input
                                        type="number"
                                        id="guest_count"
                                        name="guest_count"
                                        class="form-control"
                                        min="1"
                                        value="{{ old('guest_count') }}">
                                </div>

                                <div class="col-12">
                                    <button
                                        type="button"
                                        id="checkAvailabilityButton"
                                        class="btn btn-myci-outline">
                                        Cek Meja Tersedia
                                    </button>

                                    <small class="text-muted ms-md-2 d-block d-md-inline mt-2 mt-md-0">
                                        Wajib dicek setelah memilih tanggal dan jam.
                                    </small>
                                </div>

                            </div>
                        </div>

                        <hr class="my-4">

                        {{-- PILIH MEJA --}}
                        <div class="mb-4">
                            <h4 class="reservation-group-title">
                                Pilih Meja
                            </h4>

                            <div id="tableArea">
                            @if (! $isSlotSelected)
                            <div class="alert alert-info mb-0">
                                Pilih tanggal dan jam reservasi, lalu klik
                                <strong>Cek Meja Tersedia</strong>.

                                Meja tidak ditampilkan sebelum jadwal dicek.
                            </div>
                            @elseif (! $isWithinBusinessHours)
                            <div class="alert alert-warning mb-0">
                                @if (\App\Models\RestaurantSetting::isClosedOn((string) $selectedDate))
                                    Kedai tutup pada tanggal ini. Silakan pilih tanggal lain.
                                @else
                                    Reservasi hanya bisa dilakukan antara jam {{ \App\Models\RestaurantSetting::operatingHoursLabel() }}. Silakan pilih jam lain.
                                @endif
                            </div>
                            @else
                            <p class="text-muted mb-3">
                                Meja berikut tersedia untuk tanggal
                                {{ $selectedDate }}
                                pukul
                                {{ $selectedTime }}.
                            </p>

                            <div class="reservation-table-grid">
                                @forelse ($tables as $table)
                                <div class="reservation-choice">
                                    <input
                                        type="checkbox"
                                        id="table_{{ $table->id }}"
                                        name="table_ids[]"
                                        value="{{ $table->id }}"
                                        data-capacity="{{ $table->capacity }}"
                                        class="reservation-option-input"
                                        {{ in_array($table->id, old('table_ids', [])) ? 'checked' : '' }}>

                                    <label for="table_{{ $table->id }}">
                                        <strong>
                                            {{ $table->displayName() }}
                                        </strong>

                                        <small>
                                            Kapasitas {{ $table->capacity }} orang (bisa +{{ $extraSeats }} kursi)
                                        </small>
                                    </label>
                                </div>
                                @empty
                                <div class="alert alert-warning mb-0">
                                    Tidak ada meja yang tersedia pada tanggal
                                    dan jam tersebut. Pilih jadwal lain.
                                </div>
                                @endforelse
                            </div>

                            <div id="capacityInfo" class="d-none"></div>
                            @endif
                            </div>

                        </div>

                        <hr class="my-4">

                        {{-- PILIH MENU --}}
                        @php
                        $allMenus = $favoriteMenus->concat($otherMenus);

                        $menuGroups = [
                            \App\Models\Menu::CATEGORY_FOOD => 'Makanan',
                            \App\Models\Menu::CATEGORY_DRINK => 'Minuman',
                        ];
                        @endphp

                        <div class="mb-4">
                            <h4 class="reservation-group-title">
                                Pilih Menu
                            </h4>

                            <p class="text-muted mb-3">
                                Pilih minimal satu menu dan tentukan jumlah pesanan.
                            </p>

                            @if ($allMenus->isEmpty())
                            <div class="alert alert-warning mb-0">
                                Belum ada menu yang tersedia.
                            </div>
                            @else
                            @foreach ($menuGroups as $categoryKey => $categoryLabel)
                            @php
                            $groupMenus = $allMenus->where('category', $categoryKey);
                            @endphp

                            @if ($groupMenus->isNotEmpty())
                            <h5 class="fw-bold mt-4 mb-3">{{ $categoryLabel }}</h5>

                            <div class="reservation-menu-grid">
                                @foreach ($groupMenus as $menu)
                                @php
                                $isMenuChecked =
                                old('items.' . $menu->id . '.menu_id') !== null;
                                @endphp

                                <div class="reservation-menu-item">
                                    <input
                                        type="checkbox"
                                        id="menu_{{ $menu->id }}"
                                        name="items[{{ $menu->id }}][menu_id]"
                                        value="{{ $menu->id }}"
                                        class="reservation-menu-checkbox"
                                        data-menu-checkbox
                                        data-menu-id="{{ $menu->id }}"
                                        data-menu-name="{{ $menu->name }}"
                                        data-menu-price="{{ (int) $menu->price }}"
                                        {{ $isMenuChecked ? 'checked' : '' }}>

                                    <label
                                        for="menu_{{ $menu->id }}"
                                        class="reservation-menu-card-clean">

                                        <span class="d-block w-100 bg-light rounded-3 overflow-hidden mb-2" style="aspect-ratio: 4 / 3;">
                                            @if ($menu->image)
                                                <img
                                                    src="{{ asset($menu->image) }}"
                                                    alt="{{ $menu->name }}"
                                                    class="w-100 h-100 d-block"
                                                    style="object-fit: cover;"
                                                    loading="lazy">
                                            @else
                                                <span class="d-flex align-items-center justify-content-center h-100 text-muted">
                                                    <i class="bi bi-image fs-1"></i>
                                                </span>
                                            @endif
                                        </span>

                                        <span class="reservation-menu-checkmark">
                                            <i class="bi bi-check-lg"></i>
                                        </span>

                                        <span class="reservation-menu-info">
                                            @if ($menu->is_featured)
                                            <span class="badge bg-warning text-dark mb-2 align-self-start">
                                                Menu Favorit
                                            </span>
                                            @endif

                                            <strong>
                                                {{ $menu->name }}
                                            </strong>

                                            @if ($menu->description)
                                            <small>
                                                {{ $menu->description }}
                                            </small>
                                            @endif

                                            <span class="reservation-menu-price">
                                                {{ $menu->formattedPrice() }}
                                            </span>
                                        </span>
                                    </label>

                                    <div class="reservation-menu-quantity">
                                        <label for="quantity_{{ $menu->id }}">
                                            Jumlah pesanan
                                        </label>

                                        <input
                                            type="number"
                                            id="quantity_{{ $menu->id }}"
                                            name="items[{{ $menu->id }}][quantity]"
                                            min="1"
                                            placeholder="Belum dipilih"
                                            value="{{ $isMenuChecked ? old('items.' . $menu->id . '.quantity', 1) : '' }}"
                                            data-menu-quantity
                                            data-menu-id="{{ $menu->id }}"
                                            {{ $isMenuChecked ? '' : 'disabled' }}>
                                    </div>

                                    <div class="reservation-menu-quantity">
                                        <label for="notes_{{ $menu->id }}">
                                            Catatan (opsional)
                                        </label>

                                        <input
                                            type="text"
                                            id="notes_{{ $menu->id }}"
                                            name="items[{{ $menu->id }}][notes]"
                                            maxlength="150"
                                            placeholder="Catatan (opsional)"
                                            value="{{ $isMenuChecked ? old('items.' . $menu->id . '.notes') : '' }}"
                                            data-menu-note
                                            data-menu-id="{{ $menu->id }}"
                                            {{ $isMenuChecked ? '' : 'disabled' }}>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            @endif
                            @endforeach
                            @endif
                        </div>

                        <hr class="my-4">

                        <div class="mt-4">
                                <label for="notes" class="form-label">
                                    Catatan Tambahan
                                </label>

                                <textarea
                                    id="notes"
                                    name="notes"
                                    class="form-control"
                                    rows="3">
                                    {{ old('notes') }}</textarea>
                            </div>

                        <hr class="my-4">

                        {{-- PILIH PEMBAYARAN --}}
                        <div class="mb-4">
                            <h4 class="reservation-group-title">
                                Pilih Pembayaran
                            </h4>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="reservation-choice h-100">
                                        <input
                                            type="radio"
                                            id="payment_option_dp"
                                            name="payment_option"
                                            value="{{ \App\Models\Reservation::PAYMENT_OPTION_DP }}"
                                            class="reservation-option-input"
                                            data-payment-option
                                            required
                                            {{ old('payment_option') === \App\Models\Reservation::PAYMENT_OPTION_DP ? 'checked' : '' }}>

                                        <label for="payment_option_dp" class="h-100">
                                            <strong>Bayar DP</strong>

                                            <small class="d-block mt-2">
                                                @if ($setting)
                                                    {{ $setting->dp_percentage }}% dari total,
                                                    minimal Rp {{ number_format((float) $setting->minimum_dp_amount, 0, ',', '.') }}.
                                                @else
                                                    30% dari total, minimal Rp 25.000.
                                                @endif
                                            </small>
                                        </label>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="reservation-choice h-100">
                                        <input
                                            type="radio"
                                            id="payment_option_full"
                                            name="payment_option"
                                            value="{{ \App\Models\Reservation::PAYMENT_OPTION_FULL }}"
                                            class="reservation-option-input"
                                            data-payment-option
                                            required
                                            {{ old('payment_option') === \App\Models\Reservation::PAYMENT_OPTION_FULL ? 'checked' : '' }}>

                                        <label for="payment_option_full" class="h-100">
                                            <strong>Bayar Lunas</strong>

                                            <small class="d-block mt-2">
                                                Bayar seluruh total reservasi melalui Midtrans.
                                            </small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="reservation-disclaimer mb-4">
                            <strong>Syarat dan Ketentuan Pembatalan:</strong>

                            pembatalan hanya dapat dilakukan melalui Kasir MYCI
                            paling lambat
                            <strong>{{ \App\Models\RestaurantSetting::main()?->cancellation_cutoff_hours ?? \App\Services\KebijakanPembayaran::DEFAULT_CANCELLATION_CUTOFF_HOURS }} jam</strong>
                            sebelum jadwal reservasi. Jika dibatalkan dalam batas
                            waktu tersebut, pembayaran dikembalikan 100%. Jika
                            melewati batas waktu, pembayaran lunas
                            dan DP tidak dikembalikan. Dengan melanjutkan
                            pembayaran, Anda menyetujui ketentuan ini.
                        </div>

                        <div id="orderSummary" class="border rounded-3 p-3 mb-4 d-none">
                            <h5 class="h6 fw-bold mb-3">Ringkasan Pesanan</h5>

                            <div id="orderSummaryList"></div>

                            <hr class="my-2">

                            <div class="d-flex justify-content-between">
                                <strong>Total</strong>
                                <strong id="orderSummaryTotal">Rp 0</strong>
                            </div>
                        </div>

                        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                            <div class="reservation-submit-note">
                                Pastikan jadwal, meja, dan menu sudah benar sebelum
                                melanjutkan pembayaran.
                            </div>

                            <button
                                type="submit"
                                id="reservationSubmitButton"
                                class="btn btn-myci-primary">
                                Lanjut ke Pembayaran
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const draftKey = 'myci_public_reservation_draft';

        const form = document.getElementById('reservationForm');

        const checkAvailabilityButton =
            document.getElementById('checkAvailabilityButton');

        const customerNameInput =
            document.getElementById('customer_name');

        const customerPhoneInput =
            document.getElementById('customer_phone');

        const dateInput =
            document.getElementById('reservation_date');

        const timeInput =
            document.getElementById('reservation_time');

        const guestCountInput =
            document.getElementById('guest_count');

        const notesInput =
            document.getElementById('notes');

        const paymentOptions = Array.from(
            document.querySelectorAll('[data-payment-option]')
        );

        const menuCheckboxes = Array.from(
            document.querySelectorAll('[data-menu-checkbox]')
        );

        /**
         * Mengambil input jumlah berdasarkan ID menu.
         */
        function getQuantityInput(menuId) {
            return document.querySelector(
                '[data-menu-quantity][data-menu-id="' + menuId + '"]'
            );
        }

        function getNoteInput(menuId) {
            return document.querySelector(
                '[data-menu-note][data-menu-id="' + menuId + '"]'
            );
        }

        function syncNoteState(checkbox) {
            const noteInput = getNoteInput(checkbox.dataset.menuId);

            if (!noteInput) {
                return;
            }

            if (checkbox.checked) {
                noteInput.disabled = false;
            } else {
                noteInput.disabled = true;
                noteInput.value = '';
            }
        }

        /**
         * Mengaktifkan atau menonaktifkan input jumlah menu.
         */
        function syncQuantityState(checkbox) {
            const menuId = checkbox.dataset.menuId;
            const quantityInput = getQuantityInput(menuId);

            if (!quantityInput) {
                return;
            }

            if (checkbox.checked) {
                quantityInput.disabled = false;

                if (
                    !quantityInput.value ||
                    Number(quantityInput.value) < 1
                ) {
                    quantityInput.value = 1;
                }
            } else {
                quantityInput.disabled = true;
                quantityInput.value = '';
            }
        }

        /**
         * Mengumpulkan menu yang dipilih.
         */
        function collectSelectedMenus() {
            return menuCheckboxes
                .filter(function(checkbox) {
                    return checkbox.checked;
                })
                .map(function(checkbox) {
                    const menuId = checkbox.dataset.menuId;
                    const quantityInput = getQuantityInput(menuId);

                    const noteInput = getNoteInput(menuId);

                    return {
                        menu_id: menuId,
                        quantity: quantityInput && quantityInput.value ?
                            quantityInput.value :
                            1,
                        notes: noteInput ? noteInput.value : ''
                    };
                });
        }

        /**
         * Menyimpan isian form sementara ke browser.
         *
         * Data tidak dimasukkan ke URL sehingga nomor telepon
         * tidak terlihat pada alamat halaman.
         */
        function saveDraft() {
            const draft = {
                customer_name: customerNameInput ?
                    customerNameInput.value :
                    '',

                customer_phone: customerPhoneInput ?
                    customerPhoneInput.value :
                    '',

                guest_count: guestCountInput ?
                    guestCountInput.value :
                    '',

                notes: notesInput ?
                    notesInput.value :
                    '',

                payment_option: paymentOptions
                    .find(function(option) {
                        return option.checked;
                    })?.value || '',

                items: collectSelectedMenus()
            };

            try {
                sessionStorage.setItem(
                    draftKey,
                    JSON.stringify(draft)
                );
            } catch (error) {
                console.warn(
                    'Data reservasi sementara tidak dapat disimpan.',
                    error
                );
            }
        }

        /**
         * Mengambil kembali isian setelah pengecekan meja.
         */
        function restoreDraft() {
            const savedDraft =
                sessionStorage.getItem(draftKey);

            if (!savedDraft) {
                return;
            }

            let draft;

            try {
                draft = JSON.parse(savedDraft);
            } catch (error) {
                sessionStorage.removeItem(draftKey);
                return;
            }

            /*
             * Input dari old() Laravel tetap diprioritaskan.
             * Draft browser hanya mengisi input yang masih kosong.
             */
            if (
                customerNameInput &&
                !customerNameInput.value
            ) {
                customerNameInput.value =
                    draft.customer_name || '';
            }

            if (
                customerPhoneInput &&
                !customerPhoneInput.value
            ) {
                customerPhoneInput.value =
                    draft.customer_phone || '';
            }

            if (
                guestCountInput &&
                !guestCountInput.value
            ) {
                guestCountInput.value =
                    draft.guest_count || '';
            }

            if (
                notesInput &&
                !notesInput.value
            ) {
                notesInput.value =
                    draft.notes || '';
            }

            const hasLaravelPaymentInput =
                paymentOptions.some(function(option) {
                    return option.checked;
                });

            if (
                !hasLaravelPaymentInput
                && draft.payment_option
            ) {
                const savedPaymentOption =
                    paymentOptions.find(function(option) {
                        return option.value === draft.payment_option;
                    });

                if (savedPaymentOption) {
                    savedPaymentOption.checked = true;
                }
            }

            /*
             * Periksa apakah Laravel sudah mengembalikan pilihan menu
             * melalui old().
             */
            const hasLaravelMenuInput =
                menuCheckboxes.some(function(checkbox) {
                    return checkbox.checked;
                });

            /*
             * Draft browser hanya digunakan jika tidak ada pilihan
             * menu dari old() Laravel.
             */
            if (
                !hasLaravelMenuInput &&
                Array.isArray(draft.items)
            ) {
                draft.items.forEach(function(item) {
                    const checkbox =
                        document.querySelector(
                            '[data-menu-checkbox][data-menu-id="' +
                            item.menu_id +
                            '"]'
                        );

                    const quantityInput =
                        getQuantityInput(item.menu_id);

                    if (!checkbox) {
                        return;
                    }

                    checkbox.checked = true;

                    if (quantityInput) {
                        quantityInput.disabled = false;
                        quantityInput.value =
                            item.quantity || 1;
                    }

                    const noteInput = getNoteInput(item.menu_id);

                    if (noteInput) {
                        noteInput.disabled = false;
                        noteInput.value = item.notes || '';
                    }
                });
            }
        }

        /**
         * Draft hanya dikembalikan saat halaman dibuka
         * setelah tombol cek meja ditekan.
         */
        const currentUrl =
            new URL(window.location.href);

        const isAvailabilityCheck =
            currentUrl.searchParams.has('reservation_date') &&
            currentUrl.searchParams.has('reservation_time');

        if (isAvailabilityCheck) {
            restoreDraft();
        } else if (!$errorsExist()) {
            /*
             * Bersihkan draft lama ketika membuka halaman reservasi
             * dari awal, bukan setelah pengecekan meja.
             */
            sessionStorage.removeItem(draftKey);
        }

        /**
         * Mengecek apakah halaman sedang menampilkan error validasi.
         */
        function $errorsExist() {
            return document.querySelector(
                '.alert.alert-danger'
            ) !== null;
        }

        /**
         * Atur status seluruh input jumlah menu.
         */
        menuCheckboxes.forEach(function(checkbox) {
            syncQuantityState(checkbox);
            syncNoteState(checkbox);

            const noteField = getNoteInput(checkbox.dataset.menuId);

            if (noteField) {
                noteField.addEventListener('input', saveDraft);
            }

            checkbox.addEventListener(
                'change',
                function() {
                    syncQuantityState(checkbox);
                    syncNoteState(checkbox);
                    saveDraft();
                }
            );

            const menuId =
                checkbox.dataset.menuId;

            const quantityInput =
                getQuantityInput(menuId);

            if (quantityInput) {
                quantityInput.addEventListener(
                    'input',
                    saveDraft
                );

                quantityInput.addEventListener(
                    'change',
                    saveDraft
                );
            }
        });

        paymentOptions.forEach(function(option) {
            option.addEventListener('change', saveDraft);
        });

        /**
         * Simpan perubahan data pelanggan secara otomatis.
         */
        [
            customerNameInput,
            customerPhoneInput,
            guestCountInput,
            notesInput
        ].forEach(function(input) {
            if (!input) {
                return;
            }

            input.addEventListener(
                'input',
                saveDraft
            );

            input.addEventListener(
                'change',
                saveDraft
            );
        });

        /**
         * Tombol cek meja tersedia.
         */
        if (
            checkAvailabilityButton &&
            dateInput &&
            timeInput
        ) {
            checkAvailabilityButton.addEventListener(
                'click',
                function() {
                    if (
                        !dateInput.value ||
                        !timeInput.value
                    ) {
                        alert(
                            'Pilih tanggal dan jam reservasi terlebih dahulu.'
                        );

                        return;
                    }

                    const url =
                        new URL(window.location.href);

                    url.searchParams.set(
                        'reservation_date',
                        dateInput.value
                    );

                    url.searchParams.set(
                        'reservation_time',
                        timeInput.value
                    );

                    url.searchParams.delete('page');

                    checkAvailabilityButton.disabled = true;
                    checkAvailabilityButton.textContent = 'Memeriksa...';

                    /*
                     * Ambil halaman yang sama di belakang layar,
                     * lalu ganti hanya bagian daftar meja.
                     * Halaman tidak dimuat ulang sehingga isian tidak hilang.
                     */
                    fetch(url.toString())
                        .then(function(response) {
                            return response.text();
                        })
                        .then(function(html) {
                            const doc = new DOMParser()
                                .parseFromString(html, 'text/html');

                            const newArea =
                                doc.getElementById('tableArea');

                            const area =
                                document.getElementById('tableArea');

                            if (newArea && area) {
                                area.innerHTML = newArea.innerHTML;
                            }

                            history.replaceState(null, '', url.toString());
                            updateCapacityInfo();
                        })
                        .catch(function() {
                            alert('Gagal memeriksa meja. Coba lagi.');
                        })
                        .finally(function() {
                            checkAvailabilityButton.disabled = false;
                            checkAvailabilityButton.textContent =
                                'Cek Meja Tersedia';
                        });
                }
            );
        }

        /**
         * Info kapasitas meja vs jumlah tamu.
         * Tombol bayar dinonaktifkan jika tamu melebihi batas.
         */
        const extraSeatsPerTable = {{ $extraSeats }};

        const submitButton =
            document.getElementById('reservationSubmitButton');

        function getTableCheckboxes() {
            return Array.from(
                document.querySelectorAll('input[name="table_ids[]"]')
            );
        }

        function updateCapacityInfo() {
            const capacityInfo =
                document.getElementById('capacityInfo');

            if (!capacityInfo) {
                return;
            }

            const selected = getTableCheckboxes().filter(function(box) {
                return box.checked;
            });

            const guests = Number(
                guestCountInput ? guestCountInput.value : 0
            );

            if (selected.length === 0 || guests < 1) {
                capacityInfo.className = 'd-none';
                capacityInfo.textContent = '';

                if (submitButton) {
                    submitButton.disabled = false;
                }

                return;
            }

            const capacity = selected.reduce(function(total, box) {
                return total + Number(box.dataset.capacity || 0);
            }, 0);

            const maxGuests =
                capacity + (selected.length * extraSeatsPerTable);

            if (guests > maxGuests) {
                capacityInfo.className = 'alert alert-danger mt-3 mb-0';
                capacityInfo.textContent =
                    'Jumlah tamu (' + guests + ') melebihi batas meja yang dipilih. ' +
                    'Maksimal ' + maxGuests + ' tamu, sudah termasuk kursi tambahan. ' +
                    'Tambah meja lain atau kurangi jumlah tamu.';

                if (submitButton) {
                    submitButton.disabled = true;
                }
            } else if (guests > capacity) {
                capacityInfo.className = 'alert alert-warning mt-3 mb-0';
                capacityInfo.textContent =
                    'Jumlah tamu (' + guests + ') melebihi kapasitas meja (' + capacity + '). ' +
                    'Kedai akan menyediakan kursi tambahan.';

                if (submitButton) {
                    submitButton.disabled = false;
                }
            } else {
                capacityInfo.className = 'alert alert-success mt-3 mb-0';
                capacityInfo.textContent =
                    'Kapasitas meja mencukupi (' + guests + ' dari ' + capacity + ' tamu).';

                if (submitButton) {
                    submitButton.disabled = false;
                }
            }
        }

        const tableArea = document.getElementById('tableArea');

        if (tableArea) {
            tableArea.addEventListener('change', function(event) {
                if (event.target.name === 'table_ids[]') {
                    updateCapacityInfo();
                }
            });
        }

        if (guestCountInput) {
            guestCountInput.addEventListener('input', updateCapacityInfo);
            guestCountInput.addEventListener('change', updateCapacityInfo);
        }

        updateCapacityInfo();

        /**
         * Validasi sederhana sebelum form dikirim.
         *
         * Draft tidak langsung dihapus karena jika terjadi kegagalan
         * jaringan, data pelanggan tetap aman di browser.
         */
                if (form) {
            form.addEventListener(
                'submit',
                function() {
                    saveDraft();
                }
            );
        }

        /**
         * Ringkasan pesanan di atas tombol bayar.
         */
        const summaryBox = document.getElementById('orderSummary');
        const summaryList = document.getElementById('orderSummaryList');
        const summaryTotal = document.getElementById('orderSummaryTotal');

        function updateOrderSummary() {
            if (!summaryBox || !summaryList || !summaryTotal) {
                return;
            }

            let total = 0;
            summaryList.innerHTML = '';

            menuCheckboxes.forEach(function(checkbox) {
                if (!checkbox.checked) {
                    return;
                }

                const quantityInput = getQuantityInput(checkbox.dataset.menuId);
                const quantity = Math.max(
                    1,
                    Number(quantityInput && quantityInput.value) || 1
                );
                const subtotal = Number(checkbox.dataset.menuPrice || 0) * quantity;

                total += subtotal;

                const row = document.createElement('div');
                row.className = 'd-flex justify-content-between mb-1';

                const nameEl = document.createElement('span');
                nameEl.textContent = checkbox.dataset.menuName + ' × ' + quantity;

                const amountEl = document.createElement('span');
                amountEl.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');

                row.appendChild(nameEl);
                row.appendChild(amountEl);
                summaryList.appendChild(row);
            });

            summaryTotal.textContent = 'Rp ' + total.toLocaleString('id-ID');
            summaryBox.classList.toggle('d-none', total === 0);
        }

        if (form) {
            form.addEventListener('input', updateOrderSummary);
            form.addEventListener('change', updateOrderSummary);
        }

        updateOrderSummary();
    });
</script>

@endsection
