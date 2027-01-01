<?php

declare(strict_types=1);

namespace Tests\Feature\Workspace\Editor;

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

class WorkspaceEditorAndAutosaveTest extends TestCase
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
