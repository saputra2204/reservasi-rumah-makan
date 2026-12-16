<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\RestaurantSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * Membuat reservasi (online, manual kasir, Walk-In/QR): validasi meja, kapasitas, menu, dan total.
 */
class PembuatReservasi
{
    /**
     * Kursi tambahan maksimal yang bisa ditambahkan per meja.
     */
    public const EXTRA_SEATS_PER_TABLE = 2;

    public function __construct(
        private readonly PembuatKodeReservasi $codeGenerator,
        private readonly PenghitungTotalReservasi $amountCalculator,
        private readonly PengecekKetersediaanMeja $tableAvailabilityChecker,
    ) {}

    public function create(array $data): Reservation
    {
        $this->validateCustomerData($data);

        $onlinePayment = (bool) (
            $data['online_payment']
            ?? false
        );

        $orderType = $data['order_type']
            ?? Reservation::ORDER_TYPE_RESERVATION;

        if (! in_array($orderType, [
            Reservation::ORDER_TYPE_RESERVATION,
            Reservation::ORDER_TYPE_WALK_IN,
        ], true)) {
            throw new InvalidArgumentException(
                'Jenis transaksi tidak valid.'
            );
        }

        return DB::transaction(function () use (
            $data,
            $onlinePayment,
            $orderType
        ): Reservation {
            $tables = $this->tableAvailabilityChecker->check(
                $data['table_ids'] ?? [],
                (string) $data['reservation_date'],
                (string) $data['reservation_time'],
                $orderType === Reservation::ORDER_TYPE_WALK_IN
                    && (bool) ($data['pay_later'] ?? false)
            );

            $guestCount = (int) (
                $data['guest_count']
                ?? 0
            );

            $maxGuests = $tables->sum('capacity')
                + ($tables->count() * self::EXTRA_SEATS_PER_TABLE);

            if (
                $guestCount > 0
                && $maxGuests < $guestCount
            ) {
                throw new InvalidArgumentException(
                    'Jumlah tamu melebihi kapasitas meja. '
                        . 'Maksimal ' . $maxGuests . ' tamu '
                        . '(sudah termasuk kursi tambahan). '
                        . 'Tambah meja lain atau kurangi jumlah tamu.'
                );
            }

            $paymentPolicy = KebijakanPembayaran::fromRestaurantSetting(
                RestaurantSetting::main()
            );

            $amounts = $this->amountCalculator->calculate(
                $data['items'] ?? [],
                $paymentPolicy
            );

            $initialPayment = $onlinePayment
                ? PilihanPembayaranAwal::fromAmounts(
                    (string) ($data['payment_option'] ?? ''),
                    (float) $amounts['dp_amount'],
                    (float) $amounts['total_amount']
                )
                : null;

            $paymentExpiresAt = $onlinePayment
                ? now('Asia/Jakarta')->addMinutes(
                    $paymentPolicy->paymentTimeoutMinutes
                )
                : null;

            $code = $this->codeGenerator->generate();

            $queueNumber = null;
            $queueDate = null;

            if ($orderType === Reservation::ORDER_TYPE_WALK_IN) {
                $queueDate = now('Asia/Jakarta')->toDateString();

                $lastQueueNumber = Reservation::query()
                    ->whereDate('queue_date', $queueDate)
                    ->lockForUpdate()
                    ->max('queue_number');

                $queueNumber = ((int) $lastQueueNumber) + 1;
            }

            $reservation = Reservation::create([
                'reservation_code' => $code,

                /*
                 * Walk-In tidak mencatat data pelanggan.
                 * Kolom di database wajib terisi, jadi memakai nilai default.
                 */
                'customer_name' =>
                $orderType === Reservation::ORDER_TYPE_WALK_IN
                    ? 'Walk-In'
                    : trim((string) $data['customer_name']),

                'customer_phone' =>
                $orderType === Reservation::ORDER_TYPE_WALK_IN
                    ? '-'
                    : trim((string) $data['customer_phone']),

                'reservation_date' =>
                $data['reservation_date'],

                'reservation_time' =>
                $data['reservation_time'],

                'guest_count' =>
                $guestCount ?: null,

                'notes' =>
                $data['notes'] ?? null,

                /*
                 * Jenis transaksi.
                 *
                 * Default tetap reservation agar reservasi publik
                 * yang sudah ada tidak berubah.
                 */
                'order_type' =>
                $orderType,

                /*
                 * Null untuk reservasi publik.
                 * Diisi ID Kasir untuk reservasi manual / walk-in.
                 */
                'created_by' =>
                $data['created_by'] ?? null,

                'queue_number' =>
                $queueNumber,

                'queue_date' =>
                $queueDate,

                'status' =>
                $onlinePayment
                    ? Reservation::STATUS_PENDING_PAYMENT
                    : Reservation::STATUS_ACCEPTED,

                'payment_expires_at' =>
                $paymentExpiresAt,

                'initial_payment_type' =>
                $initialPayment?->option
                    ?? Reservation::PAYMENT_OPTION_FULL,

                'subtotal_amount' =>
                $amounts['subtotal_amount'],

                'dp_amount' =>
                $amounts['dp_amount'],

                ...$paymentPolicy->reservationSnapshot(),

                'promo_amount' =>
                $amounts['promo_amount'],

                'total_amount' =>
                $amounts['total_amount'],

                'paid_amount' => 0,

                'remaining_amount' =>
                $amounts['total_amount'],
            ]);

            foreach ($amounts['items'] as $item) {
                $reservation->items()->create($item);
            }

            $reservation->restaurantTables()->attach(
                $tables->pluck('id')
            );

            if ($onlinePayment) {
                $reservation->payments()->create([
                    'payment_type' =>
                    $initialPayment->paymentType,

                    'payment_provider' =>
                    Payment::PROVIDER_MIDTRANS,

                    'midtrans_order_id' =>
                    $initialPayment->orderIdPrefix . $code,

                    'amount' =>
                    $initialPayment->amount,

                    'status' =>
                    Payment::STATUS_PENDING,

                    'expires_at' =>
                    $paymentExpiresAt,
                ]);
            }

            /*
             * pay_later = pesanan dari QR meja. Pesanan masuk tanpa pembayaran,
             * lalu Kasir menyelesaikan pembayaran lewat menu Pelunasan.
             */
            $payLater = (bool) ($data['pay_later'] ?? false);

            if (
                $orderType === Reservation::ORDER_TYPE_WALK_IN
                && ! $payLater
            ) {
                $paymentMethod = $data['payment_method'] ?? null;

                if (! in_array($paymentMethod, ['cash', 'qris'], true)) {
                    throw new InvalidArgumentException(
                        'Metode pembayaran wajib dipilih (cash atau qris).'
                    );
                }

                $cashReceived = null;
                $changeAmount = null;

                if ($paymentMethod === 'cash') {
                    $cashReceived = (float) ($data['cash_received'] ?? 0);

                    if ($cashReceived < (float) $amounts['total_amount']) {
                        throw new InvalidArgumentException(
                            'Uang diterima kurang dari total tagihan.'
                        );
                    }

                    $changeAmount = round(
                        $cashReceived - (float) $amounts['total_amount'],
                        2
                    );
                }

                $reservation->payments()->create([
                    'payment_type' =>
                    Payment::TYPE_FULL,

                    'payment_method' =>
                    $paymentMethod,

                    'amount' =>
                    $amounts['total_amount'],

                    'status' =>
                    Payment::STATUS_PAID,

                    'paid_at' =>
                    now('Asia/Jakarta'),

                    'processed_by' =>
                    $data['created_by'] ?? null,

                    'cash_received' =>
                    $cashReceived,

                    'change_amount' =>
                    $changeAmount,
                ]);

                $reservation->update([
                    'status' => Reservation::STATUS_COMPLETED,
                    'completed_at' => now('Asia/Jakarta'),
                    'paid_amount' => $amounts['total_amount'],
                    'remaining_amount' => 0,
                ]);
            }

            return $reservation->load([
                'items',
                'restaurantTables',
                'payments',
            ]);
        });
    }

