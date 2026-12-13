<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Carbon\CarbonInterface;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'user_id', 'order_number', 'status', 'subtotal', 'vat_amount', 'delivery_charge', 'total',
    'shipping_name', 'shipping_phone', 'shipping_address', 'shipping_area', 'shipping_district',
    'notes', 'placed_at',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'total' => 'decimal:2',
            'placed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    /**
     * A new, unused order number such as ORD-261212-K7Q2M.
     */
    public static function generateOrderNumber(): string
    {
        do {
            $number = 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (static::query()->where('order_number', $number)->exists());

        return $number;
    }

    /**
     * Whether the customer still owes money online, i.e. the latest payment
     * is a bKash/Nagad attempt that has not been paid.
     */
    public function awaitsOnlinePayment(): bool
    {
        $payment = $this->latestPayment;

        return $payment !== null
            && $payment->method->isMobileBanking()
            && $payment->status === PaymentStatus::Pending;
    }

    /**
     * When an unpaid bKash/Nagad order will be cancelled automatically, or
     * null if this order is not waiting for an online payment.
     */
    public function onlinePaymentDeadline(): ?CarbonInterface
    {
        $payment = $this->latestPayment;
        $waiting = $this->status === OrderStatus::Pending
            && $payment !== null
            && $payment->method->isMobileBanking()
            && in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::Failed], true);

        return $waiting ? $this->placed_at->copy()->addHours(config('store.unpaid_online_order_hours')) : null;
    }

    /**
     * Pending orders whose latest payment is an unfinished bKash/Nagad
     * attempt placed before the given time.
     */
    #[Scope]
    protected function unpaidOnlineSince(Builder $query, \DateTimeInterface $placedBefore): void
    {
        $query->where('status', OrderStatus::Pending)
            ->where('placed_at', '<=', $placedBefore)
            ->whereHas('latestPayment', fn (Builder $payment) => $payment
                ->whereIn('method', [PaymentMethod::Bkash, PaymentMethod::Nagad])
                ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::Failed]));
    }

    /**
     * Whether the customer may still cancel the order themselves. Once it is
     * being packed (processing) only the shop can cancel it.
     */
    public function canBeCancelledByCustomer(): bool
    {
        return in_array($this->status, [OrderStatus::Pending, OrderStatus::Confirmed], true);
    }

    /**
     * Whether the customer may pick or retry a payment method. Only while the
     * order is still pending: once the shop confirms it, the payment is set.
     */
    public function canChangePayment(): bool
    {
        return $this->status === OrderStatus::Pending
            && $this->latestPayment?->status !== PaymentStatus::Paid;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * The most recent payment attempt.
     *
     * @return HasOne<Payment, $this>
     */
    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    /**
     * @return HasOne<Invoice, $this>
     */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    /**
     * Every status the order has entered, oldest first.
     *
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->oldest('created_at')->oldest('id');
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Orders that count towards sales (everything except cancelled).
     *
     * @param  Builder<Order>  $query
     */
    #[Scope]
    protected function countingAsSales(Builder $query): void
    {
        $query->where('status', '!=', OrderStatus::Cancelled);
    }
}
