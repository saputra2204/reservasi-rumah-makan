<?php

namespace App\Http\Controllers;

use App\Models\PaymentRefund;
use App\Models\Reservation;
use App\Models\User;
use App\Services\PenyelesaianRefundManual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Throwable;

/**
 * Kasir: menyelesaikan refund manual.
 */
class KasirRefundController extends Controller
{
    public function complete(
        Request $request,
        Reservation $reservation,
        PaymentRefund $paymentRefund,
        PenyelesaianRefundManual $completionService
    ): RedirectResponse {
        $cashier = $this->cashier();

        abort_unless(
            $paymentRefund->reservation_id === $reservation->id,
            404
        );

        $validated = $request->validate([
            'manual_refund_confirmed' => [
                'required',
                'accepted',
            ],
        ], [
            'manual_refund_confirmed.required' =>
                'Konfirmasi pengembalian uang wajib dicentang.',
            'manual_refund_confirmed.accepted' =>
                'Konfirmasi pengembalian uang wajib dicentang.',
        ]);

        try {
            $completionService->complete(
                $paymentRefund,
                $cashier,
                (bool) $validated['manual_refund_confirmed']
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors([
                'refund' => $exception->getMessage(),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'refund' => 'Konfirmasi refund belum dapat disimpan.',
            ]);
        }

        return redirect()
            ->route('kasir.reservasi.detail', $reservation)
            ->with('success', 'Refund manual berhasil dikonfirmasi.');
    }

    private function cashier(): User
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User
                && $user->isKasir()
                && $user->isActive(),
            403
        );

        return $user;
    }
}