    private function validateCustomerData(
        array $data
    ): void {
        $isWalkIn = ($data['order_type'] ?? null)
            === Reservation::ORDER_TYPE_WALK_IN;

        $requiredFields = [
            'reservation_date' =>
            'Tanggal reservasi wajib diisi.',

            'reservation_time' =>
            'Jam reservasi wajib diisi.',
        ];

        /*
         * Walk-In tidak memerlukan nama dan nomor telepon pelanggan.
         */
        if (! $isWalkIn) {
            $requiredFields = [
                'customer_name' =>
                'Nama pelanggan wajib diisi.',

                'customer_phone' =>
                'Nomor telepon pelanggan wajib diisi.',
            ] + $requiredFields;
        }

        foreach ($requiredFields as $field => $message) {
            if (blank($data[$field] ?? null)) {
                throw new InvalidArgumentException($message);
            }
        }

        try {
            $dateTime = Carbon::createFromFormat(
                'Y-m-d H:i',
                $data['reservation_date']
                    . ' '
                    . substr(
                        (string) $data['reservation_time'],
                        0,
                        5
                    ),
                'Asia/Jakarta'
            );
        } catch (Throwable) {
            throw new InvalidArgumentException(
                'Tanggal atau jam reservasi tidak valid.'
            );
        }

        if (
            ($data['order_type'] ?? Reservation::ORDER_TYPE_RESERVATION)
            !== Reservation::ORDER_TYPE_WALK_IN
            && $dateTime->isPast()
        ) {
            throw new InvalidArgumentException(
                'Jadwal reservasi harus setelah waktu sekarang.'
            );
        }
        
        if (
            ! $isWalkIn
            && ! RestaurantSetting::isOpenAt(
                (string) $data['reservation_date'],
                (string) $data['reservation_time']
            )
        ) {
            throw new InvalidArgumentException(
                'Reservasi tidak dapat dibuat di luar jam operasional atau pada hari kedai tutup.'
            );
        }
    }
}
