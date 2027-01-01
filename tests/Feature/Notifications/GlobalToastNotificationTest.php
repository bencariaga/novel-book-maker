<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalToastNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_toast_renders_types_transitions_and_independent_lifetimes(): void
    {
        $user = User::factory()->createOne();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('fa-circle-check', false)
            ->assertSee('fa-circle-xmark', false)
            ->assertSee('fa-triangle-exclamation', false)
            ->assertSee('fa-circle-info', false)
            ->assertSee('bottom-4', false)
            ->assertSee('sm:w-[25rem]', false)
            ->assertSee('overflow-x-hidden', false)
            ->assertSee('dark:bg-slate-900', false)
            ->assertSee('x-text="item.message"', false)
            ->assertSee('toast-progress', false)
            ->assertSee('@toast.window="add($event.detail)"', false)
            ->assertSee('window.setTimeout(() => this.dismiss(item.id), 5000)', false)
            ->assertSee('duration-300', false);
    }

    public function test_session_flash_notifications_are_deduplicated_and_rendered_as_text(): void
    {
        $message = '<img src=x onerror=alert(1)> Profile saved.';

        $response = $this->withSession([
            'success' => $message,
            'status' => $message,
        ])->get(route('login'));

        $response->assertOk()
            ->assertSee('x-text="item.message"', false)
            ->assertDontSee($message, false);

        self::assertSame(1, substr_count($response->getContent(), 'Profile saved.'));
        self::assertSame(1, substr_count($response->getContent(), 'onerror=alert(1)'));
    }
}
