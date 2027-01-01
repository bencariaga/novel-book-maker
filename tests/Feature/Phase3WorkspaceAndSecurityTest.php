<?php

declare(strict_types=1);

namespace Tests\Feature;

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

class Phase3WorkspaceAndSecurityTest extends TestCase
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

    public function test_workspace_mount_eager_loads_chapters_scenes_and_characters_without_lazy_load_exception(): void
    {
        $user = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'Chronicles',
            'slug' => 'chronicles',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'The Great Tale',
            'slug' => 'the-great-tale',
            'author_name' => 'Scholar',
        ]);

        $chapter = Chapter::create([
            'novel_id' => $novel->id,
            'title' => 'Prologue',
            'slug' => 'prologue',
            'sort_order' => 1,
        ]);

        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Opening Scene',
            'sort_order' => 1,
            'status' => 'draft',
            'importance' => 2,
        ]);

        $character = Character::create([
            'franchise_id' => $franchise->id,
            'name' => 'Protagonist',
            'status' => 'active',
        ]);

        $novel->characters()->attach($character->id, [
            'role' => 'Lead',
            'significance' => 'Main',
        ]);

        // Model::shouldBeStrict() is enabled in tests; this must not throw
        // LazyLoadingViolationException or MissingAttributeException.
        Livewire::actingAs($user)
            ->test(Workspace::class, ['novel' => $novel])
            ->set('activeTab', 'characters')
            ->assertOk()
            ->assertSee('The Great Tale')
            ->assertSee('Protagonist');
    }

    public function test_workspace_allows_updating_and_deleting_scene(): void
    {
        $user = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'Legends',
            'slug' => 'legends',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Novel One',
            'slug' => 'novel-one',
            'author_name' => 'Author One',
        ]);

        $chapter = Chapter::create([
            'novel_id' => $novel->id,
            'title' => 'Chapter 1',
            'slug' => 'chapter-1',
            'sort_order' => 1,
        ]);

        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Original Scene',
            'sort_order' => 1,
            'status' => 'draft',
            'importance' => 1,
        ]);

        Livewire::actingAs($user)
            ->test(Workspace::class, ['novel' => $novel])
            ->call('selectScene', $scene->id)
            ->set('editorTitle', 'Updated Scene Title')
            ->set('editorContent', 'Newly penned prose.')
            ->call('saveEditor')
            ->assertHasNoErrors();

        static::assertSame('Updated Scene Title', $scene->fresh()->title);

        Livewire::actingAs($user)
            ->test(Workspace::class, ['novel' => $novel])
            ->call('deleteSelectedScene', $scene->id);

        $this->assertDatabaseMissing('scenes', ['id' => $scene->id]);
    }

    public function test_workspace_allows_editing_and_detaching_character(): void
    {
        $user = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'Kingdoms',
            'slug' => 'kingdoms',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Crown of Embers',
            'slug' => 'crown-of-embers',
            'author_name' => 'Royal Scribe',
        ]);

        $character = Character::create([
            'franchise_id' => $franchise->id,
            'name' => 'Kaelen',
            'status' => 'active',
        ]);

        $novel->characters()->attach($character->id, [
            'role' => 'Scout',
            'significance' => 'Supporting',
        ]);

        Livewire::actingAs($user)
            ->test(Workspace::class, ['novel' => $novel])
            ->call('selectCharacter', $character->id)
            ->set('charEditName', 'Kaelen Swift')
            ->set('charEditRole', 'Chief Scout')
            ->set('charEditSignificance', 'Main')
            ->set('charEditStatus', 'active')
            ->call('saveCharacterIdentity')
            ->assertHasNoErrors();

        static::assertSame('Kaelen Swift', $character->fresh()->name);

        // Detach character from novel
        Livewire::actingAs($user)
            ->test(Workspace::class, ['novel' => $novel])
            ->call('detachCharacter', $character->id);

        $this->assertDatabaseMissing('novel_characters', [
            'novel_id' => $novel->id,
            'character_id' => $character->id,
        ]);

        // Franchise character record remains preserved
        $this->assertDatabaseHas('characters', [
            'id' => $character->id,
            'name' => 'Kaelen Swift',
        ]);
    }

    public function test_unauthorized_user_cannot_modify_or_delete_scenes(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $franchise = Franchise::create([
            'user_id' => $user1->id,
            'name' => 'Private Lore',
            'slug' => 'private-lore',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Secret Manuscript',
            'slug' => 'secret-manuscript',
            'author_name' => 'Anonymous',
        ]);

        $chapter = Chapter::create([
            'novel_id' => $novel->id,
            'title' => 'Confidential Chapter',
            'slug' => 'confidential-chapter',
        ]);

        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Secret Scene',
            'status' => 'draft',
            'importance' => 1,
        ]);

        Livewire::actingAs($user2)
            ->test(Workspace::class, ['novel' => $novel])
            ->assertForbidden();
    }

    public function test_workspace_tabs_render_without_lazy_loading_violation(): void
    {
        $user = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'Chronicles of Valen',
            'slug' => 'chronicles-of-valen',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'The Shadow King',
            'slug' => 'the-shadow-king',
            'author_name' => 'Eliza Valen',
        ]);

        $character = Character::create([
            'franchise_id' => $franchise->id,
            'name' => 'Valen Protagonist',
        ]);
        $novel->characters()->attach($character->id, ['significance' => 'Major']);

        $chapter = Chapter::create([
            'novel_id' => $novel->id,
            'title' => 'Prologue',
            'slug' => 'prologue',
            'sort_order' => 1,
        ]);

        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Opening Gambit',
            'sort_order' => 1,
            'status' => 'draft',
            'importance' => 1,
            'pov_character_id' => $character->id,
        ]);

        $component = Livewire::actingAs($user)
            ->test(Workspace::class, ['novel' => $novel]);

        $tabs = [
            'editor',
            'corkboard',
            'outline',
            'premise',
            'characters',
            'storylines',
            'matrix',
            'timeline',
            'world',
            'infos',
            'export',
        ];

        foreach ($tabs as $tab) {
            $component->call('setTab', $tab)->assertOk();
        }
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

    public function test_authorized_user_can_delete_scene(): void
    {
        $user = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'Solaris',
            'slug' => 'solaris',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Starfall',
            'slug' => 'starfall',
            'author_name' => 'Eliza Valen',
        ]);
        $chapter = Chapter::create([
            'novel_id' => $novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
        ]);
        $scene1 = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene 1',
            'sort_order' => 1,
        ]);
        $scene2 = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene 2',
            'sort_order' => 2,
        ]);

        Livewire::actingAs($user)
            ->test(Workspace::class, ['novel' => $novel])
            ->call('deleteSelectedScene', $scene1->id)
            ->assertSet('selectedSceneId', $scene2->id);

        $this->assertDatabaseMissing('scenes', ['id' => $scene1->id]);
        $this->assertDatabaseHas('scenes', ['id' => $scene2->id]);
        $this->assertDatabaseHas('chapters', ['id' => $chapter->id]);
    }

    public function test_unauthorized_user_cannot_delete_scene(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Solaris',
            'slug' => 'solaris',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Starfall',
            'slug' => 'starfall',
            'author_name' => 'Eliza Valen',
        ]);
        $chapter = Chapter::create([
            'novel_id' => $novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Sensitive Scene',
        ]);

        Livewire::actingAs($attacker)
            ->test(Workspace::class, ['novel' => $novel])
            ->assertForbidden();

        $this->assertDatabaseHas('scenes', ['id' => $scene->id]);
    }

    public function test_setting_hierarchy_cannot_reference_another_franchises_setting(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();

        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Owned Franchise',
            'slug' => 'owned-franchise',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Owned Novel',
            'slug' => 'owned-novel',
            'author_name' => $owner->name,
        ]);
        $otherFranchise = Franchise::create([
            'user_id' => $otherOwner->id,
            'name' => 'Other Franchise',
            'slug' => 'other-franchise',
        ]);
        $foreignParent = Setting::create([
            'franchise_id' => $otherFranchise->id,
            'name' => 'Private Parent',
            'slug' => 'private-parent',
            'setting_type' => 'Region',
        ]);
        $setting = Setting::create([
            'franchise_id' => $franchise->id,
            'name' => 'Owned Setting',
            'slug' => 'owned-setting',
            'setting_type' => 'City',
        ]);

        $action = app(WorldbuildingMutationAction::class);
        $createRejected = false;

        try {
            $action->createSetting($novel, [
                'parent_id' => $foreignParent->id,
                'name' => 'New Setting',
                'type' => 'City',
                'summary' => null,
                'description' => null,
            ]);
        } catch (ModelNotFoundException) {
            $createRejected = true;
        }

        static::assertTrue($createRejected);
        $this->assertDatabaseMissing('settings', [
            'franchise_id' => $franchise->id,
            'name' => 'New Setting',
        ]);

        $updateRejected = false;

        try {
            $action->updateSetting($novel, $setting->id, [
                'parent_id' => $foreignParent->id,
                'name' => $setting->name,
                'type' => 'City',
                'summary' => null,
                'description' => null,
            ]);
        } catch (ModelNotFoundException) {
            $updateRejected = true;
        }

        static::assertTrue($updateRejected);
        static::assertNull($setting->fresh()->parent_id);
    }

    public function test_timeline_event_cannot_reference_another_franchises_scene_or_storyline(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();

        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Owned Franchise',
            'slug' => 'owned-franchise',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Owned Novel',
            'slug' => 'owned-novel',
            'author_name' => $owner->name,
        ]);
        $timeline = Timeline::create([
            'franchise_id' => $franchise->id,
            'novel_id' => $novel->id,
            'name' => 'Owned Timeline',
            'slug' => 'owned-timeline',
            'scope' => 'novel',
        ]);
        $otherFranchise = Franchise::create([
            'user_id' => $otherOwner->id,
            'name' => 'Other Franchise',
            'slug' => 'other-franchise',
        ]);
        $otherNovel = Novel::create([
            'franchise_id' => $otherFranchise->id,
            'title' => 'Other Novel',
            'slug' => 'other-novel',
            'author_name' => $otherOwner->name,
        ]);
        $chapter = Chapter::create([
            'novel_id' => $otherNovel->id,
            'title' => 'Private Chapter',
            'slug' => 'private-chapter',
        ]);
        $foreignScene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Private Scene',
        ]);
        $foreignStoryline = Storyline::create([
            'novel_id' => $otherNovel->id,
            'title' => 'Private Storyline',
        ]);
        $action = app(TimelineMutationAction::class);

        foreach ([
            ['scene_id' => $foreignScene->id, 'storyline_id' => null],
            ['scene_id' => null, 'storyline_id' => $foreignStoryline->id],
        ] as $index => $foreignReferences) {
            $rejected = false;

            try {
                $action->createEvent($novel, $timeline->id, array_merge([
                    'title' => "Unauthorized Event {$index}",
                    'description' => null,
                    'date_label' => null,
                    'importance' => 'normal',
                    'setting_id' => null,
                    'character_ids' => [],
                ], $foreignReferences));
            } catch (ModelNotFoundException) {
                $rejected = true;
            }

            static::assertTrue($rejected);
        }

        $this->assertDatabaseMissing('events', [
            'franchise_id' => $franchise->id,
            'name' => 'Unauthorized Event 0',
        ]);
        $this->assertDatabaseMissing('events', [
            'franchise_id' => $franchise->id,
            'name' => 'Unauthorized Event 1',
        ]);
    }

    public function test_dark_mode_initial_html_renders_dark_class_when_cookie_is_present(): void
    {
        $response = $this->withUnencryptedCookie('novel-theme', 'dark')->get(route('login'));
        $response->assertOk();
        $response->assertSee('class="h-full dark"', false);

        $lightResponse = $this->withUnencryptedCookie('novel-theme', 'light')->get(route('login'));
        $lightResponse->assertOk();
        $lightResponse->assertDontSee('class="h-full dark"', false);
    }
}
