<div class="text-start my-4">
    <h4 class="reservation-group-title">Detail Reservasi</h4>

    <ul class="reservation-summary-list">
        <li>
            <span>Kode</span>
            <strong>{{ $reservation->reservation_code }}</strong>
        </li>
        <li>
            <span>Tanggal</span>
            <strong>{{ $reservation->reservation_date->format('d/m/Y') }}</strong>
        </li>
        <li>
            <span>Jam</span>
            <strong>{{ substr((string) $reservation->reservation_time, 0, 5) }}</strong>
        </li>
        <li>
            <span>Tamu</span>
            <strong>{{ $reservation->guest_count }} orang</strong>
        </li>
        @if ($reservation->restaurantTables->isNotEmpty())
            <li>
                <span>Meja</span>
                <strong>{{ $reservation->restaurantTables->pluck('table_number')->join(', ') }}</strong>
            </li>
        @endif
    </ul>

    <h4 class="reservation-group-title mt-4">Pesanan</h4>

    <ul class="reservation-summary-list">
        @foreach ($reservation->items as $item)
            <li>
                <span>{{ $item->menu_name }} × {{ $item->quantity }}</span>
                <strong>{{ $item->formattedSubtotal() }}</strong>
            </li>
        @endforeach
        <li>
            <span>Total</span>
            <strong>{{ $reservation->formattedTotalAmount() }}</strong>
        </li>
    </ul>

    <p class="text-muted small mb-0 mt-3">
        Simpan halaman ini (screenshoot) sebagai bukti reservasi dan tunjukan pada kasir saat tiba.
    </p>

</div>