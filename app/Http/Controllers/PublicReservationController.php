<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Services\MidtransService;
use App\Services\PublicReservationUrlGenerator;
use App\Services\ReservationCreator;
use App\Services\ReservationMidtransSettlementCreator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class PublicReservationController extends Controller
{
    public function store(
        Request $request,
        ReservationCreator $creator,
        PublicReservationUrlGenerator $publicUrls
    ): RedirectResponse {
        $validated = $request->validate([
            'customer_name' => [
                'required',
                'string',
                'max:100',
            ],

            'customer_phone' => [
                'required',
                'string',
                'max:20',
            ],

            'reservation_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],

            'reservation_time' => [
                'required',
                'date_format:H:i',
                'after_or_equal:10:00',
                'before_or_equal:22:00',
            ],

            'guest_count' => [
                'required',
                'integer',
                'min:1',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'payment_option' => [
                'required',
                Rule::in(Reservation::paymentOptions()),
            ],

            'table_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'table_ids.*' => [
                'integer',
                'exists:restaurant_tables,id',
            ],

            'items' => [
                'nullable',
                'array',
            ],

            'items.*.menu_id' => [
                'nullable',
                'integer',
                'exists:menus,id',
            ],

            'items.*.quantity' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ], [
            'reservation_time.after_or_equal' => 'Reservasi hanya bisa dilakukan mulai jam 10:00.',
            'reservation_time.before_or_equal' => 'Reservasi hanya bisa dilakukan sampai jam 22:00.',
        ]);

        $items = collect(
            $request->input('items', [])
        )
            ->filter(
                fn($item) =>
                is_array($item)
                    && filled(
                        $item['menu_id']
                            ?? null
                    )
            )

            ->map(
                fn($item) => [
                    'menu_id' =>
                    (int) $item['menu_id'],

                    'quantity' =>
                    max(
                        1,
                        (int) (
                            $item['quantity']
                            ?? 1
                        )
                    ),
                ]
            )

            ->values()
            ->all();

        if ($items === []) {
            return back()
                ->withInput()
                ->withErrors([
                    'items' =>
                    'Pilih minimal satu menu.',
                ]);
        }

        try {
            $reservation = $creator->create([
                ...$validated,

                'items' =>
                $items,

                'online_payment' =>
                true,

                'payment_option' =>
                $validated['payment_option'],
            ]);
        } catch (InvalidArgumentException $exception) {
            return back()
                ->withInput()
                ->withErrors([
                    'reservation' =>
                    $exception->getMessage(),
                ]);
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors([
                    'reservation' =>
                    'Reservasi belum dapat diproses.',
                ]);
        }

        return redirect()
            ->to(
                $publicUrls->show($reservation)
            )
            ->with(
                'success',
                'Reservasi dibuat. Selesaikan pembayaran dalam '
                    . $reservation->payment_timeout_minutes_snapshot
                    . ' menit.'
            );
    }

    public function show(
        Reservation $reservation,
        MidtransService $midtrans,
        PublicReservationUrlGenerator $publicUrls
    ): View {
        $reservation = $midtrans->expireIfNeeded(
            $reservation
        );

        $snapToken = null;
        $paymentError = null;

        $payment = (
            $reservation->isPendingPayment()
            || $reservation->isAccepted()
        )
            ? $reservation
                ->midtransPayments()
                ->pending()
                ->latest('id')
                ->first()
            : null;

        if ($payment) {
            try {
                $snapToken = $midtrans->createSnapToken(
                    $reservation,
                    $payment
                );
            } catch (Throwable $exception) {
                report($exception);

                $paymentError =
                    $exception->getMessage();
            }
        }

        $reservation->load([
            'restaurantTables',
            'items',
            'payments',
            'paymentRefunds.payment',
            'promo',
        ]);

        return view(
            'public.reservasi-show',
            [
                'reservation' =>
                $reservation,

                'snapToken' =>
                $snapToken,

                'paymentError' =>
                $paymentError,

                'payment' =>
                $payment,

                'paymentSyncUrl' =>
                $publicUrls->paymentSync($reservation),

                'paymentStatusUrl' =>
                $publicUrls->paymentStatus($reservation),

                'settlementCreateUrl' =>
                $publicUrls->settlementCreate($reservation),

                'snapJsUrl' =>
                $midtrans->snapJsUrl(),

                'midtransClientKey' =>
                (string) config(
                    'midtrans.client_key'
                ),
            ]
        );
    }

    public function createMidtransSettlement(
        Reservation $reservation,
        MidtransService $midtrans,
        ReservationMidtransSettlementCreator $creator,
        PublicReservationUrlGenerator $publicUrls
    ): RedirectResponse {
        $reservation = $midtrans->expireIfNeeded(
            $reservation
        );

        try {
            $creator->create($reservation);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->to($publicUrls->show($reservation))
                ->withErrors([
                    'payment' => $exception->getMessage(),
                ]);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->to($publicUrls->show($reservation))
                ->withErrors([
                    'payment' =>
                    'Pelunasan Midtrans belum dapat dibuat.',
                ]);
        }

        return redirect()
            ->to($publicUrls->show($reservation))
            ->with(
                'success',
                'Pelunasan dibuat. Selesaikan pembayaran dalam '
                    . $reservation->payment_timeout_minutes_snapshot
                    . ' menit.'
            );
    }
}
