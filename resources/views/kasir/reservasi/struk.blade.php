<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Struk {{ $reservation->reservation_code }}</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            color: #111;
            margin: 24px;
            font-size: 13px;
        }

        .receipt {
            max-width: 380px;
            margin: 0 auto;
        }

        .print-actions {
            max-width: 380px;
            margin: 0 auto 16px;
            text-align: center;
        }

        .print-actions button {
            padding: 8px 14px;
            border: 1px solid #333;
            background: #fff;
            cursor: pointer;
        }

        .header {
            text-align: center;
            margin-bottom: 12px;
        }

        .header h1 {
            font-size: 16px;
            margin: 0 0 4px;
        }

        .header p {
            margin: 2px 0;
            font-size: 12px;
        }

        hr {
            border: none;
            border-top: 1px dashed #333;
            margin: 10px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .items td {
            padding: 3px 0;
            vertical-align: top;
        }

        .summary td {
            padding: 3px 0;
        }

        .text-end {
            text-align: right;
        }

        .footer-note {
            text-align: center;
            margin-top: 14px;
            font-size: 11px;
            color: #555;
        }

        .queue-box {
            text-align: center;
            margin: 10px 0;
            padding: 10px 0;
            border: 1px dashed #333;
        }

        .queue-box p {
            margin: 0 0 4px;
            font-size: 11px;
            text-transform: uppercase;
        }

        .queue-box strong {
            font-size: 28px;
        }

                @media print {
            .print-actions {
                display: none;
            }

            body {
                margin: 0;
            }

            .receipt {
                max-width: none;
                width: 100%;
            }

            @page {
                margin: 2mm;
            }
        }
    </style>
</head>

<body>
    <div class="print-actions">
        <button type="button" onclick="window.print()">
            Cetak Struk
        </button>
    </div>

    <div class="receipt">
        <div class="header">
            <h1>{{ $setting->restaurant_name ?? 'MYCI Kedai Receh' }}</h1>

            @if ($setting?->address)
            <p>{{ $setting->address }}</p>
            @endif

            @if ($setting?->phone)
            <p>{{ $setting->phone }}</p>
            @endif
        </div>

        @if ($reservation->isWalkIn() && $reservation->queue_number)
        <div class="queue-box">
            <p>Nomor Antrian</p>
            <strong>{{ $reservation->queue_number }}</strong>
        </div>
        @endif

        <hr>

        <table>
            <tr>
                <td>Kode</td>
                <td class="text-end">{{ $reservation->reservation_code }}</td>
            </tr>
            <tr>
                <td>Nama</td>
                <td class="text-end">{{ $reservation->customer_name }}</td>
            </tr>
            <tr>
                <td>Tanggal</td>
                <td class="text-end">
                    {{ $reservation->reservation_date->format('d/m/Y') }}
                    {{ substr((string) $reservation->reservation_time, 0, 5) }} WIB
                </td>
            </tr>
            <tr>
                <td>Meja</td>
                <td class="text-end">
                    {{ $reservation->restaurantTables->map(fn ($table) => $table->displayName())->implode(', ') ?: '-' }}
                </td>
            </tr>
        </table>

        <hr>

        @php
        $sortedItems = $reservation->items
            ->sortBy(fn ($item) => ($item->menu?->category ?? 'makanan') . '|' . mb_strtolower($item->menu_name))
            ->values();
        @endphp

        <table class="items">
            @foreach ($sortedItems as $item)
            <tr>
                <td>
                    {{ $item->menu_name }}
                    @if ($item->variant_type || $item->sugar_level)
                        ({{ $item->variantLabel() }}@if($item->variant_type && $item->sugar_level), @endif{{ $item->sugar_level ? $item->sugarLevelLabel() : '' }})
                    @endif
                    <br>
                    <small>{{ $item->quantity }} x {{ $item->formattedUnitPrice() }}</small>
                    @if ($item->notes)
                        <br>
                        <small>* {{ $item->notes }}</small>
                    @endif
                </td>
                <td class="text-end">{{ $item->formattedSubtotal() }}</td>
            </tr>
            @endforeach
        </table>

        <hr>

        <table class="summary">
            <tr>
                <td>Subtotal</td>
                <td class="text-end">Rp {{ number_format((float) $reservation->subtotal_amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Promo</td>
                <td class="text-end">Rp {{ number_format((float) $reservation->promo_amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td><strong>Total</strong></td>
                <td class="text-end"><strong>{{ $reservation->formattedTotalAmount() }}</strong></td>
            </tr>
            <tr>
                <td>Dibayar</td>
                <td class="text-end">Rp {{ number_format((float) $reservation->paid_amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Sisa</td>
                <td class="text-end">{{ $reservation->formattedRemainingAmount() }}</td>
            </tr>
            <tr>
                <td>Status</td>
                <td class="text-end">{{ $reservation->statusLabel() }}</td>
            </tr>
            @if ($reservation->isWalkIn())
                @php $payment = $reservation->payments->last(); @endphp
                @if ($payment)
                <tr>
                    <td>Metode Bayar</td>
                    <td class="text-end">{{ strtoupper($payment->payment_method) }}</td>
                </tr>
                @if ($payment->isCash())
                <tr>
                    <td>Uang Diterima</td>
                    <td class="text-end">{{ $payment->formattedCashReceived() }}</td>
                </tr>
                <tr>
                    <td><strong>Kembalian</strong></td>
                    <td class="text-end"><strong>{{ $payment->formattedChangeAmount() }}</strong></td>
                </tr>
                @endif
            @endif
            @endif
        </table>

        <p class="footer-note">
            Makaseh ye la belanje di {{ $setting->restaurant_name ?? 'MYCI Kedai Receh' }}!
            <br>
            Dicetak: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
        </p>
    </div>

    <script>
        window.addEventListener('load', function() {
            window.print();
        });
    </script>
</body>

</html>