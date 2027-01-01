<?php

declare(strict_types=1);

namespace Tests\Feature\Authentication;

use App\Features\Novels\Workspace\Actions\TimelineMutationAction;
use App\Features\Novels\Workspace\Actions\WorldbuildingMutationAction;
use App\Livewire\Pages\Novels\Workspace;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Franchise;
use App\Models\Novel;
use App\Models\Scene;
use App\Models\Setting;
use App\Models\Storyline;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AuthSecurityAndRecoveryTest extends TestCase
{
    use RefreshDatabase;


    public function test_password_recovery_requires_a_reset_notification_not_a_plain_password(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'author@example.com',
            'password' => Hash::make('OldSecretPassword123!'),
        ]);

        $response = $this->from(route('login'))
            ->post(route('password.email'), [
                'email' => 'author@example.com',
                'password' => 'BrandNewPassword123!',
                'password_confirmation' => 'BrandNewPassword123!',
            ]);

        $response->assertRedirect(route('login'));
        Notification::assertSentTo($user, ResetPassword::class);
        static::assertTrue(Hash::check('OldSecretPassword123!', $user->fresh()?->password));
    }


    public function test_password_recovery_validates_the_email_address(): void
    {
        $response = $this->post(route('password.email'), [
            'email' => 'nonexistent@example.com',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ]);

        $response->assertSessionHasErrors(['email']);
    }


    public function test_login_endpoint_is_throttled_after_repeated_failed_attempts(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => 'nobody@example.com',
                'password' => 'incorrect-password',
            ]);
        }

        $this->post(route('login.store'), [
            'email' => 'nobody@example.com',
            'password' => 'incorrect-password',
        ])
            ->assertTooManyRequests();
    }


    public function test_password_reset_request_endpoint_is_throttled(): void
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->post(route('password.email'), [
                'email' => 'nobody@example.com',
            ]);
        }

        $this->post(route('password.email'), [
            'email' => 'nobody@example.com',
        ])
            ->assertTooManyRequests();
    }


    public function test_login_page_injects_livewire_assets(): void
    {
        $response = $this->get(route('login'));
        $response->assertOk();
        $response->assertSee('livewire', false);
    }


    public function test_registration_page_injects_livewire_assets(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('livewire', false);
    }


    public function test_password_recovery_page_injects_livewire_assets(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('livewire', false);
    }

}
