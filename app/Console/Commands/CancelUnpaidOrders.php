<?php

namespace App\Console\Commands;

use App\Actions\CancelOrder;
use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('orders:cancel-unpaid {--hours= : Hours allowed for payment (default from config/store.php)}')]
#[Description('Cancel bKash/Nagad orders that were not paid in time and return their stock')]
class CancelUnpaidOrders extends Command
{
    public function handle(CancelOrder $cancelOrder): int
    {
        $hours = (int) ($this->option('hours') ?? config('store.unpaid_online_order_hours'));

        if ($hours < 1) {
            $this->error('Hours must be at least 1.');

            return self::FAILURE;
        }

        $cutoff = now()->subHours($hours);
        $cancelled = 0;

        Order::query()->unpaidOnlineSince($cutoff)->select('id')->chunkById(100, function ($orders) use ($cutoff, $cancelOrder, $hours, &$cancelled): void {
            foreach ($orders as $candidate) {
                // Lock the order and check again: the customer may be paying right now.
                $wasCancelled = DB::transaction(function () use ($candidate, $cutoff, $cancelOrder, $hours): bool {
                    $order = Order::query()->unpaidOnlineSince($cutoff)->lockForUpdate()->find($candidate->id);

                    if ($order === null) {
                        return false;
                    }

                    $cancelOrder->handle($order, null, "not paid within {$hours} hours");

                    return true;
                });

                $cancelled += (int) $wasCancelled;
            }
        });

        $this->info("Cancelled {$cancelled} unpaid ".str('order')->plural($cancelled).'.');

        return self::SUCCESS;
    }
}
