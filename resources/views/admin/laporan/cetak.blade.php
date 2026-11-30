<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <title>Laporan Operasional MYCI</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            color: #111;
            margin: 24px;
            font-size: 11px;
        }

        .print-actions {
            margin-bottom: 20px;
        }

        .print-actions button {
            padding: 8px 14px;
            border: 1px solid #333;
            background: #fff;
            cursor: pointer;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
        }

        .header h1 {
            font-size: 20px;
            margin: 0 0 6px;
        }

        .header p {
            margin: 2px 0;
        }

        h2 {
            font-size: 15px;
            margin-top: 24px;
            margin-bottom: 10px;
        }

        h3 {
            font-size: 13px;
            margin: 0 0 8px;
        }

        .summary {
            display: table;
            width: 100%;
            margin-bottom: 20px;
            border-collapse: collapse;
        }

        .summary-row {
            display: table-row;
        }

        .summary-cell {
            display: table-cell;
            width: 33.33%;
            border: 1px solid #333;
            padding: 8px;
            vertical-align: top;
        }

        .summary-label {
            font-size: 10px;
            color: #555;
            margin-bottom: 4px;
        }

        .summary-value {
            font-size: 13px;
            font-weight: bold;
        }

        .shift-box {
            border: 1px solid #333;
            padding: 10px;
            margin-bottom: 14px;
            page-break-inside: avoid;
        }

        .shift-summary {
            margin-bottom: 10px;
        }

        .shift-summary span {
            display: inline-block;
            margin-right: 22px;
            margin-bottom: 5px;
        }

        .menu-list {
            margin-bottom: 10px;
        }

        .menu-item {
            display: inline-block;
            border: 1px solid #999;
            padding: 3px 6px;
            margin: 2px 3px 2px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: auto;
        }

        th,
        td {
            border: 1px solid #333;
            padding: 5px;
            vertical-align: top;
        }

        th {
            background: #eee;
            text-align: left;
        }

        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }

        .text-right {
            text-align: right;
        }

        .muted {
            color: #555;
        }

        .footer-note {
            margin-top: 14px;
            font-size: 10px;
            color: #555;
        }

        @media print {
            .print-actions {
                display: none;
            }

            body {
                margin: 0;
            }

            @page {
                size: A4 landscape;
                margin: 10mm;
            }
        }
    </style>
</head>

