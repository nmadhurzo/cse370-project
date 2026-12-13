<?php

namespace App\Actions;

use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Gives an order its invoice the first time one is asked for. Numbers run
 * in sequence per year (INV-2026-000001, INV-2026-000002, …) and never
 * change once issued, so every download shows the same number.
 */
class IssueInvoice
{
    public function handle(Order $order): Invoice
    {
        if ($order->invoice !== null) {
            return $order->invoice;
        }

        return DB::transaction(function () use ($order): Invoice {
            Order::query()->whereKey($order->id)->lockForUpdate()->first();

            $existing = $order->invoice()->first();

            if ($existing !== null) {
                return $existing;
            }

            $prefix = 'INV-'.now()->format('Y').'-';
            $lastNumber = Invoice::query()
                ->where('invoice_number', 'like', $prefix.'%')
                ->lockForUpdate()
                ->max('invoice_number');
            $sequence = $lastNumber === null ? 1 : ((int) substr($lastNumber, strlen($prefix))) + 1;

            $invoice = $order->invoice()->create([
                'invoice_number' => $prefix.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
                'issued_at' => now(),
            ]);

            $order->setRelation('invoice', $invoice);

            return $invoice;
        });
    }
}
