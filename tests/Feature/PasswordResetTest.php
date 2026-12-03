<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_forgot_password_page_and_login_link_are_available(): void
    {
        $this->get(route('login'))->assertSee('Forgot your password?');
        $this->get(route('password.request'))->assertOk()->assertSee('Send reset link');
    }

    public function test_a_reset_link_is_emailed_to_a_registered_address(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status', 'If that email has an account, a reset link is on its way.');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_an_unknown_address_gets_the_same_answer_and_no_email(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'nobody@example.com'])
            ->assertSessionHas('status', 'If that email has an account, a reset link is on its way.');

        Notification::assertNothingSent();
    }

    public function test_the_password_can_be_changed_with_a_valid_token(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()->assertSee($user->email);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-pass-9',
            'password_confirmation' => 'brand-new-pass-9',
        ])->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => $user->email, 'password' => 'brand-new-pass-9'])->assertRedirect(route('groups.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_bad_token_or_weak_password_is_refused(): void
    {
        $user = User::factory()->create(['password' => 'old-password-1']);

        $this->post(route('password.update'), [
            'token' => 'wrong',
            'email' => $user->email,
            'password' => 'brand-new-pass-9',
            'password_confirmation' => 'brand-new-pass-9',
        ])->assertSessionHasErrors('email');

        $this->post(route('password.update'), [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->post(route('login'), ['email' => $user->email, 'password' => 'old-password-1'])->assertRedirect(route('groups.index'));
    }
}