<body>

    <div class="print-actions">
        <button
            type="button"
            onclick="window.print()"
        >
            Cetak / Save as PDF
        </button>
    </div>


    <div class="header">
        <h1>Laporan Operasional MYCI Kedai Receh</h1>

        <p>
            Periode:
            {{ $startDate }}
            sampai
            {{ $endDate }}
        </p>

        <p>
            Transaksi, pendapatan, menu terjual,
            dan stok bahan baku
        </p>

        <p class="muted">
            Dicetak pada:
            {{ now('Asia/Jakarta')->format('d M Y H:i') }}
            WIB
        </p>
    </div>


    <div class="summary">

        <div class="summary-row">

            <div class="summary-cell">
                <div class="summary-label">
                    Transaksi Selesai
                </div>

                <div class="summary-value">
                    {{ $summary['completed_reservations'] }}
                </div>
            </div>

            <div class="summary-cell">
                <div class="summary-label">
                    Total Uang Masuk
                </div>

                <div class="summary-value">
                    Rp {{ number_format(
                        $summary['total_income'],
                        0,
                        ',',
                        '.'
                    ) }}
                </div>
            </div>

            <div class="summary-cell">
                <div class="summary-label">
                    Rata-rata per Transaksi
                </div>

                <div class="summary-value">
                    Rp {{ number_format(
                        $summary['average_income'],
                        0,
                        ',',
                        '.'
                    ) }}
                </div>
            </div>

        </div>


        <div class="summary-row">

            <div class="summary-cell">
                <div class="summary-label">
                    Total DP Masuk
                </div>

                <div class="summary-value">
                    Rp {{ number_format(
                        $summary['total_dp_payment'],
                        0,
                        ',',
                        '.'
                    ) }}
                </div>
            </div>

            <div class="summary-cell">
                <div class="summary-label">
                    Total Pelunasan Masuk
                </div>

                <div class="summary-value">
                    Rp {{ number_format(
                        $summary['total_settlement_payment'],
                        0,
                        ',',
                        '.'
                    ) }}
                </div>
            </div>

            <div class="summary-cell">
                <div class="summary-label">
                    Total Diskon Promo
                </div>

                <div class="summary-value">
                    Rp {{ number_format(
                        $summary['total_promo_discount'],
                        0,
                        ',',
                        '.'
                    ) }}
                </div>
            </div>

        </div>

    </div>


    <h2>Laporan Shift Harian</h2>

    @forelse ($shiftReports as $shift)

        @php
            $tanggalShift = $shift->tanggal->format('Y-m-d');

            $menuHariIni = $menuTerjual->get(
                $tanggalShift,
                collect()
            );
        @endphp

        <div class="shift-box">

            <h3>
                Shift {{ $shift->tanggal->format('d-m-Y') }}
            </h3>

            <div class="shift-summary">

                <span>
                    <strong>Transaksi:</strong>
                    {{ $shift->jumlah_transaksi }}
                </span>

                <span>
                    <strong>Menu Terjual:</strong>
                    {{ $shift->jumlah_menu_terjual }}
                </span>

                <span>
                    <strong>Pendapatan:</strong>
                    Rp {{ number_format(
                        $shift->total_pendapatan,
                        0,
                        ',',
                        '.'
                    ) }}
                </span>

                <span>
                    <strong>Ditutup Oleh:</strong>
                    {{ $shift->closedBy?->name ?? '-' }}
                </span>

            </div>


            <div class="menu-list">

                <strong>Menu Terjual:</strong>

                <br>

                @if ($menuHariIni->isEmpty())

                    <span class="muted">
                        Tidak ada menu terjual.
                    </span>

                @else

                    @foreach ($menuHariIni as $menu)

                        <span class="menu-item">
                            {{ $menu->menu_name }}
                            x{{ $menu->jumlah }}
                        </span>

                    @endforeach

                @endif

            </div>


            <table>

                <thead>
                    <tr>
                        <th>Bahan</th>
                        <th>Stok Awal</th>
                        <th>Stok Masuk</th>
                        <th>Biaya Masuk</th>
                        <th>Terpakai</th>
                        <th>Stok Akhir</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($shift->stokHarian as $stok)

                        <tr>

                            <td>
                                {{ $stok->bahanBaku?->name ?? '-' }}
                            </td>

                            <td>
                                {{ number_format(
                                    (float) $stok->stok_awal,
                                    3,
                                    ',',
                                    '.'
                                ) }}

                                {{ $stok->bahanBaku?->unit }}
                            </td>

                            <td>
                                {{ number_format(
                                    (float) $stok->stok_masuk,
                                    3,
                                    ',',
                                    '.'
                                ) }}

                                {{ $stok->bahanBaku?->unit }}
                            </td>

                            <td class="text-right">
                                Rp {{ number_format(
                                    $stok->biaya_masuk,
                                    0,
                                    ',',
                                    '.'
                                ) }}
                            </td>

                            <td>
                                {{ number_format(
                                    (float) $stok->stok_terpakai,
                                    3,
                                    ',',
                                    '.'
                                ) }}

                                {{ $stok->bahanBaku?->unit }}
                            </td>

                            <td>
                                {{ number_format(
                                    (float) $stok->stok_akhir,
                                    3,
                                    ',',
                                    '.'
                                ) }}

                                {{ $stok->bahanBaku?->unit }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td
                                colspan="6"
                                class="muted"
                            >
                                Tidak ada data stok harian.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    @empty

        <p class="muted">
            Belum ada shift yang ditutup pada periode ini.
        </p>

    @endforelse


    <h2>Daftar Transaksi Selesai</h2>

    @if ($reservations->isEmpty())

        <p>
            Tidak ada transaksi selesai pada periode ini.
        </p>

    @else

        <table>

            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Jadwal</th>
                    <th>Meja</th>
                    <th class="text-right">
                        Tagihan
                    </th>
                    <th class="text-right">
                        DP Masuk
                    </th>
                    <th class="text-right">
                        Pelunasan
                    </th>
                    <th class="text-right">
                        Uang Masuk
                    </th>
                </tr>
            </thead>

            <tbody>

                @foreach ($reservations as $reservation)

                    @php
                        $dpPaid = (float) $reservation->payments
                            ->where('payment_type', 'dp')
                            ->where('status', 'paid')
                            ->sum('amount');

                        $settlementPaid = (float) $reservation->payments
                            ->whereIn(
                                'payment_type',
                                ['settlement', 'full']
                            )
                            ->where('status', 'paid')
                            ->sum('amount');

                        $income = $dpPaid + $settlementPaid;
                    @endphp

                    <tr>

                        <td>
                            {{ $reservation->reservation_code }}
                        </td>

                        <td>
                            <strong>
                                {{ $reservation->customer_name }}
                            </strong>

                            <br>

                            {{ $reservation->customer_phone }}
                        </td>

                        <td>
                            {{ $reservation->reservation_date->format('d-m-Y') }}

                            <br>

                            {{ substr((string) $reservation->reservation_time, 0, 5) }}
                            WIB
                        </td>

                        <td>

                            @forelse ($reservation->restaurantTables as $table)

                                {{ $table->displayName() }}

                                {{ ! $loop->last ? ', ' : '' }}

                            @empty

                                -

                            @endforelse

                        </td>

                        <td class="text-right">
                            Rp {{ number_format(
                                (float) $reservation->total_amount,
                                0,
                                ',',
                                '.'
                            ) }}
                        </td>

                        <td class="text-right">
                            Rp {{ number_format(
                                $dpPaid,
                                0,
                                ',',
                                '.'
                            ) }}
                        </td>

                        <td class="text-right">
                            Rp {{ number_format(
                                $settlementPaid,
                                0,
                                ',',
                                '.'
                            ) }}
                        </td>

                        <td class="text-right">
                            <strong>
                                Rp {{ number_format(
                                    $income,
                                    0,
                                    ',',
                                    '.'
                                ) }}
                            </strong>
                        </td>

                    </tr>

                @endforeach

            </tbody>

        </table>


        <p class="footer-note">
            Catatan:
            tanggal transaksi mengikuti
            <strong>jadwal reservasi</strong>.
            Uang masuk hanya dihitung dari payment berstatus paid
            pada transaksi yang sudah selesai.
        </p>

    @endif


    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>

</body>

</html>