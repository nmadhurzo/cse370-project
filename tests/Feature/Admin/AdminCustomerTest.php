<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCustomerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['email' => 'shop-admin@example.com']);
    }

    public function test_list_shows_customers_with_spend_and_hides_admins(): void
    {
        $rahim = User::factory()->create(['name' => 'Rahim Uddin']);
        Order::factory()->for($rahim)->create(['total' => 1000]);
        Order::factory()->for($rahim)->create(['total' => 500]);
        Order::factory()->for($rahim)->status(OrderStatus::Cancelled)->create(['total' => 9000]);

        $response = $this->actingAs($this->admin)->get(route('admin.customers.index'))->assertOk();

        $response->assertSee('Rahim Uddin')->assertSee('৳1,500')->assertDontSee('shop-admin@example.com');
        $row = $response->viewData('customers')->firstWhere('id', $rahim->id);
        $this->assertSame(2, $row->orders_count);
    }

    public function test_search_and_sort(): void
    {
        $big = User::factory()->create(['name' => 'Big Spender']);
        Order::factory()->for($big)->create(['total' => 5000]);
        User::factory()->create(['name' => 'Window Shopper', 'phone' => '01811111111']);

        $this->actingAs($this->admin);

        $this->get(route('admin.customers.index', ['q' => '0181111']))->assertSee('Window Shopper')->assertDontSee('Big Spender');
        $this->get(route('admin.customers.index', ['sort' => 'spent']))->assertSeeInOrder(['Big Spender', 'Window Shopper']);
    }

    public function test_customer_page_shows_stats_addresses_and_orders(): void
    {
        $customer = User::factory()->create();
        Address::factory()->for($customer)->default()->create(['area' => 'Mirpur']);
        $order = Order::factory()->for($customer)->create(['total' => 800]);

        $this->actingAs($this->admin)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Mirpur')
            ->assertSee($order->order_number)
            ->assertSee('৳800');
    }

    public function test_admin_accounts_have_no_customer_page(): void
    {
        $this->actingAs($this->admin)->get(route('admin.customers.show', $this->admin))->assertNotFound();
    }

    public function test_customers_cannot_see_other_customers(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.customers.index'))->assertForbidden();
    }
}
