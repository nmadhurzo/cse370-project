<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case CashOnDelivery = 'cod';
    case Bkash = 'bkash';
    case Nagad = 'nagad';

    public function label(): string
    {
        return match ($this) {
            self::CashOnDelivery => 'Cash on Delivery',
            self::Bkash => 'bKash',
            self::Nagad => 'Nagad',
        };
    }

    /**
     * Whether the method is a (simulated) mobile financial service.
     */
    public function isMobileBanking(): bool
    {
        return $this !== self::CashOnDelivery;
    }
}
