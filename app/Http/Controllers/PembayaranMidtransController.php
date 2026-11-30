<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Services\PembayaranMidtrans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Endpoint pembayaran Midtrans: sinkron, status, dan notifikasi.
 */
class PembayaranMidtransController extends Controller
{
    public function notification(
        Request $request,
        PembayaranMidtrans $midtrans
    ): JsonResponse {
        $payload = $request->all();

        if (! $midtrans->validSignature($payload)) {
            return response()->json([
                'message' =>
                'Signature tidak valid.',
            ], 403);
        }

        try {
            $midtrans->handleNotification($payload);

            return response()->json([
                'message' => 'OK',
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' =>
                'Webhook gagal diproses.',
            ], 500);
        }
    }

    public function sync(
        Reservation $reservation,
        PembayaranMidtrans $midtrans
    ): JsonResponse {
        $reservation = $midtrans->expireIfNeeded(
            $reservation
        );

        $payment = $reservation
            ->midtransPayments()
            ->pending()
            ->latest('id')
            ->first();

        if ($payment) {
            try {
                $midtrans->sync($payment);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $this->statusResponse(
            $midtrans->expireIfNeeded($reservation)
        );
    }

    public function status(
        Reservation $reservation,
        PembayaranMidtrans $midtrans
    ): JsonResponse {
        return $this->statusResponse(
            $midtrans->expireIfNeeded($reservation)
        );
    }

    private function statusResponse(
        Reservation $reservation
    ): JsonResponse {
        return response()->json([
            'reservation_status' =>
            $reservation->status,

            'payment_status' =>
            $reservation
                ->midtransPayments()
                ->latest('id')
                ->value('status'),
        ]);
    }
}
