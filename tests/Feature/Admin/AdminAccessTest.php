<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function adminPages(): array
    {
        return [
            'dashboard' => ['admin.dashboard'],
            'orders' => ['admin.orders.index'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_guests_are_sent_to_login(string $route): void
    {
        $this->get(route($route))->assertRedirect(route('login'));
    }

    #[DataProvider('adminPages')]
    public function test_customers_are_forbidden(string $route): void
    {
        $this->actingAs(User::factory()->create())->get(route($route))->assertForbidden();
    }

    #[DataProvider('adminPages')]
    public function test_admins_can_open_admin_pages(string $route): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route($route))->assertOk();
    }

    public function test_customers_cannot_change_order_status(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($order->user)
            ->post(route('admin.orders.status.store', $order), ['status' => 'confirmed'])
            ->assertForbidden();
    }

    public function test_admin_sees_the_admin_link_but_customers_do_not(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('home'))->assertSee('Admin panel');
        $this->actingAs(User::factory()->create())->get(route('home'))->assertDontSee('Admin panel');
    }

    public function test_admin_can_open_any_invoice_but_not_pay_or_cancel_for_the_customer(): void
    {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->create();

        $this->actingAs($admin);
        $this->get(route('orders.invoice', $order))->assertOk();
        $this->post(route('orders.cancel', $order), ['reason' => 'Other'])->assertForbidden();
        $this->post(route('orders.payments.store', $order), ['payment_method' => 'cod'])->assertForbidden();
    }
}
