<?php

namespace Tests\Feature;

use App\Models\Franchise;
use App\Models\Inspiration;
use App\Models\InspirationLink;
use App\Models\Novel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_page(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200)
            ->assertSee('Continue your story');
    }

    public function test_logged_in_user_can_view_a_novel_with_inspiration_links(): void
    {
        $user = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'The Lantern Archives',
            'slug' => 'the-lantern-archives',
            'description' => 'A hidden archive of living myths.',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'The City Beneath Glass',
            'slug' => 'the-city-beneath-glass',
            'author_name' => 'Mara Vale',
            'blurb' => 'A hidden city beneath the glass.',
        ]);
        $inspiration = Inspiration::create([
            'franchise_id' => $franchise->id,
            'category' => 'works',
            'title' => 'A hidden city under glass',
            'description' => 'A city lost beneath a mirrored surface.',
        ]);

        InspirationLink::create([
            'inspiration_id' => $inspiration->id,
            'inspirationable_type' => Novel::class,
            'inspirationable_id' => $novel->id,
            'relationship_type' => 'Referenced',
        ]);

        $response = $this->actingAs($user)->get('/novels/' . $novel->slug);

        $response->assertStatus(200)
            ->assertSee('The City Beneath Glass');
    }
}
