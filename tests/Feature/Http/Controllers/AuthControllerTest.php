<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_form_and_guest_navbar(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('<title>Log In | Training Institute</title>', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertDontSee('Log Out');
    }

    public function test_register_page_renders_form(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_register_creates_user_logs_them_in_and_redirects_to_courses(): void
    {
        $response = $this->post(route('register'), $this->validRegistration());

        $response->assertRedirect(route('courses.index'))
            ->assertSessionHas('success', 'Welcome, Asha Rai! Your account has been created.');
        $this->assertDatabaseHas('users', ['name' => 'Asha Rai', 'email' => 'asha@example.com']);
        $this->assertAuthenticatedAs(User::sole());
    }

    public function test_register_stores_the_password_hashed_never_as_plain_text(): void
    {
        $this->post(route('register'), $this->validRegistration());

        $storedPassword = User::sole()->getAuthPassword();
        $this->assertNotSame('Secret@123', $storedPassword);
        $this->assertStringStartsWith('$2y$', $storedPassword);
        $this->assertTrue(Hash::check('Secret@123', $storedPassword));
    }

    public function test_register_gives_new_users_the_user_role(): void
    {
        $this->post(route('register'), $this->validRegistration());

        $this->assertSame('user', User::sole()->role);
    }

    public function test_register_ignores_a_role_sent_by_the_browser(): void
    {
        $this->post(route('register'), $this->validRegistration(['role' => 'admin']));

        $this->assertSame('user', User::sole()->role);
    }

    public function test_register_rejects_missing_fields(): void
    {
        $response = $this->post(route('register'), []);

        $response->assertSessionHasErrors([
            'name' => 'The name field is required.',
            'email' => 'The email field is required.',
            'password' => 'The password field is required.',
        ]);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_register_rejects_an_invalid_email(): void
    {
        $response = $this->post(route('register'), $this->validRegistration(['email' => 'not-an-email']));

        $response->assertSessionHasErrors(['email' => 'The email field must be a valid email address.']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_register_rejects_an_email_that_is_already_registered(): void
    {
        User::factory()->create(['email' => 'asha@example.com']);

        $response = $this->post(route('register'), $this->validRegistration());

        $response->assertSessionHasErrors(['email' => 'The email has already been taken.']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_register_rejects_mismatched_password_confirmation(): void
    {
        $response = $this->post(route('register'), $this->validRegistration(['password_confirmation' => 'Different@123']));

        $response->assertSessionHasErrors(['password' => 'The password field confirmation does not match.']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_register_rejects_a_password_shorter_than_8_characters(): void
    {
        $response = $this->post(route('register'), $this->validRegistration([
            'password' => 'short',
            'password_confirmation' => 'short',
        ]));

        $response->assertSessionHasErrors(['password' => 'The password field must be at least 8 characters.']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_with_valid_credentials_authenticates_and_redirects_to_courses(): void
    {
        $user = User::factory()->create(['email' => 'asha@example.com', 'password' => 'Secret@123']);

        $response = $this->post(route('login'), ['email' => 'asha@example.com', 'password' => 'Secret@123']);

        $response->assertRedirect(route('courses.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_redirects_to_the_page_the_guest_originally_asked_for(): void
    {
        User::factory()->create(['email' => 'asha@example.com', 'password' => 'Secret@123']);
        $this->get(route('students.index'));

        $response = $this->post(route('login'), ['email' => 'asha@example.com', 'password' => 'Secret@123']);

        $response->assertRedirect(route('students.index'));
    }

    /**
     * @param  array{email: string, password: string}  $credentials
     */
    #[DataProvider('invalidCredentials')]
    public function test_login_with_invalid_credentials_shows_one_generic_error(array $credentials): void
    {
        User::factory()->create(['email' => 'asha@example.com', 'password' => 'Secret@123']);

        $response = $this->from(route('login'))->post(route('login'), $credentials);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'The provided credentials do not match our records.'])
            ->assertSessionHasInput('email', $credentials['email'])
            ->assertSessionMissing('_old_input.password');
        $this->assertGuest();
    }

    /**
     * @return array<string, array{array{email: string, password: string}}>
     */
    public static function invalidCredentials(): array
    {
        return [
            'wrong password' => [['email' => 'asha@example.com', 'password' => 'Wrong@123']],
            'unknown email' => [['email' => 'nobody@example.com', 'password' => 'Secret@123']],
        ];
    }

    public function test_login_regenerates_the_session_id(): void
    {
        User::factory()->create(['email' => 'asha@example.com', 'password' => 'Secret@123']);
        $sessionIdBeforeLogin = Str::random(40);

        $this->withCookie(config('session.cookie'), $sessionIdBeforeLogin)
            ->post(route('login'), ['email' => 'asha@example.com', 'password' => 'Secret@123']);

        $this->assertNotSame($sessionIdBeforeLogin, session()->getId());
    }

    public function test_failed_login_keeps_the_same_session_id(): void
    {
        User::factory()->create(['email' => 'asha@example.com', 'password' => 'Secret@123']);
        $sessionIdBeforeLogin = Str::random(40);

        $this->withCookie(config('session.cookie'), $sessionIdBeforeLogin)
            ->post(route('login'), ['email' => 'asha@example.com', 'password' => 'Wrong@123']);

        $this->assertSame($sessionIdBeforeLogin, session()->getId());
    }

    public function test_logout_logs_the_user_out_invalidates_session_and_regenerates_token(): void
    {
        $this->actingAs(User::factory()->create())->get(route('courses.index'));
        session()->put('remembered', 'value');
        $tokenBeforeLogout = session()->token();

        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNull(session('remembered'));
        $this->assertNotSame($tokenBeforeLogout, session()->token());
    }

    public function test_protected_pages_are_not_reachable_after_logout(): void
    {
        $this->actingAs(User::factory()->create())->post(route('logout'));

        $response = $this->get(route('courses.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_logout_only_accepts_post_requests(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get('/logout');

        $response->assertMethodNotAllowed();
        $this->assertAuthenticated();
    }

    public function test_logged_in_user_is_sent_away_from_the_login_page(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('login'));

        $response->assertRedirect(route('dashboard'));
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function validRegistration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Asha Rai',
            'email' => 'asha@example.com',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
        ], $overrides);
    }
}
