<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rahima Akter',
            'email' => 'rahima@example.com',
            'phone' => '01712345678',
            'password' => 'secret-pass-123',
            'password_confirmation' => 'secret-pass-123',
        ], $overrides);
    }

    public function test_registration_page_is_shown_to_guests(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Create your account');
    }

    public function test_new_customer_is_registered_and_logged_in(): void
    {
        $response = $this->post(route('register'), $this->validData());

        $response->assertRedirect(route('home'));
        $user = User::firstWhere('email', 'rahima@example.com');
        $this->assertAuthenticatedAs($user);
        $this->assertSame(UserRole::Customer, $user->role);
    }

    public function test_phone_and_email_are_normalised_before_saving(): void
    {
        $this->post(route('register'), $this->validData(['phone' => '+880 1712-345678', 'email' => ' Rahima@Example.COM ']));

        $this->assertDatabaseHas('users', ['email' => 'rahima@example.com', 'phone' => '01712345678']);
    }

    public function test_role_cannot_be_chosen_during_registration(): void
    {
        $this->post(route('register'), $this->validData(['role' => 'admin']));

        $this->assertSame(UserRole::Customer, User::firstWhere('email', 'rahima@example.com')->role);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidPhones(): array
    {
        return [
            'too short' => ['0171234567'],
            'invalid operator digit' => ['01212345678'],
            'landline' => ['029123456'],
            'letters' => ['01712abc678'],
        ];
    }

    #[DataProvider('invalidPhones')]
    public function test_rejects_invalid_bangladeshi_mobile_numbers(string $phone): void
    {
        $this->post(route('register'), $this->validData(['phone' => $phone]))
            ->assertSessionHasErrors('phone');

        $this->assertGuest();
    }

    public function test_rejects_an_email_or_phone_already_in_use(): void
    {
        User::factory()->create(['email' => 'rahima@example.com', 'phone' => '01812345678']);

        $this->post(route('register'), $this->validData(['email' => 'RAHIMA@example.com']))
            ->assertSessionHasErrors('email');
        $this->post(route('register'), $this->validData(['email' => 'other@example.com', 'phone' => '+8801812345678']))
            ->assertSessionHasErrors('phone');
    }

    public function test_password_must_be_confirmed(): void
    {
        $this->post(route('register'), $this->validData(['password_confirmation' => 'something-else']))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'rahima@example.com']);
    }

    public function test_sign_ups_are_rate_limited_per_address(): void
    {
        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post('/register', ['name' => 'Bot', 'email' => "bot{$attempt}@example.com", 'password' => 'short', 'password_confirmation' => 'short']);
        }

        $this->post('/register', ['name' => 'Bot', 'email' => 'bot11@example.com'])->assertTooManyRequests();
    }
}
