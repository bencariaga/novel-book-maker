<?php

declare(strict_types=1);

namespace Tests\Feature;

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

class Phase2AuthenticationAndNavigationTest extends TestCase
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

    public function test_profile_page_requires_authentication(): void
    {
        $response = $this->get(route('profile.edit'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_profile_page(): void
    {
        $user = User::factory()->create([
            'name' => 'Virginia Woolf',
            'email' => 'virginia@example.com',
        ]);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response
            ->assertOk()
            ->assertSee('Author Profile')
            ->assertSee('Virginia Woolf')
            ->assertSee('virginia@example.com');
    }

    public function test_user_can_update_profile_details(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
        ]);

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ]);

        $response->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Profile information updated successfully.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ]);
    }

    public function test_profile_email_update_rejects_duplicate_email(): void
    {
        $user1 = User::factory()->create(['email' => 'first@example.com']);
        $user2 = User::factory()->create(['email' => 'second@example.com']);

        $response = $this->actingAs($user2)->put(route('profile.update'), [
            'name' => 'Second User',
            'email' => 'first@example.com',
        ]);

        $response->assertSessionHasErrors(['email']);
        static::assertSame('second@example.com', $user2->fresh()?->email);
    }

    public function test_user_can_update_password_with_correct_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('CurrentSecret123!'),
        ]);

        $response = $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'CurrentSecret123!',
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'BrandNewPassword123!',
        ]);

        $response->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Password changed successfully.');

        static::assertTrue(Hash::check('BrandNewPassword123!', $user->fresh()?->password));
    }

    public function test_profile_password_update_fails_with_incorrect_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('CurrentSecret123!'),
        ]);

        $response = $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'WrongPassword123!',
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'BrandNewPassword123!',
        ]);

        $response->assertSessionHasErrors(['current_password']);
        static::assertTrue(Hash::check('CurrentSecret123!', $user->fresh()?->password));
    }

    public function test_profile_password_update_fails_with_mismatched_confirmation(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('CurrentSecret123!'),
        ]);

        $response = $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'CurrentSecret123!',
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'DifferentPassword123!',
        ]);

        $response->assertSessionHasErrors(['password']);
        static::assertTrue(Hash::check('CurrentSecret123!', $user->fresh()?->password));
    }

    public function test_novels_index_renders_standalone_and_authorized_franchise_novels(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $userFranchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'User Franchise',
            'slug' => 'user-franchise',
        ]);

        $otherFranchise = Franchise::create([
            'user_id' => $otherUser->id,
            'name' => 'Other Franchise',
            'slug' => 'other-franchise',
        ]);

        $userNovel = Novel::create([
            'franchise_id' => $userFranchise->id,
            'title' => 'My Personal Opus',
            'slug' => 'my-personal-opus',
            'author_name' => 'User Author',
        ]);

        Novel::create([
            'user_id' => $user->id,
            'franchise_id' => null,
            'title' => 'Standalone Masterpiece',
            'slug' => 'standalone-masterpiece',
            'author_name' => 'Anon Author',
        ]);

        Novel::create([
            'user_id' => $otherUser->id,
            'franchise_id' => null,
            'title' => 'Other Standalone Novel',
            'slug' => 'other-standalone-novel',
            'author_name' => 'Other Author',
        ]);

        $forbiddenNovel = Novel::create([
            'franchise_id' => $otherFranchise->id,
            'title' => 'Forbidden Realm',
            'slug' => 'forbidden-realm',
            'author_name' => 'Other Author',
        ]);

        $response = $this->actingAs($user)->get(route('novels.index'));

        $response
            ->assertOk()
            ->assertSee('My Personal Opus')
            ->assertSee('Standalone Masterpiece')
            ->assertDontSee('Other Standalone Novel')
            ->assertDontSee('Forbidden Realm');
    }

    public function test_an_unowned_standalone_novel_is_not_accessible_to_other_users(): void
    {
        $otherUser = User::factory()->create();
        $novel = Novel::create([
            'franchise_id' => null,
            'title' => 'Private Standalone Novel',
            'slug' => 'private-standalone-novel',
            'author_name' => 'Private Author',
        ]);

        $this
            ->actingAs($otherUser)
            ->get(route('novels.show', $novel))
            ->assertForbidden();

        $this
            ->actingAs($otherUser)
            ->get(route('novels.write', $novel))
            ->assertForbidden();

        $this
            ->actingAs($otherUser)
            ->delete(route('novels.destroy', $novel))
            ->assertForbidden();
    }

    public function test_accessible_novel_scope_matches_franchise_and_standalone_ownership_exactly(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownedFranchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Owned Franchise',
            'slug' => 'owned-franchise',
        ]);
        $foreignFranchise = Franchise::create([
            'user_id' => $otherUser->id,
            'name' => 'Foreign Franchise',
            'slug' => 'foreign-franchise',
        ]);

        $ownedFranchiseNovel = Novel::create([
            'franchise_id' => $ownedFranchise->id,
            'user_id' => $otherUser->id,
            'title' => 'Owned by Franchise',
            'slug' => 'owned-by-franchise',
            'author_name' => 'Owner',
        ]);
        $foreignFranchiseNovel = Novel::create([
            'franchise_id' => $foreignFranchise->id,
            'user_id' => $owner->id,
            'title' => 'Foreign by Franchise',
            'slug' => 'foreign-by-franchise',
            'author_name' => 'Other',
        ]);
        $ownedStandalone = Novel::create([
            'franchise_id' => null,
            'user_id' => $owner->id,
            'title' => 'Owned Standalone',
            'slug' => 'owned-standalone',
            'author_name' => 'Owner',
        ]);
        $foreignStandalone = Novel::create([
            'franchise_id' => null,
            'user_id' => $otherUser->id,
            'title' => 'Foreign Standalone',
            'slug' => 'foreign-standalone',
            'author_name' => 'Other',
        ]);

        $visibleIds = Novel::query()
            ->accessibleTo($owner)
            ->pluck('id');

        static::assertEqualsCanonicalizing(
            [$ownedFranchiseNovel->id, $ownedStandalone->id],
            $visibleIds->all(),
        );

        $this
            ->actingAs($owner)
            ->get(route('novels.show', $ownedFranchiseNovel))
            ->assertOk();
        $this
            ->actingAs($owner)
            ->get(route('novels.show', $foreignFranchiseNovel))
            ->assertForbidden();
        $this
            ->actingAs($owner)
            ->get(route('novels.show', $ownedStandalone))
            ->assertOk();
        $this
            ->actingAs($owner)
            ->get(route('novels.show', $foreignStandalone))
            ->assertForbidden();

        $ownedStandalone->delete();

        static::assertFalse(
            Novel::query()->accessibleTo($owner)->whereKey($ownedStandalone->id)->exists(),
        );
        static::assertTrue(
            Novel::withTrashed()->accessibleTo($owner)->whereKey($ownedStandalone->id)->exists(),
        );
    }

    public function test_accessible_novel_scope_includes_soft_deleted_owned_franchises(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownedFranchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Archived Owned Franchise',
            'slug' => 'archived-owned-franchise',
        ]);
        $ownedNovel = Novel::create([
            'franchise_id' => $ownedFranchise->id,
            'user_id' => $owner->id,
            'title' => 'Archived Owned Novel',
            'slug' => 'archived-owned-novel',
            'author_name' => 'Owner',
        ]);
        $foreignFranchise = Franchise::create([
            'user_id' => $otherUser->id,
            'name' => 'Archived Foreign Franchise',
            'slug' => 'archived-foreign-franchise',
        ]);
        $foreignNovel = Novel::create([
            'franchise_id' => $foreignFranchise->id,
            'user_id' => $owner->id,
            'title' => 'Archived Foreign Novel',
            'slug' => 'archived-foreign-novel',
            'author_name' => 'Owner',
        ]);

        $ownedFranchise->delete();
        $foreignFranchise->delete();

        $visibleIds = Novel::query()
            ->accessibleTo($owner)
            ->pluck('id');

        static::assertEquals([$ownedNovel->id], $visibleIds->all());
        static::assertFalse($visibleIds->contains($foreignNovel->id));
    }

    public function test_novel_ownership_migration_backfills_franchise_owners_only(): void
    {
        $owner = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Legacy Franchise',
            'slug' => 'legacy-franchise',
        ]);
        $franchisedNovel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Legacy Franchise Novel',
            'slug' => 'legacy-franchise-novel',
            'author_name' => 'Owner',
        ]);
        $standaloneNovel = Novel::create([
            'title' => 'Legacy Standalone Novel',
            'slug' => 'legacy-standalone-novel',
            'author_name' => 'Unknown',
        ]);

        $migration = require database_path('migrations/2026_12_02_120000_add_user_id_to_novels_table.php');
        $migration->down();
        $migration->up();

        static::assertTrue(Schema::hasColumn('novels', 'user_id'));
        $this->assertDatabaseHas('novels', ['id' => $franchisedNovel->id, 'user_id' => $owner->id]);
        $this->assertDatabaseHas('novels', ['id' => $standaloneNovel->id, 'user_id' => null]);
    }

    public function test_standalone_novels_from_soft_deleted_franchises_remain_private(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Archived Franchise',
            'slug' => 'archived-franchise',
        ]);
        $novel = Novel::create([
            'user_id' => $owner->id,
            'franchise_id' => $franchise->id,
            'title' => 'Archived Franchise Novel',
            'slug' => 'archived-franchise-novel',
            'author_name' => 'Owner',
        ]);
        $franchise->delete();

        $this
            ->actingAs($owner)
            ->get(route('novels.show', $novel))
            ->assertOk();

        $this
            ->actingAs($otherUser)
            ->get(route('novels.show', $novel))
            ->assertForbidden();
    }

    public function test_standalone_novel_search_and_sidebar_are_owner_scoped(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        Novel::create([
            'user_id' => $owner->id,
            'title' => 'Owner Standalone Novel',
            'slug' => 'owner-standalone-novel',
            'author_name' => $owner->name,
        ]);
        Novel::create([
            'user_id' => $otherUser->id,
            'title' => 'Private Standalone Novel',
            'slug' => 'private-standalone-novel',
            'author_name' => $otherUser->name,
        ]);

        $this
            ->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Owner Standalone Novel')
            ->assertDontSee('Private Standalone Novel');

        Livewire::actingAs($owner)
            ->test(SearchIndex::class)
            ->set('query', 'Standalone Novel')
            ->set('entity', 'novels')
            ->assertSee('Owner Standalone Novel')
            ->assertDontSee('Private Standalone Novel');
    }

    public function test_search_finds_owned_novels_and_franchises_with_partial_case_and_whitespace_variants(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $ownedFranchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'The Billionaire Son Archive',
            'slug' => 'the-billionaire-son-archive',
        ]);
        $ownedNovel = Novel::create([
            'franchise_id' => $ownedFranchise->id,
            'title' => 'The Billionaire Son Is in Love With Me',
            'slug' => 'the-billionaire-son-is-in-love-with-me',
            'author_name' => $owner->name,
        ]);
        Novel::create([
            'franchise_id' => Franchise::create([
                'user_id' => $other->id,
                'name' => 'Private Billionaire Franchise',
                'slug' => 'private-billionaire-franchise',
            ])->id,
            'title' => 'Private Billionaire Novel',
            'slug' => 'private-billionaire-novel',
            'author_name' => $other->name,
        ]);

        Livewire::actingAs($owner)
            ->test(SearchIndex::class)
            ->set('query', '  BILLIONaire   son  ')
            ->set('entity', 'novels')
            ->assertSee($ownedNovel->title)
            ->assertDontSee('Private Billionaire Novel');

        Livewire::actingAs($owner)
            ->test(SearchIndex::class)
            ->set('query', 'billionaire son archive')
            ->set('entity', 'franchises')
            ->assertSee($ownedFranchise->name)
            ->assertDontSee('Private Billionaire Franchise');
    }

    public function test_franchises_index_renders_only_authenticated_users_franchises(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $myFranchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'My Cosmic Chronicles',
            'slug' => 'my-cosmic-chronicles',
        ]);

        $otherFranchise = Franchise::create([
            'user_id' => $otherUser->id,
            'name' => 'Hidden Galactic Empire',
            'slug' => 'hidden-galactic-empire',
        ]);

        $response = $this->actingAs($user)->get(route('franchises.index'));

        $response
            ->assertOk()
            ->assertSee('My Cosmic Chronicles')
            ->assertDontSee('Hidden Galactic Empire');
    }

    public function test_novel_show_resolves_via_slug_and_enforces_authorization(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $userFranchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'Epic Stories',
            'slug' => 'epic-stories',
        ]);

        $otherFranchise = Franchise::create([
            'user_id' => $otherUser->id,
            'name' => 'Private Vault',
            'slug' => 'private-vault',
        ]);

        $userNovel = Novel::create([
            'franchise_id' => $userFranchise->id,
            'title' => 'The Grand Odyssey',
            'slug' => 'the-grand-odyssey',
            'author_name' => 'Traveler',
        ]);

        $otherNovel = Novel::create([
            'franchise_id' => $otherFranchise->id,
            'title' => 'Private Diary',
            'slug' => 'private-diary',
            'author_name' => 'Secret',
        ]);

        // Authorized user can view their novel via slug
        $this
            ->actingAs($user)
            ->get(route('novels.show', $userNovel))
            ->assertOk()
            ->assertSee('The Grand Odyssey');

        // Unauthorized user cannot view other user's novel
        $this
            ->actingAs($user)
            ->get(route('novels.show', $otherNovel))
            ->assertForbidden();
    }

    public function test_authenticated_user_can_create_standalone_novel(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('novels.store'), [
            'title' => 'The Brass Horizon',
            'blurb' => 'A story of distant stars.',
        ]);

        $novel = Novel::query()->where('title', 'The Brass Horizon')->first();

        static::assertNotNull($novel);
        $response->assertRedirect(route('novels.write', $novel));
        static::assertNull($novel->franchise_id);
        static::assertSame($user->id, $novel->user_id);

        $this
            ->actingAs($user)
            ->get(route('novels.show', $novel))
            ->assertOk();

        $this
            ->actingAs(User::factory()->create())
            ->get(route('novels.show', $novel))
            ->assertForbidden();
    }

    public function test_authenticated_user_cannot_create_novel_in_another_users_franchise(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Private Universe',
            'slug' => 'private-universe',
        ]);

        $this->actingAs($attacker)->post(route('novels.store'), [
            'title' => 'Stolen Manuscript',
            'franchise_id' => $franchise->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('novels', ['title' => 'Stolen Manuscript']);
    }

    public function test_authenticated_user_can_create_and_character_creation_is_owned_by_franchise(): void
    {
        $user = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'The Lantern Archive',
            'slug' => 'the-lantern-archive',
        ]);

        Livewire::actingAs($user)
            ->test(CharacterIndex::class)
            ->set('name', 'Mara Vale')
            ->set('summary', 'Cartographer and reluctant heroine.')
            ->set('franchiseId', $franchise->id)
            ->call('createCharacter')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'Character created.', type: 'success');

        $this->assertDatabaseHas('characters', [
            'franchise_id' => $franchise->id,
            'name' => 'Mara Vale',
        ]);
    }

    public function testSearchAndCharacterPagesUseTheirPageTitlesAndSharedSearchInput(): void
    {
        $user = User::factory()->create();
        $mobileTopbarSearch = 'href="' . route('search.index') . '" wire:navigate class="flex h-9 w-9';

        $this
            ->actingAs($user)
            ->get(route('search.index'))
            ->assertOk()
            ->assertSee('<title>Search | ' . config('app.name') . '</title>', false)
            ->assertSee('wire:model.live.debounce.250ms="query"', false)
            ->assertSee('field-input pl-11 text-sm', false)
            ->assertDontSee('md:w-80 lg:w-96 xl:w-[28rem]', false)
            ->assertDontSee($mobileTopbarSearch, false)
            ->assertSee('Search novels, franchises, characters, and settings...');

        $this
            ->get(route('characters.index'))
            ->assertOk()
            ->assertSee('New character')
            ->assertSee('x-data="{ showCreateForm: false }"', false)
            ->assertSee('showCreateForm = true;', false)
            ->assertDontSee('wire:click="$set', false)
            ->assertSee('wire:navigate', false)
            ->assertSee('md:w-80 lg:w-96 xl:w-[28rem]', false)
            ->assertSee($mobileTopbarSearch, false)
            ->assertSee('<title>Characters | ' . config('app.name') . '</title>', false);
    }

    public function test_search_results_render_their_required_details_with_narrow_queries(): void
    {
        $user = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'The Lantern Archive',
            'slug' => 'the-lantern-archive',
            'description' => 'A universe of lantern-lit stories.',
        ]);
        Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Lantern Novel',
            'slug' => 'lantern-novel',
            'author_name' => 'Writer',
            'subtitle' => 'Lantern subtitle',
            'blurb' => 'Lantern blurb',
        ]);
        Character::create([
            'franchise_id' => $franchise->id,
            'name' => 'Lantern Character',
            'summary' => 'Lantern character summary',
        ]);
        Setting::create([
            'franchise_id' => $franchise->id,
            'name' => 'Lantern Setting',
            'summary' => 'Lantern setting summary',
            'description' => 'Lantern setting description',
        ]);

        Livewire::actingAs($user)
            ->test(SearchIndex::class)
            ->set('query', 'Lantern')
            ->assertSee('The Lantern Archive')
            ->assertSee('Lantern Novel')
            ->assertSee('Lantern Character')
            ->assertSee('Lantern Setting');
    }

    public function test_input_groups_associate_validation_errors_with_shared_fields(): void
    {
        $this->from(route('login'))
            ->followingRedirects()
            ->post(route('login.store'), [
                'email' => 'invalid-email',
                'password' => '',
            ])
            ->assertOk()
            ->assertSee('field-input pl-10', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('id="email-error"', false)
            ->assertSee('id="password-error"', false);
    }

    public function test_authenticated_user_can_create_franchise(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('franchises.store'), [
            'name' => 'The Astral Chronicles',
            'description' => 'A connected set of interstellar novels.',
        ]);

        $franchise = Franchise::query()->where('name', 'The Astral Chronicles')->first();

        static::assertNotNull($franchise);
        static::assertSame($user->id, $franchise->user_id);
        $response->assertRedirect(route('franchises.show', $franchise));
    }

    public function test_franchise_show_resolves_via_slug_and_enforces_authorization(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $myFranchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'Kingdom of Light',
            'slug' => 'kingdom-of-light',
        ]);

        $otherFranchise = Franchise::create([
            'user_id' => $otherUser->id,
            'name' => 'Kingdom of Shadows',
            'slug' => 'kingdom-of-shadows',
        ]);

        // Authorized access via slug
        $this
            ->actingAs($user)
            ->get(route('franchises.show', $myFranchise))
            ->assertOk()
            ->assertSee('Kingdom of Light');

        // Unauthorized access forbidden
        $this
            ->actingAs($user)
            ->get(route('franchises.show', $otherFranchise))
            ->assertForbidden();
    }
}
