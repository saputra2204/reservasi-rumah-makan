<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class Reservation extends Model
{
    use HasFactory;

    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    public const PAYMENT_OPTION_DP = 'dp';
    public const PAYMENT_OPTION_FULL = 'full';
    public const ORDER_TYPE_RESERVATION = 'reservation';
    public const ORDER_TYPE_WALK_IN = 'walk_in';

    protected $fillable = [
        'reservation_code',
        'customer_name',
        'customer_phone',
        'reservation_date',
        'reservation_time',
        'guest_count',
        'notes',
        'status',
        'payment_expires_at',
        'initial_payment_type',
        'subtotal_amount',
        'dp_amount',
        'dp_percentage_snapshot',
        'minimum_dp_amount_snapshot',
        'payment_timeout_minutes_snapshot',
        'cancellation_cutoff_hours_snapshot',
        'promo_id',
        'promo_amount',
        'total_amount',
        'paid_amount',
        'remaining_amount',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'cancellation_wa_confirmed_at',
        'order_type',
        'created_by',
        'completed_at',
        'stock_deducted_at',
        'queue_number',
        'queue_date',
    ];

    protected function casts(): array
    {
        return [
            'reservation_date' => 'date',
            'queue_number' => 'integer',
            'queue_date' => 'date',
            'guest_count' => 'integer',
            'payment_expires_at' => 'datetime',
            'subtotal_amount' => 'decimal:2',
            'dp_amount' => 'decimal:2',
            'dp_percentage_snapshot' => 'integer',
            'minimum_dp_amount_snapshot' => 'decimal:2',
            'payment_timeout_minutes_snapshot' => 'integer',
            'cancellation_cutoff_hours_snapshot' => 'integer',
            'promo_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'cancelled_at' => 'datetime',
            'cancellation_wa_confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'stock_deducted_at' => 'datetime',
        ];
    }

    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(
            MutasiStokBahanBaku::class,
            'reservation_id'
        );
    }

    public function reservationTables(): HasMany
    {
        return $this->hasMany(ReservationTable::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReservationItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function restaurantTables(): BelongsToMany
    {
        return $this->belongsToMany(
            RestaurantTable::class,
            'reservation_tables',
            'reservation_id',
            'restaurant_table_id'
        )->withTimestamps();
    }

    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(
            Menu::class,
            'reservation_items',
            'reservation_id',
            'menu_id'
        )->withPivot([
            'id',
            'menu_name',
            'unit_price',
            'unit_cost',
            'quantity',
            'subtotal',
            'cost_subtotal',
        ])->withTimestamps();
    }

    public function dpPayments(): HasMany
    {
        return $this->payments()
            ->where('payment_type', Payment::TYPE_DP);
    }

    public function settlementPayments(): HasMany
    {
        return $this->payments()
            ->where('payment_type', Payment::TYPE_SETTLEMENT);
    }

    public function fullPayments(): HasMany
    {
        return $this->payments()
            ->where('payment_type', Payment::TYPE_FULL);
    }

    public function refundPayments(): HasMany
    {
        return $this->payments()
            ->where('payment_type', Payment::TYPE_REFUND);
    }

    public function paidPayments(): HasMany
    {
        return $this->payments()
            ->where('status', Payment::STATUS_PAID);
    }

    public function midtransPayments(): HasMany
    {
        return $this->payments()
            ->where('payment_provider', Payment::PROVIDER_MIDTRANS);
    }

    public function scopePendingPayment(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_PENDING_PAYMENT
        );
    }

    public function scopeAccepted(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_ACCEPTED
        );
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_EXPIRED
        );
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_CANCELLED
        );
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_COMPLETED
        );
    }

    public function scopeBlocking(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query
                ->whereIn('status', [
                    self::STATUS_ACCEPTED,
                    self::STATUS_COMPLETED,
                ])
                ->orWhere(function (Builder $query): void {
                    $query
                        ->where(
                            'status',
                            self::STATUS_PENDING_PAYMENT
                        )
                        ->where(
                            'payment_expires_at',
                            '>',
                            now()
                        );
                });
        });
    }

    public function isPendingPayment(): bool
    {
        return $this->status === self::STATUS_PENDING_PAYMENT;
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function paymentRefunds(): HasMany
    {
        return $this->hasMany(PaymentRefund::class);
    }

    public static function paymentOptions(): array
    {
        return [
            self::PAYMENT_OPTION_DP,
            self::PAYMENT_OPTION_FULL,
        ];
    }

    public function initialPaymentLabel(): string
    {
        return match ($this->initial_payment_type) {
            self::PAYMENT_OPTION_DP => 'DP',
            self::PAYMENT_OPTION_FULL => 'Lunas',
            default => 'Pembayaran',
        };
    }

    public function paymentWindowExpired(): bool
    {
        return $this->isPendingPayment()
            && $this->payment_expires_at !== null
            && $this->payment_expires_at->lessThanOrEqualTo(now());
    }

    public function scheduledAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(
            'Y-m-d H:i',
            $this->reservation_date->format('Y-m-d')
                . ' '
                . substr((string) $this->reservation_time, 0, 5),
            (string) config('app.timezone', 'Asia/Jakarta')
        );
    }

    public function cancellationCutoffAt(): CarbonImmutable
    {
        return $this->scheduledAt()->subHours(
            $this->cancellation_cutoff_hours_snapshot
        );
    }

    public function canBeCancelledAt(
        ?CarbonInterface $moment = null
    ): bool {
        if (! $this->isAccepted() && ! $this->isCompleted()) {
            return false;
        }

        $moment ??= CarbonImmutable::now(
            (string) config('app.timezone', 'Asia/Jakarta')
        );

        return $moment->lessThanOrEqualTo(
            $this->cancellationCutoffAt()
        );
    }

    public function hasPromo(): bool
    {
        return $this->promo_id !== null
            && (float) $this->promo_amount > 0;
    }

    public function hasRemainingPayment(): bool
    {
        return (float) $this->remaining_amount > 0;
    }

    public function markAsCompleted(): bool
    {
        if ($this->isCancelled() || $this->isExpired()) {
            return false;
        }

        return $this->update([
            'status' => self::STATUS_COMPLETED,
            'completed_at' => $this->completed_at ?? now(),
        ]);
    }

    public function cancelBy(
        User $cashier,
        ?string $reason = null
    ): bool {
        if (! $cashier->isKasir()) {
            throw new InvalidArgumentException(
                'Reservasi hanya boleh dibatalkan oleh Kasir.'
            );
        }

        if (! $this->isAccepted() && ! $this->isCompleted()) {
            return false;
        }

        return $this->update([
            'status' => self::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancelled_by' => $cashier->id,
            'cancellation_reason' => $reason,
            'cancellation_wa_confirmed_at' => now(),
        ]);
    }

    public function isWalkIn(): bool
    {
        return $this->order_type === self::ORDER_TYPE_WALK_IN;
    }

    public function isReservationOrder(): bool
    {
        return $this->order_type === self::ORDER_TYPE_RESERVATION;
    }

    public function orderTypeLabel(): string
    {
        return match ($this->order_type) {
            self::ORDER_TYPE_WALK_IN => 'Pesanan Langsung',
            self::ORDER_TYPE_RESERVATION => 'Reservasi',
            default => 'Reservasi',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_PAYMENT => 'Menunggu Pembayaran',
            self::STATUS_ACCEPTED => (float) $this->paid_amount > 0 ? 'DP' : 'Aktif',
            self::STATUS_EXPIRED => 'Kedaluwarsa',
            self::STATUS_CANCELLED => 'Dibatalkan',
            self::STATUS_COMPLETED => $this->hasFinishedSchedule() ? 'Selesai' : 'Lunas',
            default => ucfirst((string) $this->status),
        };
    }

    public function hasFinishedSchedule(): bool
    {
        if ($this->isWalkIn()) {
            return true;
        }

        $start = \Illuminate\Support\Carbon::parse(
            $this->reservation_date->format('Y-m-d') . ' ' . $this->reservation_time
        );

        $end = $start->copy()->addMinutes(
            \App\Services\PengecekKetersediaanMeja::RESERVATION_DURATION_MINUTES
        );

        return now()->gte($end);
    }

    public function formattedTotalAmount(): string
    {
        return 'Rp ' . number_format(
            (float) $this->total_amount,
            0,
            ',',
            '.'
        );
    }

    public function formattedRemainingAmount(): string
    {
        return 'Rp ' . number_format(
            (float) $this->remaining_amount,
            0,
            ',',
            '.'
        );
    }

    public function whatsAppReceiptUrl(): string
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $this->customer_phone);

        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        $tableNames = $this->restaurantTables
            ->map(fn($table) => $table->displayName())
            ->implode(', ');

        $menuLines = $this->items
            ->map(fn($item) => '- ' . $item->menu_name . ' x' . $item->quantity . ' (' . $item->formattedSubtotal() . ')')
            ->implode("\n");

        $message = "*Struk Belanje di MYCI*\n\n"
            . "Kode Reservasi: {$this->reservation_code}\n"
            . "Nama: {$this->customer_name}\n"
            . "Tanggal: {$this->reservation_date->format('d/m/Y')} " . substr((string) $this->reservation_time, 0, 5) . " WIB\n"
            . "Meja: " . ($tableNames ?: '-') . "\n\n"
            . "Menu:\n" . ($menuLines ?: '-') . "\n\n"
            . "Subtotal: Rp " . number_format((float) $this->subtotal_amount, 0, ',', '.') . "\n"
            . "Promo: Rp " . number_format((float) $this->promo_amount, 0, ',', '.') . "\n"
            . "Total: " . $this->formattedTotalAmount() . "\n"
            . "Dibayar: Rp " . number_format((float) $this->paid_amount, 0, ',', '.') . "\n"
            . "Sisa: " . $this->formattedRemainingAmount() . "\n\n"
            . "Status: {$this->statusLabel()}\n\n"
            . "Makaseh ye la belanje di MYCI!";

        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($message);
    }
}
