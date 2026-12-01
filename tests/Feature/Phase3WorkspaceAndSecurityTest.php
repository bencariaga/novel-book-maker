<?php

namespace Tests\Feature;

use App\Livewire\Pages\Novels\Workspace;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Franchise;
use App\Models\Novel;
use App\Models\Scene;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class Phase3WorkspaceAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_simplified_password_recovery_resets_password_in_local_environment(): void
    {
        $user = User::factory()->create([
            'email' => 'author@example.com',
            'password' => Hash::make('OldSecretPassword123!'),
        ]);

        $response = $this->post(route('password.email'), [
            'email' => 'author@example.com',
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'BrandNewPassword123!',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('BrandNewPassword123!', $user->fresh()->password));
    }

    public function test_simplified_password_recovery_validates_required_fields(): void
    {
        $response = $this->post(route('password.email'), [
            'email' => 'nonexistent@example.com',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ]);

        $response->assertSessionHasErrors(['email', 'password']);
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

        $this->assertEquals('Updated Scene Title', $scene->fresh()->title);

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

        $this->assertEquals('Kaelen Swift', $character->fresh()->name);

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
            $component->call('setTab', $tab)
                ->assertOk();
        }
    }

    public function test_login_and_auth_pages_inject_livewire_assets_and_alpine(): void
    {
        $response = $this->get(route('login'));
        $response->assertOk();
        $response->assertSee('livewire', false);

        $registerResponse = $this->get(route('register'));
        $registerResponse->assertOk();
        $registerResponse->assertSee('livewire', false);

        $forgotPasswordResponse = $this->get(route('password.request'));
        $forgotPasswordResponse->assertOk();
        $forgotPasswordResponse->assertSee('livewire', false);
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
