<?php

declare(strict_types=1);

namespace Tests\Feature\Regression;

use App\Models\Chapter;
use App\Models\Character;
use App\Models\Franchise;
use App\Models\Novel;
use App\Models\Scene;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StabilizationRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_character_index_renders_without_multiple_root_elements(): void
    {
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->get(route('characters.index'))
            ->assertOk()
            ->assertSee('Characters');
    }

    public function test_novel_show_renders_scenes_and_pov_from_scene_relationship(): void
    {
        $user = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'The Lantern Archives',
            'slug' => 'the-lantern-archives',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'The City Beneath Glass',
            'slug' => 'the-city-beneath-glass',
            'author_name' => 'Mara Vale',
        ]);
        $chapter = Chapter::create([
            'novel_id' => $novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
        ]);
        Chapter::create([
            'novel_id' => $novel->id,
            'parent_id' => $chapter->id,
            'title' => 'Nested Chapter',
            'slug' => 'nested-chapter',
        ]);
        $character = Character::create([
            'franchise_id' => $franchise->id,
            'name' => 'Eira',
        ]);
        Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'The Glass Harbor',
            'pov_character_id' => $character->id,
        ]);

        $this
            ->actingAs($user)
            ->get(route('novels.show', $novel))
            ->assertOk()
            ->assertSee('The Glass Harbor')
            ->assertSee('POV: Eira');
    }

    public function test_users_cannot_view_another_users_novel_or_franchise(): void
    {
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Private Franchise',
            'slug' => 'private-franchise',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Private Novel',
            'slug' => 'private-novel',
            'author_name' => 'Mara Vale',
        ]);

        $this
            ->actingAs($visitor)
            ->get(route('franchises.show', $franchise))
            ->assertForbidden();

        $this->get(route('novels.show', $novel))
            ->assertForbidden();

        $this
            ->actingAs($owner)
            ->get(route('franchises.show', $franchise))
            ->assertOk();
    }

    public function test_dashboard_only_lists_owned_franchises_and_their_novels(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'My Franchise',
            'slug' => 'my-franchise',
        ]);
        $otherFranchise = Franchise::create([
            'user_id' => $otherUser->id,
            'name' => 'Other Franchise',
            'slug' => 'other-franchise',
        ]);
        Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'My Novel',
            'slug' => 'my-novel',
            'author_name' => 'Mara Vale',
        ]);
        Novel::create([
            'franchise_id' => $otherFranchise->id,
            'title' => 'Other Novel',
            'slug' => 'other-novel',
            'author_name' => 'Another Author',
        ]);
        Novel::create([
            'user_id' => $user->id,
            'title' => 'Standalone Novel',
            'slug' => 'standalone-novel',
            'author_name' => 'Mara Vale',
        ]);

        $this
            ->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('My Franchise')
            ->assertSee('My Novel')
            ->assertSee('Standalone Novel')
            ->assertDontSee('Other Franchise')
            ->assertDontSee('Other Novel');
    }

    public function test_dashboard_counts_words_without_hydrating_chapter_or_scene_models(): void
    {
        $owner = User::factory()->create();
        $foreignOwner = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Owned World',
            'slug' => 'owned-world',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Owned Story',
            'slug' => 'owned-story',
            'author_name' => 'Owner',
        ]);
        $chapter = Chapter::create([
            'novel_id' => $novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'content' => '<p>chapter words</p>',
        ]);
        Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Cached Scene',
            'content' => 'scene words here',
            'word_count' => 3,
        ]);
        Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Legacy Scene',
            'content' => 'legacy scene',
            'word_count' => 0,
        ]);
        $foreignNovel = Novel::create([
            'user_id' => $foreignOwner->id,
            'title' => 'Foreign Story',
            'slug' => 'foreign-story',
            'author_name' => 'Other',
        ]);
        Chapter::create([
            'novel_id' => $foreignNovel->id,
            'title' => 'Foreign Chapter',
            'slug' => 'foreign-chapter',
            'content' => 'not included',
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('stats', static fn (array $stats): bool => $stats['words'] === 7)
            ->assertViewHas('novels', static function ($novels) use ($novel): bool {
                $visibleNovel = $novels->sole();

                return $visibleNovel->is($novel)
                    && $visibleNovel->getAttribute('chapters_count') === 1
                    && ! $visibleNovel->relationLoaded('chapters');
            });
    }

    public function test_empty_dashboard_returns_zero_metrics(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('novels', static fn ($novels): bool => $novels->isEmpty())
            ->assertViewHas('stats', [
                'words' => 0,
                'chapters' => 0,
                'active' => 0,
            ]);
    }

    public function test_users_can_request_and_complete_a_password_reset(): void
    {
        $user = User::factory()->create([
            'email' => 'alice@example.com',
            'password' => 'old-password',
        ]);

        Notification::fake();

        $this
            ->from(route('login'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('login'));

        Notification::assertSentTo($user, ResetPassword::class);
        $notification = Notification::sent($user, ResetPassword::class)->first();
        static::assertInstanceOf(ResetPassword::class, $notification);
        $token = $notification->token;

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk();

        $this
            ->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('login'));

        static::assertTrue(Auth::attempt([
            'email' => $user->email,
            'password' => 'new-password-123',
        ]));
    }

    public function test_user_mass_assignment_rules_are_not_globally_disabled(): void
    {
        $this->expectException(MassAssignmentException::class);

        User::create([
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => bin2hex(random_bytes(16)),
            'remember_token' => 'attacker-controlled',
        ]);
    }
}
