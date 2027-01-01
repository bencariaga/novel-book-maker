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

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase;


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

}
