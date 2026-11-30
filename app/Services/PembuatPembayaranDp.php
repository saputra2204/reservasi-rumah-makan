<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Membuat data pembayaran DP untuk reservasi baru.
 */
class PembuatPembayaranDp
{
    public function create(Reservation $reservation): Payment
    {
        if ((float) $reservation->dp_amount <= 0) {
            throw new InvalidArgumentException('Nominal DP reservasi harus lebih dari 0.');
        }

        if ($reservation->dpPayments()->exists()) {
            throw new InvalidArgumentException('Pembayaran DP untuk reservasi ini sudah dibuat.');
        }

        return DB::transaction(function () use ($reservation): Payment {
            return $reservation->payments()->create([
                'payment_type' => Payment::TYPE_DP,
                'payment_method' => null,
                'payment_provider' => Payment::PROVIDER_MIDTRANS,
                'midtrans_order_id' => $this->generateMidtransOrderId($reservation),
                'midtrans_transaction_id' => null,
                'amount' => $reservation->dp_amount,
                'status' => Payment::STATUS_PENDING,
                'paid_at' => null,
                'raw_response' => null,
            ]);
        });
    }

    private function generateMidtransOrderId(Reservation $reservation): string
    {
        return 'DP-' . $reservation->reservation_code . '-' . now()->format('His');
    }
}
