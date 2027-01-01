<?php

declare(strict_types=1);

namespace Tests\Feature\Workspace;

use App\Features\Novels\Workspace\Actions\ChapterCreationAction;
use App\Features\Novels\Workspace\Actions\CharacterMutationAction;
use App\Features\Novels\Workspace\Actions\SceneCreationAction;
use App\Features\Novels\Workspace\Actions\SceneUpdateAction;
use App\Features\Novels\Workspace\Actions\TimelineMutationAction;
use App\Features\Novels\Workspace\Actions\WorldbuildingMutationAction;
use App\Features\Novels\Workspace\Queries\ChapterSceneQuery;
use App\Features\Novels\Workspace\Queries\CharacterWorkspaceQuery;
use App\Features\Novels\Workspace\Queries\TimelineQuery;
use App\Features\Novels\Workspace\Queries\WorldbuildingQuery;
use App\Features\Novels\Workspace\Services\ExportService;
use App\Features\Novels\Workspace\Services\ImportService;
use App\Features\Novels\Workspace\Services\ManuscriptAnalyticsService;
use App\Livewire\Pages\Novels\Workspace;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Culture;
use App\Models\Event;
use App\Models\Franchise;
use App\Models\MagicSystem;
use App\Models\Novel;
use App\Models\Scene;
use App\Models\Setting;
use App\Models\Storyline;
use App\Models\Timeline;
use App\Models\TimelineEvent;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class WorkspaceStorylinesAndBoardTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected User $otherUser;

    protected Franchise $franchise;

    protected Novel $novel;


    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->createOne();
        $this->otherUser = User::factory()->createOne();

        $this->franchise = Franchise::create([
            'user_id' => $this->user->getKey(),
            'name' => 'The Lantern Archives',
            'slug' => 'the-lantern-archives',
        ]);

        $this->novel = Novel::create([
            'franchise_id' => $this->franchise->id,
            'title' => 'The City Beneath Glass',
            'slug' => 'the-city-beneath-glass',
            'author_name' => 'Mara Vale',
            'target_words' => 50_000,
        ]);
    }


    public function test_corkboard_quick_edit_card_updates_scene_data(): void
    {
        $ch1 = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1',
            'slug' => 'ch-1',
            'sort_order' => 1,
        ]);

        $ch2 = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 2',
            'slug' => 'ch-2',
            'sort_order' => 2,
        ]);

        $scene = Scene::create([
            'chapter_id' => $ch1->id,
            'title' => 'Original Card Title',
            'summary' => 'Initial card summary',
            'status' => 'idea',
            'importance' => 1,
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('openQuickEditCard', $scene->id)
            ->assertSet('quickEditTitle', 'Original Card Title')
            ->assertSet('quickEditSummary', 'Initial card summary')
            ->set('quickEditTitle', 'Updated Index Card Title')
            ->set('quickEditSummary', 'New detailed synopsis for corkboard')
            ->set('quickEditStatus', 'draft')
            ->set('quickEditImportance', 3)
            ->set('quickEditChapterId', $ch2->id)
            ->call('saveQuickEditCard');

        $scene->refresh();
        static::assertSame('Updated Index Card Title', $scene->title);
        static::assertSame('New detailed synopsis for corkboard', $scene->summary);
        static::assertSame('draft', $scene->status);
        static::assertSame(3, $scene->importance);
        static::assertEquals($ch2->id, $scene->chapter_id);
    }


    public function test_quick_edit_requires_scene_and_destination_chapter_ids(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1',
            'slug' => 'ch-1',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Original scene',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('quickEditTitle', 'Changed scene')
            ->set('quickEditSceneId', null)
            ->set('quickEditChapterId', null)
            ->call('saveQuickEditCard')
            ->assertHasErrors(['quickEditSceneId', 'quickEditChapterId']);

        static::assertSame('Original scene', $scene->fresh()->title);
    }


    public function test_corkboard_and_outline_filters_do_not_mutate_data(): void
    {
        $ch = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1',
            'slug' => 'ch-1',
            'sort_order' => 1,
        ]);

        Scene::create([
            'chapter_id' => $ch->id,
            'title' => 'Searchable Key Scene',
            'summary' => 'Looking for the hidden library',
            'status' => 'draft',
            'sort_order' => 1,
        ]);

        Scene::create([
            'chapter_id' => $ch->id,
            'title' => 'Another Scene',
            'summary' => 'Unrelated event',
            'status' => 'finished',
            'sort_order' => 2,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'board')
            ->set('outlineSearch', 'library')
            ->assertSee('Searchable Key Scene')
            ->assertDontSee('Another Scene')
            ->set('filterStatus', 'finished')
            ->set('outlineSearch', '')
            ->assertSee('Another Scene')
            ->assertDontSee('Searchable Key Scene');

        // Verify total records in DB remain completely unchanged
        static::assertSame(2, $ch->scenes()->count());
    }


    public function test_corkboard_organism_renders_cards_and_preserves_filters(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Corkboard Chapter',
            'slug' => 'corkboard-chapter',
            'sort_order' => 1,
        ]);

        $matchedScene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Library Card',
            'summary' => 'Discover the hidden archive.',
            'status' => 'draft',
            'sort_order' => 1,
        ]);

        Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Departure Card',
            'summary' => 'The party leaves at dawn.',
            'status' => 'finished',
            'sort_order' => 2,
        ]);

        $storyline = Storyline::create([
            'novel_id' => $this->novel->id,
            'title' => 'Archive Mystery',
            'color' => 'red;background:url(//a.co)',
            'sort_order' => 1,
        ]);
        $matchedScene->storylines()->attach($storyline->id);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'board')
            ->assertSee('Board')
            ->assertSee('Corkboard Chapter')
            ->assertSee('Library Card')
            ->assertSee('Departure Card')
            ->assertSee('Discover the hidden archive.')
            ->assertSee('background-color: #0d9488', false)
            ->assertDontSee('background:url(//a.co)', false);

        $component
            ->set('outlineSearch', 'archive')
            ->assertSee('Library Card')
            ->assertDontSee('Departure Card')
            ->set('outlineSearch', '')
            ->set('filterStatus', 'finished')
            ->assertSee('Departure Card')
            ->assertDontSee('Library Card')
            ->set('filterStatus', 'all')
            ->set('filterChapterId', $chapter->id)
            ->assertSee('Library Card')
            ->assertSee('Departure Card')
            ->set('filterStorylineId', $storyline->id)
            ->assertSee('Library Card')
            ->assertDontSee('Departure Card');

        $this->assertDatabaseCount('scenes', 2);
    }


    public function test_outline_organism_renders_hierarchy_and_preserves_filters(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Opening Chapter',
            'slug' => 'opening-chapter',
            'sort_order' => 1,
        ]);

        $matchedScene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Library Discovery',
            'summary' => 'The hidden archive is found.',
            'status' => 'draft',
            'sort_order' => 1,
        ]);

        Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Finished Farewell',
            'summary' => 'The travelers depart.',
            'status' => 'finished',
            'sort_order' => 2,
        ]);

        $storyline = Storyline::create([
            'novel_id' => $this->novel->id,
            'title' => 'Archive Mystery',
            'sort_order' => 1,
        ]);
        $matchedScene->storylines()->attach($storyline->id);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'outline')
            ->assertSee('Outline')
            ->assertSee('Opening Chapter')
            ->assertSee('Library Discovery')
            ->assertSee('Finished Farewell');

        $component
            ->set('outlineSearch', ' Opening   Chapter ')
            ->assertSee('Library Discovery')
            ->assertSee('Finished Farewell')
            ->set('outlineSearch', '')
            ->set('outlineSearch', 'archive')
            ->assertSee('Library Discovery')
            ->assertDontSee('Finished Farewell')
            ->set('outlineSearch', '')
            ->set('filterStatus', 'finished')
            ->assertSee('Finished Farewell')
            ->assertDontSee('Library Discovery')
            ->set('filterStatus', 'all')
            ->set('filterStorylineId', $storyline->id)
            ->assertSee('Library Discovery')
            ->assertDontSee('Finished Farewell')
            ->set('outlineSearch', 'no-such-outline-record')
            ->assertSee('No outline records match your search filter.')
            ->assertDontSee('Opening Chapter')
            ->assertDontSee('Library Discovery');

        $this->assertDatabaseCount('scenes', 2);
    }


    public function test_workspace_livewire_can_manage_storylines(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('newStorylineTitle', 'Romance Subplot')
            ->set('newStorylineColor', '#e11d48')
            ->set('newStorylineDescription', 'Enemies to allies.')
            ->call('createStoryline');

        $this->assertDatabaseHas('storylines', [
            'novel_id' => $this->novel->id,
            'title' => 'Romance Subplot',
            'color' => '#e11d48',
        ]);

        $storyline = Storyline::query()
            ->where('novel_id', $this->novel->id)
            ->where('title', 'Romance Subplot')
            ->firstOrFail();
        $injectedColor = 'red;background:url(//a.co)';

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('editStoryline', $storyline->id)
            ->set('editStorylineColor', $injectedColor)
            ->call('updateStoryline')
            ->assertHasErrors(['editStorylineColor']);

        $this->assertDatabaseHas('storylines', [
            'id' => $storyline->id,
            'color' => '#e11d48',
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('newStorylineTitle', 'Unsafe Color')
            ->set('newStorylineColor', $injectedColor)
            ->call('createStoryline')
            ->assertHasErrors(['newStorylineColor']);

        $this->assertDatabaseMissing('storylines', [
            'novel_id' => $this->novel->id,
            'title' => 'Unsafe Color',
        ]);
    }


    public function test_workspace_livewire_can_manage_storylines_and_render_matrix(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('setTab', 'story-arcs')
            ->assertSee('Matrix Requires Both Characters and Storylines')
            ->assertDontSee('Character / Role');

        $storyline = Storyline::create([
            'novel_id' => $this->novel->id,
            'title' => 'The Shadow Guild Conspiracy',
            'color' => '#e11d48',
            'description' => 'Unraveling the merchant guild infiltration.',
            'sort_order' => 1,
        ]);

        $character = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Elian',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($character->id, ['role' => 'Investigator']);
        $appearingCharacter = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Mira',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($appearingCharacter->id, ['role' => 'Witness']);

        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Act 1: Clues',
            'slug' => 'act-1-clues',
            'sort_order' => 1,
        ]);

        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Dockside Interrogation',
            'pov_character_id' => $character->id,
            'sort_order' => 1,
        ]);

        $scene->storylines()->attach($storyline->id);
        $scene->characters()->attach($appearingCharacter->id);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('setTab', 'story-arcs')
            ->assertSet('activeTab', 'story-arcs')
            ->assertSee('Story Arcs')
            ->assertSee('wire:click="$set(\'activeTab\', \'characters\')"', false)
            ->assertSee('wire:click="$set(\'activeTab\', \'storylines\')"', false)
            ->assertSee('The Shadow Guild Conspiracy')
            ->assertSee('1 scenes in storyline')
            ->assertSee('Elian')
            ->assertSee('Investigator')
            ->assertSee('Mira')
            ->assertSee('1 scene appearance')
            ->assertSee('Dockside Interrogation')
            ->assertSee('Act 1: Clues')
            ->assertSee('wire:click="selectCharacter(' . $character->id . ')"', false)
            ->assertSee('wire:click="selectScene(' . $scene->id . ', ', false)
            ->assertHasNoErrors();

        $component
            ->call('selectCharacter', $character->id)
            ->assertSet('selectedCharacterId', $character->id)
            ->call('selectScene', $scene->id)
            ->assertSet('selectedSceneId', $scene->id);

        // Edit storyline
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('editStoryline', $storyline->id)
            ->set('editStorylineTitle', 'The Guild Coup')
            ->call('updateStoryline')
            ->assertHasNoErrors();

        $storyline->refresh();
        static::assertSame('The Guild Coup', $storyline->title);
    }


    public function test_matrix_scene_associations_are_searchable_persistent_and_authorized(): void
    {
        $storyline = Storyline::create([
            'novel_id' => $this->novel->id,
            'title' => 'Romantic Reckoning',
            'sort_order' => 1,
        ]);
        $character = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Sofia Matrix',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($character->id, [
            'role' => 'Protagonist',
            'significance' => 'Main',
        ]);
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'The Honest Conversation',
            'slug' => 'the-honest-conversation',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Campus Confession',
            'sort_order' => 1,
        ]);
        $otherStoryline = Storyline::create([
            'novel_id' => $this->novel->id,
            'title' => 'Another Storyline',
            'sort_order' => 2,
        ]);
        $otherStorylineScene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Another Storyline Scene',
            'sort_order' => 2,
        ]);
        $otherStorylineScene->characters()->attach($character->id);
        $otherStorylineScene->storylines()->attach($otherStoryline->id);
        $otherNovel = Novel::create([
            'franchise_id' => $this->franchise->id,
            'title' => 'Another Novel',
            'slug' => 'another-novel',
            'author_name' => 'Mara Vale',
        ]);
        $otherChapter = Chapter::create([
            'novel_id' => $otherNovel->id,
            'title' => 'Another Chapter',
            'slug' => 'another-chapter',
            'sort_order' => 1,
        ]);
        $foreignScene = Scene::create([
            'chapter_id' => $otherChapter->id,
            'title' => 'Campus Foreign Scene',
            'sort_order' => 1,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('setTab', 'story-arcs')
            ->call('openMatrixInspector', $character->id, $storyline->id)
            ->assertSet('matrixCharacterId', $character->id)
            ->assertSet('matrixStorylineId', $storyline->id)
            ->set('matrixSceneSearch', 'Campus')
            ->assertSee('Campus Confession')
            ->assertDontSee('Campus Foreign Scene')
            ->call('associateMatrixScene', $scene->id)
            ->call('associateMatrixScene', $scene->id)
            ->assertHasNoErrors();

        static::assertTrue($scene->characters()->whereKey($character->id)->exists());
        static::assertSame(1, $scene->characters()->whereKey($character->id)->count());
        static::assertTrue($scene->storylines()->whereKey($storyline->id)->exists());

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('setTab', 'story-arcs')
            ->call('openMatrixInspector', $character->id, $storyline->id)
            ->call('detachMatrixScene', $otherStorylineScene->id)
            ->assertHasNoErrors();

        static::assertTrue($otherStorylineScene->characters()->whereKey($character->id)->exists());
        static::assertTrue($otherStorylineScene->storylines()->whereKey($otherStoryline->id)->exists());

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('setTab', 'story-arcs')
            ->call('openMatrixInspector', $character->id, $storyline->id)
            ->call('associateMatrixScene', $foreignScene->id)
            ->assertNotFound();

        static::assertFalse($foreignScene->characters()->whereKey($character->id)->exists());
        static::assertFalse($foreignScene->storylines()->whereKey($storyline->id)->exists());

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('setTab', 'story-arcs')
            ->call('openMatrixInspector', $character->id, $storyline->id)
            ->set('matrixSceneSearch', 'Campus')
            ->assertSee('Remove appearance')
            ->call('detachMatrixScene', $scene->id)
            ->assertHasNoErrors();

        static::assertFalse($scene->characters()->whereKey($character->id)->exists());
        static::assertTrue($scene->storylines()->whereKey($storyline->id)->exists());
        static::assertModelExists($scene);

        Livewire::actingAs($this->otherUser)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->assertForbidden();
    }

}
