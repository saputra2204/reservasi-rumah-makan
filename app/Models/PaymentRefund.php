<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentRefund extends Model
{
    use HasFactory;

    public const CHANNEL_MIDTRANS = 'midtrans';
    public const CHANNEL_MANUAL = 'manual';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'reservation_id',
        'payment_id',
        'requested_by',
        'confirmed_by',
        'channel',
        'status',
        'refund_key',
        'external_refund_id',
        'amount',
        'reason',
        'attempt_count',
        'last_error',
        'requested_at',
        'last_attempt_at',
        'completed_at',
        'raw_response',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'attempt_count' => 'integer',
            'requested_at' => 'datetime',
            'last_attempt_at' => 'datetime',
            'completed_at' => 'datetime',
            'raw_response' => 'array',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeProcessing(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PROCESSING);
    }

    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_PENDING,
            self::STATUS_PROCESSING,
        ]);
    }

    public function scopeMidtrans(Builder $query): Builder
    {
        return $query->where('channel', self::CHANNEL_MIDTRANS);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isProcessing(): bool
    {
        return $this->status === self::STATUS_PROCESSING;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isMidtrans(): bool
    {
        return $this->channel === self::CHANNEL_MIDTRANS;
    }

    public function isManual(): bool
    {
        return $this->channel === self::CHANNEL_MANUAL;
    }

    public function formattedAmount(): string
    {
        return 'Rp ' . number_format((float) $this->amount, 0, ',', '.');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu Refund',
            self::STATUS_PROCESSING => 'Diproses Midtrans',
            self::STATUS_COMPLETED => 'Refund Selesai',
            default => ucfirst((string) $this->status),
        };
    }

    public function channelLabel(): string
    {
        return $this->isMidtrans()
            ? 'Midtrans'
            : 'Manual Kasir';
    }
}
