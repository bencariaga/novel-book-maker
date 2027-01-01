<?php

declare(strict_types=1);

namespace Tests\Feature\Workspace\ChaptersAndScenes;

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

class WorkspaceChapterAndSceneCrudTest extends TestCase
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



    public function test_workspace_livewire_can_create_chapter_and_scene(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('newChapterTitle', 'Chapter 1: The Beginning')
            ->call('createChapter')
            ->assertSet('saveNotification', '');

        $this->assertDatabaseHas('chapters', [
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1: The Beginning',
        ]);

        $chapter = Chapter::query()->where('novel_id', $this->novel->id)->first();
        static::assertNotNull($chapter);

        // Verify scene was auto-created
        $this->assertDatabaseHas('scenes', [
            'chapter_id' => $chapter->id,
            'title' => 'Scene 1',
        ]);
    }



    public function test_chapter_creation_action_creates_chapter_and_initial_scene_transactionally(): void
    {
        Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Existing Chapter',
            'slug' => 'existing-chapter',
            'sort_order' => 3,
            'status' => 'draft',
        ]);

        $created = app(ChapterCreationAction::class)
            ->createWithInitialScene($this->novel, 'Chapter 2: The Discovery');

        static::assertSame('Chapter 2: The Discovery', $created['chapter']->title);
        static::assertSame(4, $created['chapter']->sort_order);
        static::assertSame('draft', $created['chapter']->status);
        static::assertSame('Scene 1', $created['scene']->title);
        static::assertSame(1, $created['scene']->sort_order);
        static::assertSame($created['chapter']->id, $created['scene']->chapter_id);
        $this->assertDatabaseHas('chapters', [
            'id' => $created['chapter']->id,
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 2: The Discovery',
        ]);
        $this->assertDatabaseHas('scenes', [
            'id' => $created['scene']->id,
            'chapter_id' => $created['chapter']->id,
            'title' => 'Scene 1',
        ]);
    }



    public function test_scene_update_action_updates_scene_storyline_and_character_pivots_transactionally(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Original Scene',
            'content' => 'Original content',
            'sort_order' => 1,
        ]);
        $removedCharacter = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Previous Appearance',
        ]);
        $appearingCharacter = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'New Appearance',
        ]);
        $this->novel->characters()->attach([$removedCharacter->id, $appearingCharacter->id]);
        $scene->characters()->attach($removedCharacter->id);
        $oldStoryline = Storyline::create([
            'novel_id' => $this->novel->id,
            'title' => 'Old Thread',
            'sort_order' => 1,
        ]);
        $newStoryline = Storyline::create([
            'novel_id' => $this->novel->id,
            'title' => 'New Thread',
            'sort_order' => 2,
        ]);
        $scene->storylines()->attach($oldStoryline->id);

        $updated = app(SceneUpdateAction::class)->update(
            $this->novel,
            $scene->id,
            [
                'title' => 'Updated Scene',
                'content' => 'Updated content',
                'summary' => 'Updated summary',
                'notes' => 'Updated notes',
                'status' => 'draft',
                'importance' => 3,
                'pov_character_id' => null,
                'setting_id' => null,
                'event_id' => null,
                'target_words' => 1000,
                'word_count' => 2,
            ],
            [$newStoryline->id],
            [$appearingCharacter->id],
        );

        static::assertSame('Updated Scene', $updated->title);
        static::assertSame('Updated content', $updated->content);
        static::assertSame([$newStoryline->id], $updated->storylines()->pluck('storylines.id')->all());
        static::assertSame(
            [$appearingCharacter->id],
            $updated->characters()->pluck('characters.id')->all(),
        );
        $this->assertDatabaseHas('scenes', [
            'id' => $scene->id,
            'title' => 'Updated Scene',
            'word_count' => 2,
        ]);
        $this->assertDatabaseMissing('scene_storylines', [
            'scene_id' => $scene->id,
            'storyline_id' => $oldStoryline->id,
        ]);
        $this->assertDatabaseMissing('scene_characters', [
            'scene_id' => $scene->id,
            'character_id' => $removedCharacter->id,
        ]);
        $this->assertDatabaseHas('scene_characters', [
            'scene_id' => $scene->id,
            'character_id' => $appearingCharacter->id,
        ]);
    }



    public function test_scene_creation_action_appends_owned_scene_with_default_or_custom_title(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);
        Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene 1',
            'sort_order' => 1,
        ]);
        Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene 3',
            'sort_order' => 3,
        ]);

        $created = app(SceneCreationAction::class)
            ->create($chapter, 'Custom Scene');

        static::assertSame($chapter->id, $created->chapter_id);
        static::assertSame('Custom Scene', $created->title);
        static::assertSame(4, $created->sort_order);
        static::assertSame('idea', $created->status);
        static::assertSame(0, $created->word_count);

        $defaulted = app(SceneCreationAction::class)
            ->create($chapter, '   ');

        static::assertSame('Scene 5', $defaulted->title);
        static::assertSame(5, $defaulted->sort_order);
        $this->assertDatabaseCount('scenes', 4);
    }



    public function test_deleting_chapter_eager_loads_scenes_before_deleting_them(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter to delete',
            'slug' => 'chapter-to-delete',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene to delete',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('deleteSelectedChapter', $chapter->id)
            ->assertHasNoErrors()
            ->assertSet('selectedChapterId', null)
            ->assertSet('selectedSceneId', null)
            ->assertSet('editorTitle', '');

        $this->assertSoftDeleted('chapters', ['id' => $chapter->id]);
        $this->assertDatabaseMissing('scenes', ['id' => $scene->id]);
    }



    public function test_workspace_livewire_can_rename_chapter(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Draft Chapter',
            'slug' => 'draft-chapter',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('editChapter', $chapter->id)
            ->assertSet('editingChapterTitle', 'Draft Chapter')
            ->set('editingChapterTitle', 'Chapter 1: The Unmapped')
            ->call('updateChapter');

        $chapter->refresh();
        static::assertSame('Chapter 1: The Unmapped', $chapter->title);
    }



    public function test_workspace_livewire_can_reorder_chapters(): void
    {
        $ch1 = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1',
            'slug' => 'chapter-1',
            'sort_order' => 1,
        ]);

        $ch2 = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 2',
            'slug' => 'chapter-2',
            'sort_order' => 2,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('moveChapter', $ch1->id, 'down');

        $ch1->refresh();
        $ch2->refresh();

        static::assertSame(2, $ch1->sort_order);
        static::assertSame(1, $ch2->sort_order);

        // Test batch reordering array
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('reorderChapters', ['first' => $ch1->id, 'second' => $ch2->id]);

        $ch1->refresh();
        $ch2->refresh();

        static::assertSame(1, $ch1->sort_order);
        static::assertSame(2, $ch2->sort_order);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('reorderChapters', [['not-an-id']])
            ->assertHasErrors(['orderedIds.0' => 'integer']);
    }



    public function test_chapter_content_remains_visible_and_independently_editable_when_scenes_exist(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'content' => 'Distinct chapter-level manuscript.',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene One',
            'content' => 'Distinct scene-level manuscript.',
            'sort_order' => 1,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'editor')
            ->call('selectScene', $scene->id)
            ->assertSet('editorContent', 'Distinct scene-level manuscript.')
            ->assertSee('Chapter-level manuscript')
            ->assertSee('Distinct chapter-level manuscript.')
            ->call('selectChapter', $chapter->id)
            ->assertSet('editorContent', 'Distinct chapter-level manuscript.')
            ->set('editorContent', 'Updated chapter-level manuscript.')
            ->call('saveEditor');

        $chapter->refresh();
        $scene->refresh();
        static::assertSame('Updated chapter-level manuscript.', $chapter->content);
        static::assertSame('Distinct scene-level manuscript.', $scene->content);
    }



    public function test_cannot_attach_foreign_character_or_storyline_to_scene(): void
    {
        $otherFranchise = Franchise::create([
            'user_id' => $this->otherUser->getKey(),
            'name' => 'Foreign Franchise',
            'slug' => 'foreign-franchise',
        ]);

        $foreignCharacter = Character::create([
            'franchise_id' => $otherFranchise->id,
            'name' => 'Intruder',
            'status' => 'active',
        ]);
        $unattachedCharacter = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Unattached Cast Member',
            'status' => 'active',
        ]);

        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1',
            'slug' => 'chapter-1',
            'sort_order' => 1,
        ]);

        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene 1',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $scene->id)
            ->set('editorCharacterIds', [$unattachedCharacter->id])
            ->call('saveEditor')
            ->assertHasErrors(['editorCharacterIds']);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $scene->id)
            ->set('editorPovCharacterId', $foreignCharacter->id)
            ->call('saveEditor')
            ->assertHasErrors(['editorPovCharacterId']);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $scene->id)
            ->set('editorCharacterIds', [$foreignCharacter->id])
            ->call('saveEditor')
            ->assertHasErrors(['editorCharacterIds']);

        $this->assertDatabaseMissing('scene_characters', [
            'scene_id' => $scene->id,
            'character_id' => $foreignCharacter->id,
        ]);

        $scene->refresh();
        static::assertNull($scene->pov_character_id);
    }



    public function test_can_reorder_scenes_within_chapter_and_batch_reorder(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1',
            'slug' => 'chapter-1',
            'sort_order' => 1,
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

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('moveScene', $scene1->id, 'down');

        $scene1->refresh();
        $scene2->refresh();

        static::assertSame(2, $scene1->sort_order);
        static::assertSame(1, $scene2->sort_order);

        // Test batch reorder
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('reorderScenes', $chapter->id, ['first' => $scene1->id, 'second' => $scene2->id]);

        $scene1->refresh();
        $scene2->refresh();

        static::assertSame(1, $scene1->sort_order);
        static::assertSame(2, $scene2->sort_order);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('reorderScenes', $chapter->id, [['not-an-id']])
            ->assertHasErrors(['orderedIds.0' => 'integer']);
    }



    public function test_can_move_scene_across_chapters(): void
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
            'title' => 'Relocated Scene',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('moveSceneToChapter', $scene->id, $ch2->id);

        $scene->refresh();
        static::assertEquals($ch2->id, $scene->chapter_id);
        static::assertSame(1, $scene->sort_order);
    }


}
