<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_page_shows_the_users_details(): void
    {
        $user = User::factory()->create(['phone' => '01712345678']);

        $this->actingAs($user)->get(route('account.edit'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('01712345678');
    }

    public function test_user_can_update_name_and_phone(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('account.update'), ['name' => 'Karim Uddin', 'phone' => '+880 1912 345678'])
            ->assertRedirect(route('account.edit'));

        $this->assertSame('Karim Uddin', $user->fresh()->name);
        $this->assertSame('01912345678', $user->fresh()->phone);
    }

    public function test_user_may_keep_their_own_phone_but_not_take_another_users(): void
    {
        $user = User::factory()->create(['phone' => '01712345678']);
        User::factory()->create(['phone' => '01812345678']);

        $this->actingAs($user)
            ->put(route('account.update'), ['name' => $user->name, 'phone' => '01712345678'])
            ->assertSessionHasNoErrors();
        $this->actingAs($user)
            ->put(route('account.update'), ['name' => $user->name, 'phone' => '01812345678'])
            ->assertSessionHasErrors('phone');
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'not-my-password',
                'password' => 'brand-new-pass-1',
                'password_confirmation' => 'brand-new-pass-1',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_user_can_change_their_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'password',
                'password' => 'brand-new-pass-1',
                'password_confirmation' => 'brand-new-pass-1',
            ])
            ->assertRedirect(route('account.edit'));

        $this->assertTrue(Hash::check('brand-new-pass-1', $user->fresh()->password));
    }
}
