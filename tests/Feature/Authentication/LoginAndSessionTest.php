<?php

declare(strict_types=1);

namespace Tests\Feature\Authentication;

use App\Livewire\Pages\Characters\Index as CharacterIndex;
use App\Livewire\Pages\Search\Index as SearchIndex;
use App\Models\Character;
use App\Models\Franchise;
use App\Models\Novel;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class LoginAndSessionTest extends TestCase
{
    use RefreshDatabase;


    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get(route('register'));

        $response
            ->assertOk()
            ->assertSee('Create your account')
            ->assertSee('Already have an account?');
    }


    public function test_new_users_can_register_and_are_automatically_authenticated(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Jane Austen',
            'email' => 'jane@example.com',
            'password' => 'Pride&Prejudice123',
            'password_confirmation' => 'Pride&Prejudice123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'name' => 'Jane Austen',
            'email' => 'jane@example.com',
        ]);

        $user = User::query()->where('email', 'jane@example.com')->first();
        static::assertNotNull($user);
        static::assertTrue(Hash::check('Pride&Prejudice123', $user->password));

        foreach ($response->headers->getCookies() as $cookie) {
            static::assertFalse(str_starts_with($cookie->getName(), 'remember_web_'));
        }
    }


    public function test_registration_rotates_the_guest_session_id(): void
    {
        $cookieName = config('session.cookie');
        $guestResponse = $this->get(route('register'));
        $guestCookie = $guestResponse->getCookie($cookieName, false);
        $guestSession = $guestResponse->getCookie($cookieName);

        static::assertNotNull($guestCookie);
        static::assertNotNull($guestSession);

        $response = $this->withCookie($cookieName, $guestCookie->getValue())
            ->post(route('register.store'), [
                'name' => 'New Author',
                'email' => 'new-author@example.com',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ]);

        $registeredSession = $response->getCookie($cookieName);

        static::assertNotNull($registeredSession);
        static::assertNotSame($guestSession->getValue(), $registeredSession->getValue());
        $this->assertAuthenticated();
    }


    public function test_registration_requires_valid_data(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => '',
            'email' => 'invalid-email',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'password']);
        $this->assertGuest();
    }


    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $response = $this->post(route('register.store'), [
            'name' => 'Duplicate User',
            'email' => 'existing@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }


    public function test_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'author@example.com',
            'password' => Hash::make('Secret123!'),
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'author@example.com',
            'password' => 'WrongPassword123!',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }


    public function test_login_form_has_no_remember_control_and_keeps_browser_credential_autocomplete_attributes(): void
    {
        $response = $this->get(route('login'));

        $response
            ->assertOk()
            ->assertDontSee('Remember me')
            ->assertDontSee('id="remember"', false)
            ->assertDontSee('name="remember"', false)
            ->assertSee('id="email"', false)
            ->assertSee('name="email"', false)
            ->assertSee('type="email"', false)
            ->assertSee('autocomplete="username"', false)
            ->assertSee('id="password"', false)
            ->assertSee('name="password"', false)
            ->assertSee('type="password"', false)
            ->assertSee('autocomplete="current-password"', false);
    }


    public function test_authenticated_user_is_redirected_away_from_login_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }


    public function test_login_succeeds_without_remember_parameter_or_recaller_cookie(): void
    {
        $user = User::factory()->create([
            'email' => 'remember@example.com',
            'password' => Hash::make('Secret123!'),
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'remember@example.com',
            'password' => 'Secret123!',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));

        foreach ($response->headers->getCookies() as $cookie) {
            static::assertFalse(str_starts_with($cookie->getName(), 'remember_web_'));
        }
    }


    public function test_legacy_remember_parameter_does_not_enable_persistent_authentication(): void
    {
        $user = User::factory()->create([
            'email' => 'legacy@example.com',
            'password' => Hash::make('Secret123!'),
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'legacy@example.com',
            'password' => 'Secret123!',
            'remember' => 'on',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));

        foreach ($response->headers->getCookies() as $cookie) {
            static::assertFalse(str_starts_with($cookie->getName(), 'remember_web_'));
        }
    }


    public function test_legacy_recaller_cookie_is_rejected_and_expired(): void
    {
        $user = User::factory()->create([
            'remember_token' => 'legacy-remember-token',
        ]);
        $guard = Auth::guard('web');
        static::assertInstanceOf(SessionGuard::class, $guard);

        $recallerName = $guard->getRecallerName();
        $recallerValue = implode('|', [
            (string) $user->getAuthIdentifier(),
            (string) $user->getRememberToken(),
            $guard->hashPasswordForCookie($user->getAuthPassword()),
        ]);

        Auth::forgetGuards();

        $response = $this->withCookie($recallerName, $recallerValue)
            ->get(route('dashboard'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();

        $expiredCookie = $response->getCookie($recallerName, false);
        static::assertNotNull($expiredCookie);
        static::assertLessThanOrEqual(time(), $expiredCookie->getExpiresTime());
    }


    public function test_logout_invalidates_session_and_protected_routes_require_login(): void
    {
        $user = User::factory()->create([
            'email' => 'logout@example.com',
            'password' => Hash::make('Secret123!'),
        ]);

        $this->post(route('login.store'), [
            'email' => 'logout@example.com',
            'password' => 'Secret123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $response = $this->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        Auth::forgetGuards();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }


    public function test_password_change_hash_mismatch_logs_out_authenticated_session(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('CurrentSecret123!'),
        ]);

        $response = $this
            ->actingAs($user)
            ->withSession(['password_hash_web' => 'stale-password-hash'])
            ->get(route('dashboard'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }


    public function test_password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'author@example.com',
            'password' => Hash::make('OldPassword123!'),
        ]);

        $token = Password::createToken($user);

        $response = $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]));
        $response->assertOk()->assertSee('Set a new password');

        $updateResponse = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $updateResponse->assertRedirect(route('login'));
        static::assertTrue(Hash::check('NewPassword123!', $user->fresh()?->password));
    }


    public function test_password_reset_fails_with_invalid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'author@example.com',
            'password' => Hash::make('OldPassword123!'),
        ]);

        $response = $this->post(route('password.update'), [
            'token' => 'invalid-token-value',
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertSessionHasErrors(['email']);
        static::assertTrue(Hash::check('OldPassword123!', $user->fresh()?->password));
    }


    public function test_guest_can_view_login_page(): void
    {
        $response = $this->get('/login');

        $response->assertOk()->assertSee('Lay your story on a workspace');
    }

}
