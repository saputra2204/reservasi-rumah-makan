<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    use HasFactory;

    public const TYPE_DP = 'dp';
    public const TYPE_FULL = 'full';
    public const TYPE_SETTLEMENT = 'settlement';
    public const TYPE_REFUND = 'refund';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REFUNDED = 'refunded';

    public const PROVIDER_MIDTRANS = 'midtrans';

    protected $fillable = [
        'reservation_id',
        'payment_type',
        'payment_method',
        'payment_provider',
        'midtrans_order_id',
        'midtrans_transaction_id',
        'snap_token',
        'amount',
        'status',
        'paid_at',
        'expires_at',
        'processed_by',
        'raw_response',
        'cash_received',
        'change_amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
            'raw_response' => 'array',
            'cash_received' => 'decimal:2',
            'change_amount' => 'decimal:2',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'processed_by'
        );
    }

    public function scopeDp(Builder $query): Builder
    {
        return $query->where(
            'payment_type',
            self::TYPE_DP
        );
    }

    public function scopeSettlement(Builder $query): Builder
    {
        return $query->where(
            'payment_type',
            self::TYPE_SETTLEMENT
        );
    }

    public function paymentRefund(): HasOne
    {
        return $this->hasOne(PaymentRefund::class);
    }

    public function scopeFull(Builder $query): Builder
    {
        return $query->where(
            'payment_type',
            self::TYPE_FULL
        );
    }

    public function scopeRefund(Builder $query): Builder
    {
        return $query->where(
            'payment_type',
            self::TYPE_REFUND
        );
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_PENDING
        );
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_PAID
        );
    }

    public function scopeRefunded(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_REFUNDED
        );
    }

    public function isDp(): bool
    {
        return $this->payment_type === self::TYPE_DP;
    }

    public function isSettlement(): bool
    {
        return $this->payment_type === self::TYPE_SETTLEMENT;
    }

    public function isFull(): bool
    {
        return $this->payment_type === self::TYPE_FULL;
    }

    public function isRefund(): bool
    {
        return $this->payment_type === self::TYPE_REFUND;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED;
    }

    public function isRefunded(): bool
    {
        return $this->status === self::STATUS_REFUNDED;
    }

    public function isMidtrans(): bool
    {
        return $this->payment_provider
            === self::PROVIDER_MIDTRANS;
    }

    public function markAsPaid(
        ?string $transactionId = null,
        ?string $method = null,
        ?array $response = null
    ): bool {
        return $this->update([
            'status' => self::STATUS_PAID,
            'paid_at' => $this->paid_at ?? now(),

            'midtrans_transaction_id' =>
            $transactionId
                ?? $this->midtrans_transaction_id,

            'payment_method' =>
            $method
                ?? $this->payment_method,

            'raw_response' =>
            $response
                ?? $this->raw_response,
        ]);
    }

    public function markAsFailed(
        ?array $response = null
    ): bool {
        if ($this->isPaid() || $this->isRefunded()) {
            return false;
        }

        return $this->update([
            'status' => self::STATUS_FAILED,
            'raw_response' =>
            $response
                ?? $this->raw_response,
        ]);
    }

    public function markAsExpired(
        ?array $response = null
    ): bool {
        if ($this->isPaid() || $this->isRefunded()) {
            return false;
        }

        return $this->update([
            'status' => self::STATUS_EXPIRED,
            'raw_response' =>
            $response
                ?? $this->raw_response,
        ]);
    }

    public function markAsRefunded(
        ?array $response = null
    ): bool {
        return $this->update([
            'status' => self::STATUS_REFUNDED,
            'raw_response' =>
            $response
                ?? $this->raw_response,
        ]);
    }

    public function formattedAmount(): string
    {
        return 'Rp ' . number_format(
            (float) $this->amount,
            0,
            ',',
            '.'
        );
    }

    public function paymentWindowExpired(): bool
    {
        return $this->isPending()
            && $this->expires_at !== null
            && $this->expires_at->lessThanOrEqualTo(now());
    }

    public function typeLabel(): string
    {
        return match ($this->payment_type) {
            self::TYPE_DP => 'DP Reservasi',
            self::TYPE_FULL => 'Pembayaran Lunas',
            self::TYPE_SETTLEMENT => 'Pelunasan',
            self::TYPE_REFUND => 'Refund',
            default => ucfirst((string) $this->payment_type),
        };
    }

    public function reservationStatusAfterSuccess(
        float $remainingAmount
    ): string {
        if ($this->isDp()) {
            return Reservation::STATUS_ACCEPTED;
        }

        if ($this->isFull() || $remainingAmount <= 0) {
            return Reservation::STATUS_COMPLETED;
        }

        return Reservation::STATUS_ACCEPTED;
    }

    public function isCash(): bool
    {
        return $this->payment_method === 'cash';
    }

    public function formattedCashReceived(): string
    {
        return 'Rp ' . number_format(
            (float) $this->cash_received,
            0,
            ',',
            '.'
        );
    }

    public function formattedChangeAmount(): string
    {
        return 'Rp ' . number_format(
            (float) $this->change_amount,
            0,
            ',',
            '.'
        );
    }
}
