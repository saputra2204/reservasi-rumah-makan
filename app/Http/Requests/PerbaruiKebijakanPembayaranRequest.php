<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\KebijakanPembayaran;
use Illuminate\Foundation\Http\FormRequest;

class PerbaruiKebijakanPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->isAdmin();
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'dp_percentage' => ['required', 'integer', 'min:1', 'max:100'],
            'minimum_dp_amount' => ['required', 'integer', 'min:0', 'max:9999999999'],
            'payment_timeout_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'cancellation_cutoff_hours' => ['required', 'integer', 'min:0', 'max:720'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dp_percentage.required' => 'Persentase DP wajib diisi.',
            'dp_percentage.integer' => 'Persentase DP harus berupa bilangan bulat.',
            'dp_percentage.min' => 'Persentase DP minimal 1%.',
            'dp_percentage.max' => 'Persentase DP maksimal 100%.',
            'minimum_dp_amount.required' => 'Minimum DP wajib diisi.',
            'minimum_dp_amount.integer' => 'Minimum DP harus berupa Rupiah bulat.',
            'minimum_dp_amount.min' => 'Minimum DP tidak boleh negatif.',
            'minimum_dp_amount.max' => 'Minimum DP melebihi batas penyimpanan.',
            'payment_timeout_minutes.required' => 'Batas pembayaran wajib diisi.',
            'payment_timeout_minutes.integer' => 'Batas pembayaran harus berupa menit bulat.',
            'payment_timeout_minutes.min' => 'Batas pembayaran minimal 1 menit.',
            'payment_timeout_minutes.max' => 'Batas pembayaran maksimal 1.440 menit.',
            'cancellation_cutoff_hours.required' => 'Batas pembatalan wajib diisi.',
            'cancellation_cutoff_hours.integer' => 'Batas pembatalan harus berupa jam bulat.',
            'cancellation_cutoff_hours.min' => 'Batas pembatalan tidak boleh negatif.',
            'cancellation_cutoff_hours.max' => 'Batas pembatalan maksimal 720 jam.',
        ];
    }

    public function paymentPolicy(): KebijakanPembayaran
    {
        $validated = $this->validated();

        return new KebijakanPembayaran(
            dpPercentage: (int) $validated['dp_percentage'],
            minimumDpAmount: (float) $validated['minimum_dp_amount'],
            paymentTimeoutMinutes: (int) $validated['payment_timeout_minutes'],
            cancellationCutoffHours: (int) $validated['cancellation_cutoff_hours'],
        );
    }
}
