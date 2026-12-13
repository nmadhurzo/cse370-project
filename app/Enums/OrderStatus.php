<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Colour name used for this status's badge.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'info',
            self::Processing => 'info',
            self::Shipped => 'primary',
            self::Delivered => 'success',
            self::Cancelled => 'danger',
        };
    }

    /**
     * Whether the order can still be cancelled (and its stock returned).
     */
    public function isCancellable(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed, self::Processing], true);
    }

    /**
     * Statuses the shop may move an order to from this one.
     *
     * @return list<self>
     */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Processing, self::Cancelled],
            self::Processing => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered],
            self::Delivered, self::Cancelled => [],
        };
    }

    /**
     * Button text for moving an order to this status.
     */
    public function actionLabel(): string
    {
        return match ($this) {
            self::Pending => 'Mark pending',
            self::Confirmed => 'Confirm order',
            self::Processing => 'Start packing',
            self::Shipped => 'Mark shipped',
            self::Delivered => 'Mark delivered',
            self::Cancelled => 'Cancel order',
        };
    }

    /**
     * Whether the order counts towards sales figures.
     */
    public function countsAsSale(): bool
    {
        return $this !== self::Cancelled;
    }
}
