<?php

declare(strict_types=1);

namespace Tests\Feature\Franchises;

use App\Models\Franchise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FranchiseManagementTest extends TestCase
{
    use RefreshDatabase;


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
