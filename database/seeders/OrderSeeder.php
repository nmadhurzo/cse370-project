<?php

namespace Database\Seeders;

use App\Actions\CompleteSimulatedPayment;
use App\Actions\PlaceOrder;
use App\Actions\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Sample orders for the last 90 days, so the admin dashboard has something
 * to show. Every order goes through the real checkout, payment and status
 * code (with the clock moved back), so stock, stock movements, payments and
 * status history all stay consistent.
 */
class OrderSeeder extends Seeder
{
    private const int DAYS = 90;

    public function __construct(
        private PlaceOrder $placeOrder,
        private CompleteSimulatedPayment $completePayment,
        private UpdateOrderStatus $updateStatus,
    ) {}

    public function run(): void
    {
        fake()->seed(370);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $customers = User::query()->customers()->whereHas('defaultAddress')->with('defaultAddress')->get();
        $products = Product::query()->visibleInStore()->with('inventory')->get();
        $today = Carbon::now();

        try {
            for ($daysAgo = self::DAYS - 1; $daysAgo >= 0; $daysAgo--) {
                // Busier in recent weeks, so the trend line has some shape.
                $ordersToday = fake()->numberBetween(0, 2) + ($daysAgo < 45 ? 1 : 0) + ($daysAgo < 14 ? fake()->numberBetween(0, 1) : 0);

                for ($i = 0; $i < $ordersToday; $i++) {
                    $placedAt = $today->copy()->subDays($daysAgo)->setTime(fake()->numberBetween(8, 22), fake()->numberBetween(0, 59));

                    if ($placedAt->greaterThan($today)) {
                        $placedAt = $today->copy()->subMinutes(fake()->numberBetween(5, 120));
                    }

                    $this->seedOrder($customers->random(), $products, $placedAt, $admin, $today);
                }
            }
        } finally {
            Carbon::setTestNow();
        }

        $this->backdateSignUps($customers, $today);
    }

    /**
     * Customers signed up before their first order (or at some point in
     * the last four months if they never ordered), not all "today".
     *
     * @param  Collection<int, User>  $customers
     */
    private function backdateSignUps($customers, Carbon $today): void
    {
        foreach ($customers as $customer) {
            $firstOrder = $customer->orders()->min('placed_at');
            $signedUp = $firstOrder
                ? Carbon::parse($firstOrder)->subDays(fake()->numberBetween(0, 20))->subHours(fake()->numberBetween(1, 12))
                : $today->copy()->subDays(fake()->numberBetween(1, 120));

            $customer->forceFill(['created_at' => $signedUp, 'updated_at' => $signedUp])->saveQuietly();
        }
    }

    /**
     * @param  Collection<int, Product>  $products
     */
    private function seedOrder(User $customer, $products, Carbon $placedAt, User $admin, Carbon $today): void
    {
        Carbon::setTestNow($placedAt);

        $cart = $customer->cart()->firstOrCreate();
        $cart->items()->delete();

        foreach ($products->random(fake()->numberBetween(1, 4)) as $product) {
            if ($product->inventory->fresh()->quantity > 3) {
                $cart->addProduct($product, fake()->randomElement([1, 1, 1, 2, 2, 3]));
            }
        }

        if (! $cart->items()->exists()) {
            return;
        }

        $method = fake()->randomElement([
            PaymentMethod::CashOnDelivery, PaymentMethod::CashOnDelivery, PaymentMethod::CashOnDelivery,
            PaymentMethod::Bkash, PaymentMethod::Bkash, PaymentMethod::Nagad,
        ]);

        try {
            $order = $this->placeOrder->handle($customer, $customer->defaultAddress, $method);
        } catch (ValidationException) {
            return;
        }

        if ($method->isMobileBanking()) {
            Carbon::setTestNow($placedAt->copy()->addMinutes(2));
            $paid = fake()->boolean(92);
            $this->completePayment->handle($order, $paid ? $customer->defaultAddress->phone : null, $paid);

            if (! $paid) {
                return;
            }
        }

        $this->advance($order->fresh(), $placedAt, $admin, $today);
    }

    /**
     * Move the order along as a real shop would, further for older orders.
     */
    private function advance(Order $order, Carbon $placedAt, User $admin, Carbon $today): void
    {
        $ageInDays = $placedAt->diffInDays($today);

        if (fake()->boolean(7)) {
            $this->at($placedAt->copy()->addHours(fake()->numberBetween(1, 20)), $today, fn () => $this->updateStatus->handle(
                $order, OrderStatus::Cancelled, $admin, fake()->randomElement(['Customer unreachable by phone', 'Customer asked to cancel', 'Address outside courier coverage']),
            ));

            return;
        }

        $target = match (true) {
            $ageInDays >= 6 => OrderStatus::Delivered,
            $ageInDays >= 3 => fake()->randomElement([OrderStatus::Shipped, OrderStatus::Delivered]),
            $ageInDays >= 1 => fake()->randomElement([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped]),
            default => fake()->randomElement([OrderStatus::Pending, OrderStatus::Pending, OrderStatus::Confirmed]),
        };

        $notes = [
            OrderStatus::Confirmed->value => 'Confirmed by phone',
            OrderStatus::Processing->value => null,
            OrderStatus::Shipped->value => 'Handed to courier',
            OrderStatus::Delivered->value => null,
        ];

        $time = $placedAt->copy();

        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered] as $step) {
            if ($order->fresh()->status === $target || array_search($step, OrderStatus::cases(), true) > array_search($target, OrderStatus::cases(), true)) {
                break;
            }

            if ($order->fresh()->status === OrderStatus::Confirmed && $step === OrderStatus::Confirmed) {
                continue;
            }

            $time->addHours(fake()->numberBetween(2, 30));
            $this->at($time, $today, fn () => $this->updateStatus->handle($order, $step, $admin, $notes[$step->value]));
        }
    }

    /**
     * Run a step at the given time, but never in the future.
     */
    private function at(Carbon $time, Carbon $today, callable $step): void
    {
        Carbon::setTestNow($time->min($today));
        $step();
    }
}
