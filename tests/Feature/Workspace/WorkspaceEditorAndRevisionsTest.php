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

class WorkspaceEditorAndRevisionsTest extends TestCase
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


    public function test_editor_inspector_renders_selected_scene_context_and_validation(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'The Observatory',
            'slug' => 'the-observatory',
            'sort_order' => 1,
        ]);
        $character = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Inspector POV',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($character->id, ['role' => 'Lead']);
        $appearingCharacter = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Supporting Cast',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($appearingCharacter->id, ['role' => 'Supporting']);
        $setting = Setting::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Glass Observatory',
            'slug' => 'glass-observatory',
            'setting_type' => 'Building',
        ]);
        $this->novel->settings()->attach($setting->id);
        $event = Event::create([
            'franchise_id' => $this->franchise->id,
            'title' => 'The Arrival',
        ]);
        $storyline = Storyline::create([
            'novel_id' => $this->novel->id,
            'title' => 'The Main Plot',
            'color' => '#0f766e',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'A Signal in the Sky',
            'status' => 'revised',
            'importance' => 4,
            'pov_character_id' => $character->id,
            'setting_id' => $setting->id,
            'event_id' => $event->id,
            'target_words' => 900,
            'sort_order' => 1,
        ]);
        $scene->storylines()->attach($storyline->id);
        $scene->characters()->attach($appearingCharacter->id);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'editor')
            ->call('selectScene', $scene->id)
            ->assertSet('selectedSceneId', $scene->id)
            ->assertSet('selectedChapterId', $chapter->id)
            ->assertSet('editorStatus', 'revised')
            ->assertSet('editorImportance', 4)
            ->assertSet('editorPovCharacterId', $character->id)
            ->assertSet('editorSettingId', $setting->id)
            ->assertSet('editorEventId', $event->id)
            ->assertSet('editorStorylineIds', [$storyline->id])
            ->assertSet('editorCharacterIds', [$appearingCharacter->id])
            ->assertSet('editorTargetWords', 900)
            ->assertSee('Scene Inspector')
            ->assertSee('Scene details')
            ->assertSee('Inspector POV')
            ->assertSee('Glass Observatory')
            ->assertSee('The Arrival')
            ->assertSee('The Main Plot')
            ->assertSee('Characters Appearing')
            ->assertSee('Supporting Cast')
            ->assertSee('Add storyline')
            ->assertSee('wire:click="$set(\'showNewStorylineModal\', true)"', false)
            ->assertSee('select-menu-indicator', false)
            ->assertSee(":class=\"{ 'is-open': open }\"", false)
            ->assertSee('aria-label="Characters appearing in scene"', false)
            ->assertSee('wire:model.live.debounce.500ms="editorTargetWords"', false)
            ->assertSee('wire:model.live="editorCharacterIds"', false)
            ->assertSee('wire:model.live="editorStorylineIds"', false)
            ->assertSee('wire:model.live.debounce.500ms="editorSummary"', false)
            ->assertSee('wire:click="deleteSelectedScene(' . $scene->id . ')"', false)
            ->call('saveEditor')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('scene_characters', [
            'scene_id' => $scene->id,
            'character_id' => $appearingCharacter->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'editor')
            ->call('selectScene', $scene->id)
            ->set('editorTargetWords', -1)
            ->call('saveEditor')
            ->assertHasErrors(['editorTargetWords'])
            ->assertSee('The editor target words field must be at least 0.');

        $scene->refresh();
        static::assertSame(900, $scene->target_words);
        static::assertSame('revised', $scene->status);
    }


    public function test_workspace_tab_switch_skips_clean_editor_saves_and_flushes_unsaved_content(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene One',
            'content' => 'Existing content.',
            'word_count' => 2,
            'sort_order' => 1,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel]);

        $queries = [];
        DB::listen(static function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $component->call('setTab', 'premise')->assertSet('activeTab', 'premise');

        static::assertFalse(collect($queries)->contains(
            static fn (string $sql): bool => preg_match('/^\s*(?:insert|update|delete)\b/i', $sql) === 1,
        ));

        $component
            ->call('setTab', 'editor')
            ->set('editorContent', 'Unsaved manuscript text.')
            ->call('setTab', 'premise')
            ->assertSet('activeTab', 'premise');

        static::assertSame('Unsaved manuscript text.', $scene->refresh()->content);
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


    public function test_workspace_livewire_can_save_editor_content(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1',
            'slug' => 'chapter-1',
            'sort_order' => 1,
        ]);

        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene 1',
            'content' => 'Old draft text',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'editor')
            ->call('selectScene', $scene->id)
            ->set('editorContent', 'New rich draft text for the novel scene.')
            ->set('editorStatus', 'revised')
            ->set('editorImportance', 4)
            ->call('saveEditor')
            ->assertDispatched('content-saved');

        $scene->refresh();
        static::assertSame('New rich draft text for the novel scene.', $scene->content);
        static::assertSame('revised', $scene->status);
        static::assertSame(4, $scene->importance);
        static::assertSame(8, $scene->word_count);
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


    public function test_creating_scene_flushes_pending_chapter_content_without_changing_existing_scenes(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'content' => 'Original chapter text.',
            'sort_order' => 1,
        ]);
        $existingScene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Existing Scene',
            'content' => 'Existing scene text.',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectChapter', $chapter->id)
            ->set('editorContent', 'Pending chapter text.')
            ->call('createScene', $chapter->id)
            ->assertSet('selectedChapterId', $chapter->id)
            ->assertSet('editorContent', '');

        $chapter->refresh();
        $existingScene->refresh();
        static::assertSame('Pending chapter text.', $chapter->content);
        static::assertSame('Existing scene text.', $existingScene->content);
        $this->assertDatabaseHas('scenes', [
            'chapter_id' => $chapter->id,
            'title' => 'Scene 2',
        ]);
    }


    public function test_creating_chapter_flushes_pending_scene_content_before_selection_changes(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Current Chapter',
            'slug' => 'current-chapter',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Current Scene',
            'content' => 'Original scene text.',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $scene->id)
            ->set('editorContent', 'Pending scene text.')
            ->set('newChapterTitle', 'Next Chapter')
            ->call('createChapter')
            ->assertSet('editorTitle', 'Scene 1')
            ->assertSet('editorContent', '');

        $scene->refresh();
        static::assertSame('Pending scene text.', $scene->content);
        $this->assertDatabaseHas('chapters', [
            'novel_id' => $this->novel->id,
            'title' => 'Next Chapter',
        ]);
    }


    public function test_editor_validation_failure_prevents_workspace_tab_switch(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene One',
            'content' => 'Persisted content.',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'editor')
            ->call('selectScene', $scene->id)
            ->set('editorTitle', '')
            ->call('setTab', 'premise')
            ->assertHasErrors(['editorTitle'])
            ->assertSet('activeTab', 'editor')
            ->assertSet('saveStatus', 'error');
    }


    public function test_workspace_defaults_to_metadata_and_rejects_invalid_tab_state(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->assertSet('activeTab', 'metadata')
            ->set('activeTab', 'invalid')
            ->assertSet('activeTab', 'metadata');
    }


    public function test_stale_scene_selection_action_cannot_replace_the_newer_editor_selection(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);
        $sceneA = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene A',
            'content' => 'Original A',
            'sort_order' => 1,
        ]);
        $sceneB = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene B',
            'content' => 'Original B',
            'sort_order' => 2,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $sceneA->id);
        $staleRevision = $component->get('editorRevision');

        $component
            ->set('editorContent', 'Saved before the newer selection')
            ->call('selectScene', $sceneB->id, $staleRevision)
            ->call('selectScene', $sceneA->id, $staleRevision)
            ->assertSet('selectedSceneId', $sceneB->id)
            ->assertSet('editorContent', 'Original B');

        $sceneA->refresh();
        $sceneB->refresh();
        static::assertSame('Saved before the newer selection', $sceneA->content);
        static::assertSame('Original B', $sceneB->content);
    }


    public function test_switching_scenes_saves_pending_dirty_content_automatically(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1',
            'slug' => 'chapter-1',
            'sort_order' => 1,
        ]);

        $sceneA = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene A',
            'content' => 'Initial text in A',
            'sort_order' => 1,
        ]);

        $sceneB = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene B',
            'content' => 'Initial text in B',
            'sort_order' => 2,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $sceneA->id)
            ->set('editorContent', 'Updated text in Scene A before switching')
            ->call('selectScene', $sceneB->id)
            ->assertSet('selectedSceneId', $sceneB->id)
            ->assertSet('editorTitle', 'Scene B')
            ->assertSet('editorContent', 'Initial text in B');

        $sceneA->refresh();
        static::assertSame('Updated text in Scene A before switching', $sceneA->content);
        static::assertSame(7, $sceneA->word_count);
    }


    public function test_switching_chapters_saves_pending_scene_content_before_selection_changes(): void
    {
        $chapterA = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter A',
            'slug' => 'chapter-a',
            'sort_order' => 1,
        ]);
        $chapterB = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter B',
            'slug' => 'chapter-b',
            'sort_order' => 2,
        ]);

        $sceneA = Scene::create([
            'chapter_id' => $chapterA->id,
            'title' => 'Scene A',
            'content' => 'Initial scene A',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $sceneA->id)
            ->set('editorContent', 'Saved before changing chapter')
            ->call('selectChapter', $chapterB->id)
            ->assertSet('selectedChapterId', $chapterB->id)
            ->assertSet('selectedSceneId', null)
            ->assertSet('editorTitle', 'Chapter B');

        $sceneA->refresh();
        static::assertSame('Saved before changing chapter', $sceneA->content);
    }


    public function test_stale_editor_revision_cannot_save_after_selection_changes(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);
        $sceneA = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene A',
            'content' => 'Original A',
            'sort_order' => 1,
        ]);
        $sceneB = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene B',
            'content' => 'Original B',
            'sort_order' => 2,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $sceneA->id)
            ->set('editorContent', 'Do not save')
            ->call('selectScene', $sceneB->id)
            ->call('saveEditor', false, 1)
            ->assertSet('editorContent', 'Original B');

        $sceneA->refresh();
        $sceneB->refresh();
        static::assertSame('Do not save', $sceneA->content);
        static::assertSame('Original B', $sceneB->content);
    }


    public function test_deleted_scene_reference_reports_save_error(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Soon Deleted',
            'content' => 'Original',
            'sort_order' => 1,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $scene->id);

        $scene->delete();

        $component
            ->set('editorContent', 'Unsaved deleted scene')
            ->call('saveEditor')
            ->assertSet('saveStatus', 'error')
            ->assertSet('saveNotification', 'Scene not found or was deleted.');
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


    public function test_editor_autosave_lifecycle_updates_save_status_and_persists_quietly(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Autosave Chapter',
            'slug' => 'autosave-chapter',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Autosave Scene',
            'content' => 'Initial text',
            'sort_order' => 1,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $scene->id)
            ->assertSet('saveStatus', 'saved')
            ->set('editorContent', 'Draft in progress...')
            ->assertSet('saveStatus', 'unsaved')
            ->assertSet('saveNotification', 'Unsaved changes');

        // Test quiet autosave
        $component
            ->call('autoSaveEditor', $component->get('editorRevision'))
            ->assertSet('saveStatus', 'saved')
            ->assertNotDispatched('content-saved');

        $scene->refresh();
        static::assertSame('Draft in progress...', $scene->content);
        static::assertSame(3, $scene->word_count);
    }


    public function test_editor_stale_revision_rejected_during_autosave(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Stale Test Chapter',
            'slug' => 'stale-test-chapter',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Stale Test Scene',
            'content' => 'Base text',
            'sort_order' => 1,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $scene->id);

        $currentRevision = $component->get('editorRevision');
        $staleRevision = $currentRevision - 1;

        $component->set('editorContent', 'Should not save with stale revision')
            ->call('autoSaveEditor', $staleRevision);

        $scene->refresh();
        static::assertSame('Base text', $scene->content);
    }


    public function test_editor_distraction_free_mode_renders_live_save_status_indicator(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Focus Mode Chapter',
            'slug' => 'focus-mode-chapter',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Focus Mode Scene',
            'content' => 'Focus content',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'editor')
            ->call('selectScene', $scene->id)
            ->assertSee('Exit Focus')
            ->assertSee('@click="distractionFree = true;', false)
            ->assertSee('@click="distractionFree = false;', false)
            ->assertDontSee('wire:click="toggleDistractionFree"', false)
            ->assertSee('All changes saved')
            ->set('editorContent', 'Writing with focus...')
            ->assertSet('saveStatus', 'unsaved')
            ->assertSee('Unsaved changes');
    }


    public function test_editor_canvas_contains_beforeunload_navigation_protection_script(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Guard Chapter',
            'slug' => 'guard-chapter',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Guard Scene',
            'content' => 'Protected text',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'editor')
            ->call('selectScene', $scene->id)
            ->assertSee('beforeunload', false)
            ->assertSee('isLocallyDirty', false)
            ->assertSee('markDirty()', false)
            ->assertSee('saveStatus === \'unsaved\'', false);
    }


    public function test_editor_title_and_content_changes_transition_to_unsaved_state(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Dirty State Chapter',
            'slug' => 'dirty-state-chapter',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Original Scene Title',
            'content' => 'Original content',
            'sort_order' => 1,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $scene->id)
            ->assertSet('saveStatus', 'saved');

        // Modifying editorTitle transitions saveStatus to unsaved
        $component
            ->set('editorTitle', 'Modified Scene Title')
            ->assertSet('saveStatus', 'unsaved')
            ->assertSet('saveNotification', 'Unsaved changes');

        // Saving returns saveStatus to saved
        $component->call('saveEditor')
            ->assertSet('saveStatus', 'saved');

        // Modifying editorContent transitions saveStatus to unsaved
        $component
            ->set('editorContent', 'Modified manuscript content')
            ->assertSet('saveStatus', 'unsaved')
            ->assertSet('saveNotification', 'Unsaved changes');

        // Failed validation retains error/unsaved protection
        $component
            ->set('editorTitle', '')
            ->call('saveEditor')
            ->assertHasErrors(['editorTitle' => 'required'])
            ->assertSet('saveStatus', 'error');
    }

}
