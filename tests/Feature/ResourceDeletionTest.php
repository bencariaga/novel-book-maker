<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Pages\Characters\Show as CharacterShow;
use App\Livewire\Pages\Novels\Workspace;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Franchise;
use App\Models\Novel;
use App\Models\Scene;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ResourceDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_delete_own_franchise_and_ui_renders_delete_form(): void
    {
        $user = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'Chronicles of Dawn',
            'slug' => 'chronicles-of-dawn',
        ]);

        $this->actingAs($user)
            ->get(route('franchises.index'))
            ->assertOk()
            ->assertSee(route('franchises.destroy', $franchise), false);

        $this->actingAs($user)
            ->get(route('franchises.show', $franchise))
            ->assertOk()
            ->assertSee(route('franchises.destroy', $franchise), false);

        $this->actingAs($user)
            ->delete(route('franchises.destroy', $franchise))
            ->assertRedirect(route('franchises.index'));

        $this->assertSoftDeleted('franchises', ['id' => $franchise->id]);

        $this->actingAs($user)
            ->get(route('franchises.index'))
            ->assertOk()
            ->assertDontSee('/franchises/chronicles-of-dawn', false)
            ->assertSee('No franchises yet');
    }

    public function test_user_cannot_delete_another_users_franchise(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Owner Franchise',
            'slug' => 'owner-franchise',
        ]);

        $this->actingAs($other)
            ->delete(route('franchises.destroy', $franchise))
            ->assertForbidden();

        $this->assertNotSoftDeleted('franchises', ['id' => $franchise->id]);
    }

    public function test_authorized_user_can_delete_own_franchise_and_standalone_novels_without_deleting_franchise(): void
    {
        $user = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'Test Franchise',
            'slug' => 'test-franchise',
        ]);
        $franchiseNovel = Novel::create([
            'user_id' => $user->id,
            'franchise_id' => $franchise->id,
            'title' => 'Book One',
            'slug' => 'book-one',
            'author_name' => $user->name,
        ]);
        $standaloneNovel = Novel::create([
            'user_id' => $user->id,
            'franchise_id' => null,
            'title' => 'Standalone Tale',
            'slug' => 'standalone-tale',
            'author_name' => $user->name,
        ]);

        $this->actingAs($user)
            ->get(route('novels.index'))
            ->assertOk()
            ->assertSee(route('novels.destroy', $franchiseNovel), false)
            ->assertSee(route('novels.destroy', $standaloneNovel), false);

        $this->actingAs($user)
            ->get(route('novels.show', $franchiseNovel))
            ->assertOk()
            ->assertSee(route('novels.destroy', $franchiseNovel), false);

        $this->actingAs($user)
            ->delete(route('novels.destroy', $franchiseNovel))
            ->assertRedirect(route('novels.index'));

        $this->assertSoftDeleted('novels', ['id' => $franchiseNovel->id]);
        $this->assertNotSoftDeleted('franchises', ['id' => $franchise->id]);

        $this->actingAs($user)
            ->delete(route('novels.destroy', $standaloneNovel))
            ->assertRedirect(route('novels.index'));

        $this->assertSoftDeleted('novels', ['id' => $standaloneNovel->id]);
    }

    public function test_user_cannot_delete_another_users_novel(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Owner World',
            'slug' => 'owner-world',
        ]);
        $franchiseNovel = Novel::create([
            'user_id' => $owner->id,
            'franchise_id' => $franchise->id,
            'title' => 'Owner Book',
            'slug' => 'owner-book',
            'author_name' => $owner->name,
        ]);
        $standaloneNovel = Novel::create([
            'user_id' => $owner->id,
            'franchise_id' => null,
            'title' => 'Owner Standalone',
            'slug' => 'owner-standalone',
            'author_name' => $owner->name,
        ]);

        $this->actingAs($other)
            ->delete(route('novels.destroy', $franchiseNovel))
            ->assertForbidden();

        $this->actingAs($other)
            ->delete(route('novels.destroy', $standaloneNovel))
            ->assertForbidden();

        $this->assertNotSoftDeleted('novels', ['id' => $franchiseNovel->id]);
        $this->assertNotSoftDeleted('novels', ['id' => $standaloneNovel->id]);
    }

    public function test_authorized_user_can_archive_character_from_character_show_page(): void
    {
        $user = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'Character World',
            'slug' => 'character-world',
        ]);
        $character = Character::create([
            'franchise_id' => $franchise->id,
            'name' => 'Elena Vance',
        ]);

        Livewire::actingAs($user)
            ->test(CharacterShow::class, ['character' => $character])
            ->call('deleteCharacter')
            ->assertRedirect(route('characters.index'));

        $this->assertSoftDeleted('characters', ['id' => $character->id]);
    }

    public function test_workspace_chapter_deletion_handles_missing_chapter_and_cleans_up_scenes(): void
    {
        $user = User::factory()->create();
        $novel = Novel::create([
            'user_id' => $user->id,
            'franchise_id' => null,
            'title' => 'Workspace Novel',
            'slug' => 'workspace-novel',
            'author_name' => $user->name,
        ]);
        $chapter = Chapter::create([
            'novel_id' => $novel->id,
            'title' => 'Chapter 1',
            'slug' => 'chapter-1',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Opening Scene',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($user)
            ->test(Workspace::class, ['novel' => $novel])
            ->call('deleteSelectedChapter', 999999)
            ->assertDispatched('toast', type: 'warning')
            ->call('deleteSelectedChapter', $chapter->id)
            ->assertDispatched('toast', type: 'success');

        $this->assertSoftDeleted('chapters', ['id' => $chapter->id]);
        $this->assertDatabaseMissing('scenes', ['id' => $scene->id]);
    }
}
