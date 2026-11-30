<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Proses pembatalan reservasi beserta pembuatan refund bila perlu.
 */
class PembatalanReservasi
{
    public function __construct(
        private readonly PembuatRefund $refundCreator
    ) {}

    public function cancel(
        Reservation $reservation,
        User $cashier,
        ?string $reason,
        bool $whatsAppConfirmed
    ): Reservation {
        $this->validateCashier($cashier);

        if (! $whatsAppConfirmed) {
            throw new InvalidArgumentException(
                'Percakapan WhatsApp pelanggan wajib diverifikasi.'
            );
        }

        $reason = trim((string) $reason);

        if ($reason === '') {
            throw new InvalidArgumentException(
                'Alasan pembatalan wajib diisi.'
            );
        }

        return DB::transaction(function () use (
            $reservation,
            $cashier,
            $reason
        ): Reservation {
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->id);

            $this->validateReservation($reservation);

            $paidPayments = $reservation->payments()
                ->paid()
                ->where('payment_type', '!=', Payment::TYPE_REFUND)
                ->lockForUpdate()
                ->get();

            if (! $reservation->cancelBy($cashier, $reason)) {
                throw new InvalidArgumentException(
                    'Status reservasi tidak dapat dibatalkan.'
                );
            }

            $reservation->update([
                'remaining_amount' => 0,
            ]);

            foreach ($paidPayments as $payment) {
                $this->refundCreator->create(
                    $reservation,
                    $payment,
                    $cashier
                );
            }

            return $reservation->fresh([
                'restaurantTables',
                'payments',
                'paymentRefunds.payment',
                'cancelledBy',
            ]);
        });
    }

    private function validateCashier(User $cashier): void
    {
        if (! $cashier->isActive() || ! $cashier->isKasir()) {
            throw new InvalidArgumentException(
                'Pembatalan hanya boleh dilakukan oleh Kasir aktif.'
            );
        }
    }

    private function validateReservation(Reservation $reservation): void
    {
        if ($reservation->isCancelled()) {
            throw new InvalidArgumentException(
                'Reservasi sudah dibatalkan.'
            );
        }

        if (! $reservation->isAccepted() && ! $reservation->isCompleted()) {
            throw new InvalidArgumentException(
                'Status reservasi tidak dapat dibatalkan.'
            );
        }

        if (! $reservation->canBeCancelledAt()) {
            throw new InvalidArgumentException(
                'Pembatalan ditutup sejak '
                    . $reservation->cancellationCutoffAt()->format('d/m/Y H:i')
                    . ' WIB.'
            );
        }
    }
}
