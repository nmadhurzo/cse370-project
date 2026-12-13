<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Restock = 'restock';
    case Sale = 'sale';
    case Cancellation = 'cancellation';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
