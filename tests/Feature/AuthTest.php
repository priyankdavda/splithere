<?php

namespace Tests\Feature;

use App\Models\ExpenseGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $group = ExpenseGroup::factory()->create();

        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('groups.index'))->assertRedirect(route('login'));
        $this->get(route('groups.show', $group))->assertRedirect(route('login'));
        $this->post(route('groups.store'), ['name' => 'X'])->assertRedirect(route('login'));
        $this->get(route('groups.export', $group))->assertRedirect(route('login'));

        $this->assertDatabaseCount('expense_groups', 1);
    }

    public function test_login_and_register_pages_render_for_guests(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Log in');
        $this->get(route('register'))->assertOk()->assertSee('Create your account');
    }

    public function test_registering_creates_a_hashed_account_and_signs_in(): void
    {
        $this->post(route('register'), ['phone' => '9000000001',
            'name' => 'Priyank',
            'email' => 'priyank@example.com',
            'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1',
        ])->assertRedirect(route('groups.index'));

        $user = User::where('email', 'priyank@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('secret-pass-1', $user->password));
        $this->assertNotSame('secret-pass-1', $user->password);
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string}>
     */
    public static function badRegistrations(): array
    {
        $valid = ['phone' => '9876501234', 'name' => 'A', 'email' => 'a@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1'];

        return [
            'no name' => [array_merge($valid, ['name' => '']), 'name'],
            'bad email' => [array_merge($valid, ['email' => 'nope']), 'email'],
            'short password' => [array_merge($valid, ['password' => 'short', 'password_confirmation' => 'short']), 'password'],
            'password mismatch' => [array_merge($valid, ['password_confirmation' => 'different-pass']), 'password'],
        ];
    }

    #[DataProvider('badRegistrations')]
    public function test_invalid_registration_is_rejected(array $data, string $field): void
    {
        $this->post(route('register'), $data)->assertSessionHasErrors($field);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post(route('register'), ['phone' => '9000000002',
            'name' => 'Other',
            'email' => 'taken@example.com',
            'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_user_can_log_in_and_is_sent_to_where_they_were_going(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-1']);
        $group = ExpenseGroup::factory()->ownedBy($user)->create();

        $this->get(route('groups.show', $group))->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass-1'])
            ->assertRedirect(route('groups.show', $group));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_is_permanent_until_the_person_logs_out(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-1']);

        $response = $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass-1']);

        $this->assertNotEmpty($user->fresh()->remember_token);
        $this->assertTrue(collect($response->headers->getCookies())->contains(fn ($cookie): bool => str_starts_with($cookie->getName(), 'remember_web_')));
        $this->assertGreaterThanOrEqual(525600, config('session.lifetime'));

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_an_expired_form_token_sends_the_person_back_instead_of_logging_them_out(): void
    {
        Route::middleware('web')->post('/_expired-token-probe', fn () => throw new TokenMismatchException);

        $user = User::factory()->create();

        $this->actingAs($user)->from('/groups')
            ->post('/_expired-token-probe', ['note' => 'keep me', 'password' => 'secret'])
            ->assertRedirect('/groups')
            ->assertSessionHas('error')
            ->assertSessionHasInput('note', 'keep me')
            ->assertSessionMissing('_old_input.password');

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_mobile_number_is_required_cleaned_and_unique(): void
    {
        $base = ['name' => 'P', 'email' => 'p@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1'];

        $this->post(route('register'), $base)->assertSessionHasErrors('phone');
        $this->post(route('register'), [...$base, 'phone' => '12345'])->assertSessionHasErrors('phone');
        $this->post(route('register'), [...$base, 'phone' => 'abcdefghij'])->assertSessionHasErrors('phone');

        $this->post(route('register'), [...$base, 'phone' => '+91 98765-43210'])->assertSessionHasNoErrors();
        $this->assertSame('+919876543210', User::where('email', 'p@example.com')->firstOrFail()->phone);
        $this->post(route('logout'));

        $this->post(route('register'), [...$base, 'email' => 'q@example.com', 'phone' => '+91 98765 43210'])->assertSessionHasErrors('phone');
        $this->get(route('register'))->assertSee('Mobile number');
    }

    public function test_a_six_digit_password_is_allowed_but_five_is_not(): void
    {
        $this->post(route('register'), ['phone' => '9000000003', 'name' => 'Six', 'email' => 'six@example.com', 'password' => '123456', 'password_confirmation' => '123456'])
            ->assertSessionHasNoErrors()->assertRedirect(route('groups.index'));
        $this->post(route('logout'));

        $this->post(route('register'), ['phone' => '9000000004', 'name' => 'Five', 'email' => 'five@example.com', 'password' => '12345', 'password_confirmation' => '12345'])
            ->assertSessionHasErrors('password');
    }

    public function test_the_footer_credits_omvantara(): void
    {
        $this->get(route('login'))->assertSee('Powered by')->assertSee('Omvantara');
    }

    public function test_wrong_credentials_are_rejected(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-1']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post(route('login'), ['email' => 'nobody@example.com', 'password' => 'secret-pass-1'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_repeated_failed_logins_are_throttled(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-1']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass-1'])->assertTooManyRequests();

        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_signed_in_users_are_kept_away_from_the_login_page(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('login'))->assertRedirect();
        $this->get(route('register'))->assertRedirect();
    }
}
