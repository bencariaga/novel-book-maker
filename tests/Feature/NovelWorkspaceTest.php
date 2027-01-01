<?php

declare(strict_types=1);

namespace Tests\Feature;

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

class NovelWorkspaceTest extends TestCase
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

    public function test_authenticated_user_can_access_novel_workspace(): void
    {
        $this
            ->actingAs($this->user)
            ->get(route('novels.write', $this->novel) . '?tab=editor')
            ->assertOk()
            ->assertSee('The City Beneath Glass')
            ->assertSee('class="grid grid-cols-1 gap-4 sm:gap-6"', false)
            ->assertSee('id="structure-panel"', false)
            ->assertSee('id="scene-inspector-panel"', false)
            ->assertSee('aria-controls="structure-panel"', false)
            ->assertSee('aria-controls="scene-inspector-panel"', false)
            ->assertSee(':aria-expanded="leftSidebarOpen"', false)
            ->assertSee(':aria-expanded="rightInspectorOpen"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee(':aria-current="!workflowModalOpen ? \'page\' : null"', false);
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

    public function test_workspace_navigation_renders_and_selects_all_eleven_sections(): void
    {
        $tabs = [
            'metadata' => 'Metadata',
            'premise' => 'Premise',
            'outline' => 'Outline',
            'board' => 'Board',
            'characters' => 'Characters',
            'storylines' => 'Storylines',
            'story-arcs' => 'Story Arcs',
            'worldbuilding' => 'Worldbuilding',
            'chronology' => 'Chronology',
            'editor' => 'Editor',
            'import-export' => 'Import / Export',
        ];

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->assertSee('Plan & Structure')
            ->assertSee('lg:grid-cols-[1fr_1.25fr_auto]', false)
            ->assertSee('Workspace Workflow Guide')
            ->assertSee('role="dialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('aria-label="Workspace sections"', false);

        static::assertSame(11, substr_count($component->html(), 'wire:key="workspace-tab-'));
        static::assertSame(1, substr_count($component->html(), '@click="workflowModalOpen = true"'));

        foreach ($tabs as $tab => $label) {
            $component
                ->assertSee($label)
                ->call('setTab', $tab)
                ->assertSet('activeTab', $tab);
        }

        $this->actingAs($this->user)
            ->get(route('novels.write', $this->novel) . '?tab=world')
            ->assertOk()
            ->assertSee('Worldbuilding')
            ->assertSee(':aria-current="!workflowModalOpen ? \'page\' : null"', false);
    }

    public function test_manuscript_word_frequency_analyzer_counts_significant_words(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);

        Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Opening',
            'sort_order' => 1,
            'content' => '<p>Lanterns glowed above the lantern market while lanterns flickered.</p>',
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'editor')
            ->call('analyzeManuscriptFrequency')
            ->assertSet('showFrequencyModal', true)
            ->assertSet('activeTab', 'editor')
            ->assertSee('Manuscript Word Frequency')
            ->assertSee('lanterns')
            ->assertSee('2');
    }

    public function test_manuscript_word_frequency_returns_an_empty_result_without_tokens(): void
    {
        $result = app(ManuscriptAnalyticsService::class)->analyzeWordFrequency($this->novel);

        static::assertSame([
            'totalWords' => 0,
            'uniqueWords' => 0,
            'topWords' => [],
        ], $result);
    }

    public function test_focus_button_has_no_spinner_and_word_frequency_button_is_scoped(): void
    {
        $html = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'editor')
            ->html();

        $focusPos = strpos($html, 'id="writing-focus-toggle"');
        static::assertNotFalse($focusPos);
        $focusSnippet = substr($html, $focusPos, 400);
        static::assertStringNotContainsString('fa-spinner', $focusSnippet);

        $freqPos = strpos($html, 'wire:click="analyzeManuscriptFrequency"');
        static::assertNotFalse($freqPos);
        $freqSnippet = substr($html, $freqPos, 450);
        static::assertStringContainsString('group-data-loading:inline-flex', $freqSnippet);
    }

    public function test_scene_character_pivot_enforces_foreign_keys_uniqueness_and_cascades(): void
    {
        static::assertTrue(Schema::hasTable('scene_characters'));

        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'The Observatory',
            'slug' => 'the-observatory',
            'sort_order' => 1,
        ]);
        $character = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Scene Character',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($character->id, ['role' => 'Supporting']);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'First Meeting',
            'sort_order' => 1,
        ]);

        try {
            DB::table('scene_characters')->insert([
                'scene_id' => 999999,
                'character_id' => $character->id,
            ]);
            self::fail('The scene-character foreign key must reject missing scenes.');
        } catch (QueryException) {
        }

        try {
            DB::table('scene_characters')->insert([
                'scene_id' => $scene->id,
                'character_id' => 999999,
            ]);
            self::fail('The scene-character foreign key must reject missing characters.');
        } catch (QueryException) {
        }

        $scene->characters()->attach($character->id);

        try {
            DB::table('scene_characters')->insert([
                'scene_id' => $scene->id,
                'character_id' => $character->id,
            ]);
            self::fail('The scene-character pair must be unique.');
        } catch (QueryException) {
        }

        $scene->delete();
        $this->assertDatabaseMissing('scene_characters', [
            'scene_id' => $scene->id,
            'character_id' => $character->id,
        ]);

        $secondScene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'A Later Meeting',
            'sort_order' => 2,
        ]);
        $secondScene->characters()->attach($character->id);
        $character->forceDelete();

        $this->assertDatabaseMissing('scene_characters', [
            'scene_id' => $secondScene->id,
            'character_id' => $character->id,
        ]);
    }

    public function test_metadata_goals_organism_renders_and_preserves_saved_book_info(): void
    {
        $this->novel->update([
            'subtitle' => 'The Glass Archive',
            'series_name' => 'The Lantern Archives',
            'volume_number' => 2,
            'genre' => 'Fantasy',
            'blurb' => 'A cartographer uncovers a buried city.',
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('setTab', 'metadata')
            ->assertSet('activeTab', 'metadata')
            ->assertSee('Book Metadata & Goals', false)
            ->assertSee('wire:click="saveBookInfo"', false)
            ->assertSee('wire:model.defer="novelTitle"', false)
            ->assertSee('wire:model.defer="novelSubtitle"', false)
            ->assertSee('wire:model.defer="novelAuthor"', false)
            ->assertSee('wire:model.defer="novelSeries"', false)
            ->assertSee('wire:model.defer="novelVolume"', false)
            ->assertSee('wire:model.defer="novelGenre"', false)
            ->assertSee('wire:model.defer="novelTargetWords"', false)
            ->assertSee('wire:model.defer="novelBlurb"', false)
            ->assertSet('novelTitle', 'The City Beneath Glass')
            ->assertSet('novelSubtitle', 'The Glass Archive')
            ->assertSet('novelAuthor', 'Mara Vale')
            ->assertSet('novelSeries', 'The Lantern Archives')
            ->assertSet('novelVolume', 2)
            ->assertSet('novelGenre', 'Fantasy')
            ->assertSet('novelTargetWords', 50_000)
            ->assertSet('novelBlurb', 'A cartographer uncovers a buried city.')
            ->set('novelTitle', 'The City Under Glass')
            ->set('novelSubtitle', 'A New Archive')
            ->set('novelAuthor', 'Mara Vale')
            ->set('novelSeries', 'The Glass Cartographers')
            ->set('novelVolume', 3)
            ->set('novelGenre', 'Speculative Fiction')
            ->set('novelTargetWords', 62_000)
            ->set('novelBlurb', 'A revised backcover description.')
            ->call('saveBookInfo')
            ->assertHasNoErrors()
            ->set('novelTargetWords', 99)
            ->call('saveBookInfo')
            ->assertHasErrors(['novelTargetWords'])
            ->set('novelTargetWords', 10_000_001)
            ->call('saveBookInfo')
            ->assertHasErrors(['novelTargetWords']);

        $this->assertDatabaseHas('novels', [
            'id' => $this->novel->id,
            'title' => 'The City Under Glass',
            'subtitle' => 'A New Archive',
            'series_name' => 'The Glass Cartographers',
            'volume_number' => 3,
            'genre' => 'Speculative Fiction',
            'author_name' => 'Mara Vale',
            'target_words' => 62_000,
            'blurb' => 'A revised backcover description.',
        ]);
    }

    public function test_authenticated_layout_has_accessible_livewire_navigation(): void
    {
        $this
            ->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="#main-content"', false)
            ->assertSee('wire:navigate', false)
            ->assertSee('aria-label="Primary navigation"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('id="mobile-navigation-dialog"', false)
            ->assertSee('aria-controls="mobile-navigation-dialog"', false)
            ->assertSee(':aria-expanded="mobileMenuOpen"', false)
            ->assertSee('x-trap.inert.noscroll="mobileMenuOpen"', false)
            ->assertSee('@keydown.escape.window="mobileMenuOpen = false"', false);
    }

    public function test_workspace_loads_worldbuilding_datasets_only_when_needed(): void
    {
        /** @var list<string> $queriedTables */
        $queriedTables = [];

        DB::listen(static function (QueryExecuted $query) use (&$queriedTables): void {
            if (preg_match('/\b(?:from|join)\s+["`]?([a-z0-9_]+)/i', $query->sql, $matches) === 1) {
                $queriedTables[] = strtolower($matches[1]);
            }
        });

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel]);

        $worldbuildingTables = [
            'cultures',
            'species',
            'languages',
            'religions',
            'organizations',
            'items',
            'technologies',
            'magic_systems',
            'timelines',
        ];

        foreach ($worldbuildingTables as $table) {
            static::assertNotContains($table, $queriedTables);
        }

        $this->assertInactiveWorldbuildingData();

        $queriedTables = [];
        $component->call('setTab', 'world')->assertSet('activeTab', 'worldbuilding');

        static::assertContains('cultures', $queriedTables);
        static::assertContains('magic_systems', $queriedTables);

        $this->assertActiveWorldbuildingData();
    }

    public function test_workspace_does_not_hydrate_all_novel_characters_for_editor_options(): void
    {
        $character = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Attached Character',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($character->id, ['role' => 'Lead']);

        $queries = [];
        DB::listen(static function (QueryExecuted $query) use (&$queries): void {
            $queries[] = strtolower($query->sql);
        });

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'editor');

        $characterOptionQueries = collect($queries)
            ->filter(static fn (string $sql): bool => str_contains($sql, 'from "characters" inner join "novel_characters"'))
            ->values();

        static::assertCount(1, $characterOptionQueries);
        static::assertStringContainsString('select "characters"."id", "characters"."name"', $characterOptionQueries[0]);
    }

    private function assertInactiveWorldbuildingData(): void
    {
        $worldbuildingQuery = app(WorldbuildingQuery::class);
        $inactiveData = $worldbuildingQuery->forWorkspace(
            $this->novel,
            'premise',
            false,
            false,
            false,
            '',
            null,
        );

        $this->assertCount(0, $inactiveData['cultures']);
        $this->assertCount(0, $inactiveData['magicSystems']);
        $this->assertSame(0, $inactiveData['worldCounts']['magic_systems']);
    }

    private function assertActiveWorldbuildingData(): void
    {
        $worldbuildingQuery = app(WorldbuildingQuery::class);
        $activeData = $worldbuildingQuery->forWorkspace(
            $this->novel,
            'worldbuilding',
            false,
            false,
            false,
            '',
            null,
        );

        $this->assertInstanceOf(Collection::class, $activeData['settings']);
        $this->assertInstanceOf(Collection::class, $activeData['cultures']);
        $this->assertInstanceOf(Collection::class, $activeData['magicSystems']);
    }

    public function test_workspace_loads_storyline_scene_data_only_for_relevant_tabs(): void
    {
        $storyline = Storyline::create([
            'novel_id' => $this->novel->id,
            'title' => 'The Hidden Motive',
            'sort_order' => 1,
        ]);
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'A Quiet Clue',
            'sort_order' => 1,
        ]);
        $scene->storylines()->attach($storyline->id);

        $queries = [];

        DB::listen(static function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel]);

        $queries = [];
        $component->set('activeTab', 'premise');
        static::assertFalse(collect($queries)->contains(static fn ($sql) => str_contains($sql, 'storylines')));

        $queries = [];
        $component->set('activeTab', 'story-arcs')->assertSet('activeTab', 'story-arcs');
        static::assertTrue(collect($queries)->contains(static fn ($sql) => str_contains($sql, 'storylines')));
        static::assertTrue(collect($queries)->contains(static fn ($sql) => str_contains($sql, 'scene_storylines')));
    }

    public function test_workspace_chapter_scene_query_only_loads_for_relevant_tabs(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);

        Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'A Quiet Clue',
            'sort_order' => 1,
        ]);

        $query = app(ChapterSceneQuery::class);

        static::assertCount(0, $query->chaptersForWorkspace($this->novel, 'premise', null, 'all', null, ''));

        $editorChapters = $query->chaptersForWorkspace($this->novel, 'editor', null, 'all', null, '');
        $editorChapter = $editorChapters->sole();
        $editorScene = $editorChapter->scenes->sole();
        static::assertSame('A Quiet Clue', $editorScene->title);
        static::assertNull($editorScene->content);

        static::assertCount(0, $query->chapterOptionsForWorkspace($this->novel, 'premise', false));
        static::assertCount(1, $query->chapterOptionsForWorkspace($this->novel, 'board', false));
    }

    public function test_workspace_word_counts_use_cached_scene_totals_and_preserve_legacy_fallback(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
            'content' => 'chapter text',
        ]);
        Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Cached Scene',
            'content' => 'one two three',
            'word_count' => 3,
            'sort_order' => 1,
        ]);
        Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Legacy Scene',
            'content' => 'four five',
            'word_count' => 0,
            'sort_order' => 2,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel]);

        static::assertSame(7, $component->viewData('totalWords'));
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

    public function test_unauthorized_user_cannot_access_another_users_novel_workspace(): void
    {
        $this
            ->actingAs($this->otherUser)
            ->get(route('novels.write', $this->novel))
            ->assertForbidden();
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

    public function test_export_service_compiles_markdown_html_and_text(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);

        Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'The Meeting',
            'content' => 'They met at the edge of the river.',
            'sort_order' => 1,
        ]);

        $exportService = app(ExportService::class);

        $markdown = $exportService->exportMarkdown($this->novel);
        static::assertStringContainsString('# The City Beneath Glass', $markdown);
        static::assertStringContainsString('## Chapter One', $markdown);
        static::assertStringContainsString('They met at the edge of the river.', $markdown);

        $html = $exportService->exportHtml($this->novel);
        static::assertStringContainsString('The City Beneath Glass</h1>', $html);
        static::assertStringContainsString('Chapter One', $html);

        $plain = $exportService->exportPlainText($this->novel);
        static::assertStringContainsString('The City Beneath Glass', $plain);
        static::assertStringContainsString('Chapter One', $plain);
    }

    public function test_workspace_import_export_tab_renders_controls_and_previews(): void
    {
        Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'import-export')
            ->assertSet('activeTab', 'import-export')
            ->assertSet('exportFormat', 'markdown')
            ->assertSet('exportScope', 'all')
            ->assertSee('Export Manuscript')
            ->assertSee('Import Manuscript')
            ->assertSee('Project Backup')
            ->assertSee('Restore Project Archive')
            ->assertSee('Markdown (.md)')
            ->assertSee('Plain Text (.txt)')
            ->assertSee('HTML Book (.html)')
            ->assertSee('MS Word (.doc)')
            ->assertSee('wire:model.live="exportFormat"', false)
            ->assertSee('wire:model="importFile"', false)
            ->assertSee('accept=".txt,.md"', false)
            ->assertSee('wire:model="projectImportFile"', false)
            ->assertSee('accept=".json"', false)
            ->assertSee('wire:click="handleExport"', false)
            ->assertSee('wire:click="handleProjectExport"', false)
            ->assertSee('wire:loading.attr="disabled"', false)
            ->assertDontSee('Extraction Preview')
            ->assertDontSee('Archive Inspection')
            ->set('exportScope', 'selected')
            ->assertSee('Chapter One')
            ->assertSee('wire:model.live="exportChapterIds"', false)
            ->set('manuscriptPreview', [
                'filename' => 'preview.md',
                'chapter_count' => 2,
                'scene_count' => 3,
                'total_words' => 1234,
            ])
            ->assertSee('Extraction Preview')
            ->assertSee('preview.md')
            ->assertSee('wire:click="commitManuscriptImport"', false)
            ->set('projectPreview', [
                'title' => 'Project Archive',
                'chapter_count' => 2,
                'scene_count' => 3,
                'character_count' => 4,
                'timeline_count' => 1,
            ])
            ->assertSee('Archive Inspection')
            ->assertSee('Project Archive')
            ->assertSee('wire:click="commitProjectImport"', false)
            ->assertHasNoErrors();

        $chapterCount = Chapter::query()->where('novel_id', $this->novel->id)->count();

        $component
            ->set('projectImportFile', UploadedFile::fake()->createWithContent('invalid.json', 'not json'))
            ->call('analyzeProjectFile')
            ->assertHasErrors(['projectImportFile'])
            ->assertSee('Invalid JSON archive:');

        static::assertSame($chapterCount, Chapter::query()->where('novel_id', $this->novel->id)->count());
    }

    public function test_workspace_export_actions_preserve_download_contracts(): void
    {
        $exportService = app(ExportService::class);
        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel->fresh()])
            ->set('activeTab', 'export');

        $options = [
            'include_scene_titles' => $component->get('exportIncludeTitles'),
            'include_summary' => $component->get('exportIncludeSummary'),
            'include_numbering' => $component->get('exportIncludeNumbering'),
            'include_title_page' => $component->get('exportIncludeTitlePage'),
            'chapter_ids' => null,
        ];

        $formats = [
            ['markdown', 'md', 'text/markdown', 'exportMarkdown'],
            ['txt', 'txt', 'text/plain', 'exportPlainText'],
            ['html', 'html', 'text/html', 'exportHtml'],
            ['docx', 'doc', 'application/msword', 'exportDocx'],
        ];

        foreach ($formats as [$format, $extension, $contentType, $method]) {
            $content = $exportService->{$method}($this->novel, $options);

            $component
                ->set('exportFormat', $format)
                ->call('handleExport')
                ->assertFileDownloaded(
                    "the-city-beneath-glass.{$extension}",
                    $content,
                    $contentType,
                );
        }

        $projectContent = '{"title":"Project archive payload"}';
        $projectExportService = \Mockery::mock(ExportService::class);
        $projectExportService
            ->shouldReceive('exportProjectJson')
            ->once()
            ->andReturn($projectContent);
        $this->app->instance(ExportService::class, $projectExportService);

        $component->call('handleProjectExport')
            ->assertFileDownloaded(
                'the-city-beneath-glass-project-backup.json',
                $projectContent,
                'application/json',
            );
    }

    public function test_import_service_splits_chapters_and_scenes(): void
    {
        $rawText = <<<'TEXT'
            # Chapter 1: The Dark Gate
            The night was cold and silent.

            ***
            Inside the fortress, fires were burning.

            ## Chapter 2: The Return
            They returned at dawn with the message.
            TEXT;

        $importService = app(ImportService::class);
        $result = $importService->importContent($this->novel, $rawText);

        static::assertSame(2, $result['chapters_created']);
        static::assertGreaterThanOrEqual(1, $result['scenes_created']);

        $this->assertDatabaseHas('chapters', [
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1: The Dark Gate',
        ]);

        $this->assertDatabaseHas('chapters', [
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 2: The Return',
        ]);
    }

    public function test_workspace_livewire_can_save_all_premise_stages(): void
    {
        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('setTab', 'premise')
            ->assertSet('activeTab', 'premise')
            ->assertSee('Premise', false)
            ->assertSee('Stage 1: Logline & One-Sentence Premise', false)
            ->assertSee('wire:model.live.debounce.1000ms="premiseOneSentence"', false)
            ->assertSee('wire:blur="autoSavePremise"', false)
            ->assertSee('wire:click="savePremise"', false)
            ->set(
                'premiseOneSentence',
                'When an apprentice cartographer discovers a forged coastline, '
                . 'she must navigate uncharted reefs or let her civilization fall.',
            )
            ->set(
                'premiseOneParagraph',
                'A dedicated cartographer discovers anomalies in royal maps. '
                . 'She embarks on a dangerous ocean voyage with a rogue crew. '
                . 'At the outer barrier, they encounter ancient ruins. '
                . 'After surviving betrayal, she returns with proof, forcing the empire into a new maritime age.',
            )
            ->set(
                'premiseOnePage',
                'The complete one-page synopsis detailing the 3-act narrative arc, '
                . 'character motives, turning points, and thematic resonance.',
            )
            ->set(
                'fullSynopsis',
                'Exhaustive master plot breakdown detailing character emotional journeys, '
                . 'lore rules, magic system constraints, and subplots.',
            )
            ->call('savePremise')
            ->assertHasNoErrors();

        $this->novel->refresh();
        $premiseOneSentence = $this->novel->premise_one_sentence;
        $premiseOneParagraph = $this->novel->premise_one_paragraph;
        $premiseOnePage = $this->novel->premise_one_page;
        $fullSynopsis = $this->novel->full_synopsis;
        static::assertNotNull($premiseOneSentence);
        static::assertNotNull($premiseOneParagraph);
        static::assertNotNull($premiseOnePage);
        static::assertNotNull($fullSynopsis);
        static::assertStringContainsString('apprentice cartographer', $premiseOneSentence);
        static::assertStringContainsString('dangerous ocean voyage', $premiseOneParagraph);
        static::assertStringContainsString('one-page synopsis', $premiseOnePage);
        static::assertStringContainsString('Exhaustive master plot', $fullSynopsis);

        $component
            ->set('premiseOneSentence', str_repeat('x', 10_001))
            ->call('savePremise')
            ->assertHasErrors(['premiseOneSentence'])
            ->assertSee('10000 characters');

        $this->novel->refresh();
        $premiseOneSentence = $this->novel->premise_one_sentence;
        static::assertNotNull($premiseOneSentence);
        static::assertStringContainsString('apprentice cartographer', $premiseOneSentence);
    }

    public function test_workspace_livewire_auto_saves_premise_on_stage_switching(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('setTab', 'premise')
            ->assertSet('activeTab', 'premise')
            ->set('premiseOneSentence', 'Original logline before switching')
            ->call('setPremiseStage', '2')
            ->assertSet('premiseStage', '2')
            ->assertSee('Stage 2: One-Paragraph Story Summary')
            ->assertHasNoErrors();

        $this->novel->refresh();
        static::assertSame('Original logline before switching', $this->novel->premise_one_sentence);
    }

    public function test_editing_earlier_premise_stage_does_not_overwrite_downstream_stages(): void
    {
        $this->novel->update([
            'premise_one_sentence' => 'Initial sentence',
            'premise_one_paragraph' => 'Initial paragraph',
            'premise_one_page' => 'Initial one-page synopsis',
            'full_synopsis' => 'Initial full breakdown',
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('premiseOneSentence', 'Updated only the sentence hook')
            ->call('autoSavePremise')
            ->assertHasNoErrors();

        $this->novel->refresh();
        static::assertSame('Updated only the sentence hook', $this->novel->premise_one_sentence);
        static::assertSame('Initial paragraph', $this->novel->premise_one_paragraph);
        static::assertSame('Initial one-page synopsis', $this->novel->premise_one_page);
        static::assertSame('Initial full breakdown', $this->novel->full_synopsis);
    }

    public function test_premise_updates_do_not_modify_existing_chapters_or_scenes(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Prologue',
            'slug' => 'prologue',
            'sort_order' => 1,
        ]);

        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Opening Scene',
            'content' => 'Untouched scene manuscript text.',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('premiseOneSentence', 'A brand new premise')
            ->call('savePremise');

        $scene->refresh();
        $chapter->refresh();

        static::assertSame('Untouched scene manuscript text.', $scene->content);
        static::assertSame('Prologue', $chapter->title);
    }

    public function test_unauthorized_user_cannot_access_or_update_novel_premise(): void
    {
        $this
            ->actingAs($this->otherUser)
            ->get(route('novels.write', $this->novel))
            ->assertForbidden();
    }

    public function test_workspace_livewire_can_create_and_select_character(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('newCharacterName', 'Kaelen Drake')
            ->set('newCharacterRole', 'Rogue Navigator')
            ->set('newCharacterSignificance', 'Main')
            ->set('newCharacterSummary', 'A skilled navigator who knows forbidden channels.')
            ->call('createCharacter')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('characters', [
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Kaelen Drake',
        ]);

        $character = Character::query()->where('name', 'Kaelen Drake')->first();
        static::assertNotNull($character);

        $this->assertDatabaseHas('novel_characters', [
            'novel_id' => $this->novel->id,
            'character_id' => $character->id,
            'role' => 'Rogue Navigator',
        ]);
    }

    public function test_character_tab_lists_pov_and_non_pov_appearances_without_lazy_loading(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'POV Chapter',
            'slug' => 'pov-chapter',
            'sort_order' => 1,
        ]);
        $character = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'POV Character',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($character->id, [
            'role' => 'Lead',
            'significance' => 'Main',
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'POV Scene',
            'pov_character_id' => $character->id,
            'sort_order' => 1,
        ]);
        $scene->characters()->attach($character->id);
        $nonPovScene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Ensemble Scene',
            'sort_order' => 2,
        ]);
        $nonPovScene->characters()->attach($character->id);

        $inactiveData = app(CharacterWorkspaceQuery::class)->forWorkspace(
            $this->novel,
            'premise',
            'all',
            '',
            null,
            false,
        );
        static::assertCount(0, $inactiveData['characters']);
        static::assertCount(0, $inactiveData['characterAppearanceScenes']);
        static::assertCount(0, $inactiveData['franchiseCharacters']);

        $characterData = app(CharacterWorkspaceQuery::class)->forWorkspace(
            $this->novel,
            'characters',
            'all',
            'POV',
            $character->id,
            false,
        );
        static::assertCount(1, $characterData['characters']);
        static::assertSame($character->id, $characterData['selectedCharacter']?->id);
        static::assertSame(2, (int) $characterData['characterAppearanceCounts']->get($character->id));
        static::assertSame(
            [$scene->id, $nonPovScene->id],
            $characterData['characterAppearanceScenes']->pluck('id')->all(),
        );

        $fallbackData = app(CharacterWorkspaceQuery::class)->forWorkspace(
            $this->novel,
            'characters',
            'all',
            'No matching cast member',
            $character->id,
            false,
        );
        static::assertCount(0, $fallbackData['characters']);
        static::assertSame($character->id, $fallbackData['selectedCharacter']?->id);
        static::assertSame(
            [$scene->id, $nonPovScene->id],
            $fallbackData['characterAppearanceScenes']->pluck('id')->all(),
        );

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $character->id)
            ->call('setCharacterSubTab', 'appearances')
            ->assertSee('2 scene appearances')
            ->assertSee('POV Chapter')
            ->assertSee('POV Scene')
            ->assertSee('Scenes where POV Character appears')
            ->assertSee('Ensemble Scene')
            ->assertSee('Appears')
            ->assertSee('Status:')
            ->assertSee('Open in Editor')
            ->assertSee('wire:click="selectScene(' . $scene->id . ', ', false)
            ->assertDontSee('No scene appearances recorded');

        $component
            ->call('selectScene', $scene->id)
            ->assertSet('selectedSceneId', $scene->id)
            ->assertSet('selectedChapterId', $chapter->id);

        $emptyCharacter = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'No POV Character',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($emptyCharacter->id, [
            'role' => 'Supporting',
            'significance' => 'Supporting',
        ]);

        $component
            ->call('selectCharacter', $emptyCharacter->id)
            ->call('setCharacterSubTab', 'appearances')
            ->assertSee('No scene appearances recorded for No POV Character yet.')
            ->assertSee('Add character appearances from the Manuscript Editor scene inspector.');
    }

    public function test_workspace_livewire_can_save_character_identity_and_profile(): void
    {
        $character = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Vesper Quinn',
            'status' => 'active',
        ]);

        $this->novel->characters()->attach($character->id, [
            'role' => 'Protagonist',
            'significance' => 'Main',
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $character->id)
            ->call('setCharacterSubTab', 'identity')
            ->assertSee('Display Name')
            ->assertSee('Full Legal / Canon Name')
            ->assertSee('Alias / Moniker')
            ->assertSee('Role in this Novel')
            ->assertSee('Save Identity')
            ->assertSee('Bio')
            ->assertSee('wire:model.defer="charEditName"', false)
            ->assertSee('wire:model.defer="charEditFullName"', false)
            ->assertSee('wire:model.defer="charEditRole"', false)
            ->assertSee('wire:click="saveCharacterIdentity"', false)
            ->set('charEditName', '')
            ->set('charEditRole', '')
            ->call('saveCharacterIdentity')
            ->assertHasErrors(['charEditName', 'charEditRole'])
            ->set('charEditName', 'Vesper Quinn')
            ->set('charEditFullName', 'Vespera Cordelia Quinn')
            ->set('charEditAlias', 'The Ash Star')
            ->set('charEditRole', 'Chief Astrologer')
            ->set('charEditSignificance', 'Main')
            ->set('charEditAge', '31')
            ->set('charEditGender', 'Female')
            ->set('charEditBio', 'Born during the Great Alignment.')
            ->call('saveCharacterIdentity')
            ->assertHasNoErrors();

        $character->refresh();
        static::assertSame('Vespera Cordelia Quinn', $character->full_name);
        static::assertSame('The Ash Star', $character->alias);
        static::assertSame('Born during the Great Alignment.', $character->profile->bio);
        static::assertSame('31', $character->profile->age);

        $pivot = $this->novel->characters()->where('characters.id', $character->id)->first()?->pivot;
        static::assertSame('Chief Astrologer', $pivot?->role);
    }

    public function test_workspace_livewire_can_save_character_personality(): void
    {
        $character = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Thorne',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($character->id, ['role' => 'Antagonist']);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $character->id)
            ->call('setCharacterSubTab', 'personality')
            ->assertSee('Capture how Thorne thinks')
            ->assertSee('Personality Overview')
            ->assertSee('Temperament')
            ->assertSee('Emotional Patterns')
            ->assertSee('Mannerisms')
            ->assertSee('Speech Habits')
            ->assertSee('wire:model.defer="charPersonalityOverview"', false)
            ->assertSee('wire:model.defer="charPersonalityTemperament"', false)
            ->assertSee('wire:model.defer="charPersonalityMannerisms"', false)
            ->assertSee('wire:click="saveCharacterPersonality"', false)
            ->set('charPersonalityOverview', 'Calculating, quiet, observant.')
            ->set('charPersonalityTemperament', 'Rarely raises voice; lashes out via proxies.')
            ->set('charPersonalityMannerisms', 'Taps brass coin against knuckles when impatient.')
            ->call('saveCharacterPersonality')
            ->assertHasNoErrors();

        $character->refresh();
        static::assertNotNull($character->personality);
        static::assertSame('Calculating, quiet, observant.', $character->personality->overview);
        static::assertSame('Taps brass coin against knuckles when impatient.', $character->personality->mannerisms);
    }

    public function test_workspace_livewire_can_manage_character_motivations(): void
    {
        $character = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Lyra',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($character->id, ['role' => 'Protagonist']);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $character->id)
            ->call('setCharacterSubTab', 'motivations')
            ->assertSee('Add Motivational')
            ->assertSee('No concrete goals recorded.')
            ->assertSee('No desires recorded.')
            ->assertSee('No fears recorded.')
            ->assertSee('No strengths or flaws recorded.')
            ->assertSee('wire:model="newMotivationType"', false)
            ->assertSee('wire:model.defer="newMotivationTitle"', false)
            ->assertSee('wire:model.defer="newMotivationDescription"', false)
            ->assertSee('wire:click="addCharacterMotivation"', false)
            ->set('newMotivationTitle', '')
            ->call('addCharacterMotivation')
            ->assertHasErrors(['newMotivationTitle'])
            ->set('newMotivationType', 'goal')
            ->set('newMotivationTitle', 'Reach the Sunken Citadel')
            ->set('newMotivationDescription', 'Before the solstice eclipse.')
            ->call('addCharacterMotivation')
            ->set('newMotivationType', 'fear')
            ->set('newMotivationTitle', 'Drowning in enclosed waters')
            ->call('addCharacterMotivation')
            ->assertHasNoErrors()
            ->assertSee('Reach the Sunken Citadel')
            ->assertSee('Before the solstice eclipse.')
            ->assertSee('Drowning in enclosed waters');

        $this->assertDatabaseHas('character_goals', [
            'character_id' => $character->id,
            'title' => 'Reach the Sunken Citadel',
        ]);

        $this->assertDatabaseHas('character_fears', [
            'character_id' => $character->id,
            'title' => 'Drowning in enclosed waters',
        ]);

        $goal = $character->goals()->first();

        // Test deletion of motivation factor
        $component->call('deleteCharacterMotivation', 'goal', $goal->id)->assertDontSee('Reach the Sunken Citadel');

        $this->assertDatabaseMissing('character_goals', ['id' => $goal->id]);
    }

    public function test_workspace_livewire_can_manage_character_arcs(): void
    {
        $character = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Garrick',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($character->id, ['role' => 'Knight']);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $character->id)
            ->call('setCharacterSubTab', 'arcs')
            ->assertSet('characterSubTab', 'arcs')
            ->assertSet('newArcStage', 'Introduction')
            ->assertSee('Add Character Arc')
            ->assertSee('Milestone Title')
            ->assertSee('Narrative Description')
            ->assertSee('Character Arc Timeline')
            ->assertSee('No character arc stages planned yet.')
            ->assertSee('wire:model="newArcStage"', false)
            ->assertSee('wire:model.defer="newArcTitle"', false)
            ->assertSee('wire:model.defer="newArcDescription"', false)
            ->assertSee('wire:click="addCharacterArc"', false)
            ->set('newArcTitle', '')
            ->call('addCharacterArc')
            ->assertHasErrors(['newArcTitle'])
            ->assertSee('text-rose-500', false)
            ->set('newArcStage', 'Introduction')
            ->set('newArcTitle', 'Blind Loyalty to the High Council')
            ->set('newArcDescription', 'Accepts orders without moral interrogation.')
            ->call('addCharacterArc')
            ->assertSee('Blind Loyalty to the High Council')
            ->assertSee('Accepts orders without moral interrogation.')
            ->set('newArcStage', 'Crisis')
            ->set('newArcTitle', 'Discovery of Council Treason')
            ->set('newArcDescription', 'Forced to choose between oath and innocent lives.')
            ->call('addCharacterArc')
            ->assertHasNoErrors()
            ->assertSee('Discovery of Council Treason')
            ->assertSee('wire:confirm="Delete this arc milestone?"', false);

        $this->assertDatabaseHas('character_arcs', [
            'character_id' => $character->id,
            'stage' => 'Introduction',
            'title' => 'Blind Loyalty to the High Council',
        ]);

        $this->assertDatabaseHas('character_arcs', [
            'character_id' => $character->id,
            'stage' => 'Crisis',
            'title' => 'Discovery of Council Treason',
        ]);

        $introductionArc = $character
            ->arcs()
            ->where('title', 'Blind Loyalty to the High Council')
            ->firstOrFail();
        $crisisArc = $character
            ->arcs()
            ->where('title', 'Discovery of Council Treason')
            ->firstOrFail();

        $component
            ->call('deleteCharacterArc', $introductionArc->id)
            ->assertDontSee('Blind Loyalty to the High Council')
            ->assertSee('Discovery of Council Treason');

        $component->call('deleteCharacterArc', $crisisArc->id)->assertSee('No character arc stages planned yet.');

        $this->assertDatabaseMissing('character_arcs', ['id' => $introductionArc->id]);
        $this->assertDatabaseMissing('character_arcs', ['id' => $crisisArc->id]);

        $unrelatedCharacter = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Unrelated Character',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($unrelatedCharacter->id, ['role' => 'Supporting']);
        $unrelatedArc = $unrelatedCharacter
            ->arcs()
            ->create([
                'title' => 'Unrelated arc',
                'stage' => 'Introduction',
            ]);

        $component->call('deleteCharacterArc', $unrelatedArc->id)->assertHasNoErrors();

        $this->assertDatabaseHas('character_arcs', ['id' => $unrelatedArc->id]);
    }

    public function test_workspace_links_existing_franchise_character_with_clear_feedback(): void
    {
        $character = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Basilio',
            'status' => 'active',
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->set('showAttachCharacterModal', true)
            ->assertSee('wire:loading.attr="disabled"', false)
            ->assertSee('wire:target="attachExistingCharacter"', false)
            ->assertSee('wire:loading.remove', false)
            ->assertSee('Linking character...', false)
            ->set('attachCharacterId', $character->id)
            ->call('attachExistingCharacter')
            ->assertHasNoErrors()
            ->assertSet('showAttachCharacterModal', false)
            ->assertSet('attachCharacterId', null)
            ->assertSet('selectedCharacterId', $character->id)
            ->assertSet('charEditName', 'Basilio')
            ->assertSet('saveNotification', "Character 'Basilio' linked to novel.")
            ->assertDispatched(
                'toast',
                message: "Character 'Basilio' linked to novel successfully.",
                type: 'success',
            )
            ->assertSee('Basilio');

        $this->assertDatabaseHas('novel_characters', [
            'novel_id' => $this->novel->id,
            'character_id' => $character->id,
            'role' => 'Supporting',
            'significance' => 'Supporting',
        ]);

        $component
            ->set('attachCharacterId', $character->id)
            ->call('attachExistingCharacter')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('novel_characters', 1);
    }

    public function test_workspace_livewire_can_link_character_relationships(): void
    {
        $char1 = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Rowan',
            'status' => 'active',
        ]);
        $char2 = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Silas',
            'status' => 'active',
        ]);

        $this->novel->characters()->attach([$char1->id, $char2->id]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $char1->id)
            ->call('setCharacterSubTab', 'relationships')
            ->assertSet('characterSubTab', 'relationships')
            ->assertSee('Link Cast')
            ->assertSee('Relationship')
            ->assertSee('No character-to-character relationships linked yet.')
            ->assertSee('wire:model="newRelRelatedCharacterId"', false)
            ->assertSee('wire:model.defer="newRelType"', false)
            ->assertSee('wire:model.defer="newRelDescription"', false)
            ->assertSee('wire:click="addCharacterRelationship"', false)
            ->assertSee('Silas')
            ->set('newRelRelatedCharacterId', $char2->id)
            ->set('newRelType', '')
            ->call('addCharacterRelationship')
            ->assertHasErrors(['newRelType'])
            ->assertSee('text-rose-500', false)
            ->set('newRelType', 'Estranged Mentor')
            ->set('newRelDescription', 'Parted ways during the Siege of Oakhaven.')
            ->call('addCharacterRelationship')
            ->assertHasNoErrors()
            ->assertSee('Estranged Mentor')
            ->assertSee('Parted ways during the Siege of Oakhaven.');

        $this->assertDatabaseHas('character_relationships', [
            'character_id' => $char1->id,
            'related_character_id' => $char2->id,
            'type' => 'Estranged Mentor',
        ]);

        $relationship = $char1
            ->relationships()
            ->where('related_character_id', $char2->id)
            ->firstOrFail();
        $component
            ->assertSee(
                'wire:click="deleteCharacterRelationship(' . $relationship->id . ')"',
                false,
            )
            ->call('deleteCharacterRelationship', $relationship->id)
            ->assertHasNoErrors()
            ->assertSee('No character-to-character relationships linked yet.');

        $this->assertDatabaseMissing('character_relationships', [
            'id' => $relationship->id,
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

    public function test_workspace_livewire_can_create_and_manage_settings(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('settingName', 'Solas Archipelago')
            ->set('settingType', 'Region')
            ->set('settingSummary', 'A chain of volcanic reef islands shrouded in sea fog.')
            ->set('settingDescription', 'Home to independent pirate conclaves and forgotten sunken shrines.')
            ->call('createSetting')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('settings', [
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Solas Archipelago',
            'setting_type' => 'Region',
        ]);

        $setting = Setting::query()->where('name', 'Solas Archipelago')->first();
        static::assertNotNull($setting);

        // Verify linked to novel
        $this->assertDatabaseHas('novel_settings', [
            'novel_id' => $this->novel->id,
            'setting_id' => $setting->id,
        ]);

        // Add setting attribute
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectSetting', $setting->id)
            ->set('activeTab', 'world')
            ->call('setWorldCategory', 'settings')
            ->assertSee('Location Attributes')
            ->assertSee('No custom attributes recorded for this location yet.')
            ->assertSee('wire:model.defer="newAttributeName"', false)
            ->assertSee('wire:model.defer="newAttributeValue"', false)
            ->assertSee('wire:click="addSettingAttribute"', false)
            ->set('newAttributeName', '')
            ->call('addSettingAttribute')
            ->assertHasErrors(['newAttributeName'])
            ->set('newAttributeName', 'Climate')
            ->set('newAttributeValue', 'Tropical Monsoon')
            ->call('addSettingAttribute')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('setting_attributes', [
            'setting_id' => $setting->id,
            'attribute_name' => 'Climate',
            'attribute_value' => 'Tropical Monsoon',
        ]);

        $attribute = $setting
            ->attributes()
            ->where('attribute_name', 'Climate')
            ->firstOrFail();

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'world')
            ->call('setWorldCategory', 'settings')
            ->call('selectSetting', $setting->id)
            ->assertSee('Climate')
            ->assertSee('Tropical Monsoon')
            ->assertSee('wire:click="deleteSettingAttribute(' . $attribute->id . ')"', false)
            ->call('deleteSettingAttribute', $attribute->id)
            ->assertDontSee('Tropical Monsoon');

        $this->assertDatabaseMissing('setting_attributes', ['id' => $attribute->id]);

        // Edit setting
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectSetting', $setting->id)
            ->set('settingName', 'The Solas Archipelago Realm')
            ->call('updateSetting')
            ->assertHasNoErrors();

        $setting->refresh();
        static::assertSame('The Solas Archipelago Realm', $setting->name);

        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Scene at Solas',
            'slug' => 'scene-at-solas',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Harbor at Dawn',
            'setting_id' => $setting->id,
            'status' => 'draft',
            'word_count' => 240,
            'sort_order' => 1,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'world')
            ->call('setWorldCategory', 'settings')
            ->call('selectSetting', $setting->id)
            ->assertSee('Manuscript Scenes Set')
            ->assertSee('Scene at Solas')
            ->assertSee('Harbor at Dawn')
            ->assertSee('Status: Draft')
            ->assertSee('240 words')
            ->assertSee('wire:click="selectScene(' . $scene->id . ', ', false)
            ->assertDontSee('No scenes currently set in');

        $component
            ->call('selectScene', $scene->id)
            ->assertSet('selectedSceneId', $scene->id)
            ->assertSet('selectedChapterId', $chapter->id);
    }

    public function test_workspace_livewire_can_link_and_unlink_franchise_settings(): void
    {
        $franchiseSetting = Setting::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Old Capital of Vael',
            'slug' => 'old-capital-of-vael',
            'setting_type' => 'City',
        ]);

        // Link existing
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('attachSettingId', $franchiseSetting->id)
            ->call('attachExistingSetting')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('novel_settings', [
            'novel_id' => $this->novel->id,
            'setting_id' => $franchiseSetting->id,
        ]);

        // Unlink setting from novel (does not delete canonical setting)
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('detachSetting', $franchiseSetting->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('novel_settings', [
            'novel_id' => $this->novel->id,
            'setting_id' => $franchiseSetting->id,
        ]);

        $this->assertDatabaseHas('settings', [
            'id' => $franchiseSetting->id,
            'name' => 'Old Capital of Vael',
        ]);
    }

    public function test_workspace_livewire_can_create_and_delete_worldbuilding_encyclopedia_entities(): void
    {
        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'world')
            ->call('setWorldCategory', 'magic_systems')
            ->assertSee('No records found')
            ->set('newWorldEntityType', 'magic_system')
            ->set('newWorldEntityName', 'Tide Weaving')
            ->set('newWorldEntityDescription', 'Manipulation of lunar currents and hydrokinetic resonance.')
            ->call('createWorldEntity')
            ->assertHasNoErrors()
            ->assertSee('Magic Systems & Powers')
            ->assertSee('Tide Weaving')
            ->assertSee('Manipulation of lunar currents')
            ->assertSee('wire:confirm="Delete Tide Weaving from franchise lore?"', false);

        $this->assertDatabaseHas('magic_systems', [
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Tide Weaving',
        ]);

        $magic = MagicSystem::query()->where('name', 'Tide Weaving')->first();

        // Create an Item
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('newWorldEntityType', 'item')
            ->set('newWorldEntityName', 'Astrolabe of the Sunken King')
            ->set('newWorldEntityDescription', 'Brass navigation artifact.')
            ->call('createWorldEntity')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('items', [
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Astrolabe of the Sunken King',
        ]);

        // Delete world entity
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('deleteWorldEntity', 'magic_system', $magic?->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('magic_systems', [
            'id' => $magic?->id,
        ]);
    }

    public function test_unauthorized_user_cannot_modify_worldbuilding(): void
    {
        $setting = Setting::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Forbidden Citadel',
            'slug' => 'forbidden-citadel',
            'setting_type' => 'Building',
        ]);

        $this
            ->actingAs($this->otherUser)
            ->get(route('novels.write', $this->novel))
            ->assertForbidden();
    }

    public function test_timeline_tab_renders_and_can_create_novel_and_franchise_timelines(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'chronology')
            ->assertSet('activeTab', 'chronology')
            ->assertSee('Chronology')
            ->assertSee('No Timeline Created Yet')
            ->assertSee('wire:model.live.debounce.300ms="timelineSearch"', false)
            ->assertSee('wire:model.live="timelineImportanceFilter"', false)
            ->assertSee('Novel Timelines')
            ->assertSee('Franchise Canon')
            ->assertSee('Toggle Chronological Direction', false)
            ->assertSee('Timelines')
            ->set('newTimelineName', 'Novel Main Plot Chronology')
            ->set('newTimelineDescription', 'Chronology of key events in Book 1')
            ->set('newTimelineScope', 'novel')
            ->call('createTimeline')
            ->assertHasNoErrors()
            ->assertSee('Novel Main Plot Chronology')
            ->assertSee('No Events in this Timeline')
            ->assertSee('Add Event');

        $this->assertDatabaseHas('timelines', [
            'franchise_id' => $this->novel->franchise_id,
            'novel_id' => $this->novel->id,
            'name' => 'Novel Main Plot Chronology',
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('newTimelineName', 'Ancient Franchise History')
            ->set('newTimelineDescription', 'Era of the First Kings')
            ->set('newTimelineScope', 'franchise')
            ->call('createTimeline')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('timelines', [
            'franchise_id' => $this->novel->franchise_id,
            'novel_id' => null,
            'name' => 'Ancient Franchise History',
        ]);
    }

    public function test_timeline_query_returns_no_data_outside_timeline_tab(): void
    {
        Timeline::create([
            'franchise_id' => $this->novel->franchise_id,
            'novel_id' => $this->novel->id,
            'name' => 'Main Chronology',
        ]);

        $data = app(TimelineQuery::class)->forWorkspace(
            $this->novel,
            'premise',
            null,
            'novel',
            'all',
            '',
            'asc',
        );

        static::assertCount(0, $data['timelines']);
        static::assertNull($data['selectedTimeline']);
        static::assertCount(0, $data['timelineEvents']);
        static::assertCount(0, $data['franchiseEvents']);
        static::assertNull($data['selectedTimelineId']);
    }

    public function test_timeline_query_preserves_scope_search_and_sort_behavior(): void
    {
        $novelTimeline = Timeline::create([
            'franchise_id' => $this->novel->franchise_id,
            'novel_id' => $this->novel->id,
            'scope' => 'novel',
            'name' => 'Novel Chronology',
        ]);
        $franchiseTimeline = Timeline::create([
            'franchise_id' => $this->novel->franchise_id,
            'novel_id' => null,
            'scope' => 'franchise',
            'name' => 'Franchise Chronology',
        ]);

        $matchingEvent = Event::create([
            'franchise_id' => $this->novel->franchise_id,
            'title' => 'The Relic Unearthed',
            'description' => 'A hidden archive opens.',
        ]);
        $matchingTimelineEvent = TimelineEvent::create([
            'timeline_id' => $novelTimeline->id,
            'event_id' => $matchingEvent->id,
            'date_label' => 'Year 10',
            'importance' => 'major',
            'sort_order' => 2,
        ]);
        $normalEvent = Event::create([
            'franchise_id' => $this->novel->franchise_id,
            'title' => 'The Relic Is Mapped',
            'description' => 'A map reveals the relic route.',
        ]);
        $normalTimelineEvent = TimelineEvent::create([
            'timeline_id' => $novelTimeline->id,
            'event_id' => $normalEvent->id,
            'date_label' => 'Year 9',
            'importance' => 'normal',
            'sort_order' => 1,
        ]);
        $minorEvent = Event::create([
            'franchise_id' => $this->novel->franchise_id,
            'title' => 'The Relic Leaves a Mark',
            'description' => 'A faint symbol appears.',
        ]);
        $minorTimelineEvent = TimelineEvent::create([
            'timeline_id' => $novelTimeline->id,
            'event_id' => $minorEvent->id,
            'date_label' => 'Year 11',
            'importance' => 'minor',
            'sort_order' => 3,
        ]);

        $novelData = app(TimelineQuery::class)->forWorkspace(
            $this->novel,
            'chronology',
            null,
            'novel',
            'major',
            'Relic',
            'desc',
        );

        static::assertCount(1, $novelData['timelines']);
        static::assertSame($novelTimeline->id, $novelData['selectedTimelineId']);
        static::assertSame($novelTimeline->id, $novelData['selectedTimeline']?->id);
        static::assertCount(1, $novelData['timelineEvents']);
        static::assertCount(3, $novelData['franchiseEvents']);
        static::assertTrue($novelData['franchiseEvents']->contains('id', $matchingEvent->id));
        static::assertSame($matchingTimelineEvent->id, $novelData['timelineEvents']->first()?->id);

        $ascendingData = app(TimelineQuery::class)->forWorkspace(
            $this->novel,
            'chronology',
            $novelTimeline->id,
            'novel',
            'all',
            'Relic',
            'asc',
        );
        $descendingData = app(TimelineQuery::class)->forWorkspace(
            $this->novel,
            'chronology',
            $novelTimeline->id,
            'novel',
            'all',
            'Relic',
            'desc',
        );

        static::assertSame(
            [$normalTimelineEvent->id, $matchingTimelineEvent->id, $minorTimelineEvent->id],
            $ascendingData['timelineEvents']->pluck('id')->all(),
        );
        static::assertSame(
            [$minorTimelineEvent->id, $matchingTimelineEvent->id, $normalTimelineEvent->id],
            $descendingData['timelineEvents']->pluck('id')->all(),
        );

        foreach ([
            'major' => $matchingTimelineEvent->id,
            'normal' => $normalTimelineEvent->id,
            'minor' => $minorTimelineEvent->id,
        ] as $importance => $timelineEventId) {
            $filteredData = app(TimelineQuery::class)->forWorkspace(
                $this->novel,
                'chronology',
                $novelTimeline->id,
                'novel',
                $importance,
                'Relic',
                'asc',
            );

            static::assertSame([$timelineEventId], $filteredData['timelineEvents']->pluck('id')->all());
        }

        $franchiseEvent = Event::create([
            'franchise_id' => $this->novel->franchise_id,
            'title' => 'The Crown Is Claimed',
            'description' => 'The old crown passes to a new ruler.',
        ]);
        $franchiseTimelineEvent = TimelineEvent::create([
            'timeline_id' => $franchiseTimeline->id,
            'event_id' => $franchiseEvent->id,
            'date_label' => 'Era of Crowns',
            'importance' => 'normal',
            'sort_order' => 1,
        ]);

        $franchiseData = app(TimelineQuery::class)->forWorkspace(
            $this->novel,
            'chronology',
            $novelTimeline->id,
            'franchise',
            'normal',
            'Crown',
            'asc',
        );

        static::assertCount(1, $franchiseData['timelines']);
        static::assertSame($franchiseTimeline->id, $franchiseData['selectedTimelineId']);
        static::assertSame($franchiseTimeline->id, $franchiseData['selectedTimeline']?->id);
        static::assertSame($franchiseTimelineEvent->id, $franchiseData['timelineEvents']->first()?->id);
    }

    public function test_timeline_event_creation_and_scene_linking(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);

        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Discovery of the Relic',
            'sort_order' => 1,
        ]);

        $timeline = Timeline::create([
            'franchise_id' => $this->novel->franchise_id,
            'novel_id' => $this->novel->id,
            'name' => 'Main Chronology',
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'timeline')
            ->call('selectTimeline', $timeline->id)
            ->set('newEventTitle', 'The Relic Unearthed')
            ->set('newEventDescription', 'Miners uncover ancient stone.')
            ->set('newEventDateLabel', 'Day 12 of Harvest')
            ->set('newEventImportance', 'major')
            ->set('newEventSceneId', $scene->id)
            ->call('createTimelineEvent')
            ->assertHasNoErrors()
            ->assertSee('Day 12 of Harvest')
            ->assertSee('The Relic Unearthed')
            ->assertSee('major')
            ->assertSee('Miners uncover ancient stone.')
            ->assertSee('Chapter One: Discovery of the Relic')
            ->assertSee('Move Earlier')
            ->assertSee('Remove from Timeline')
            ->assertSee('wire:click="moveTimelineEvent(', false)
            ->assertSee('wire:click="deleteTimelineEvent(', false)
            ->assertSee('wire:click="selectScene(' . $scene->id . ', ', false);

        $component
            ->set('timelineSearch', 'unmatched chronology entry')
            ->assertSee('No Events Match Filter')
            ->assertDontSee('Day 12 of Harvest')
            ->set('timelineSearch', 'Relic')
            ->assertSee('Day 12 of Harvest')
            ->set('timelineImportanceFilter', 'minor')
            ->assertSee('No Events Match Filter')
            ->assertDontSee('Day 12 of Harvest')
            ->set('timelineImportanceFilter', 'all')
            ->assertSee('Day 12 of Harvest');

        $this->assertDatabaseHas('events', [
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'The Relic Unearthed',
        ]);

        $event = Event::where('name', 'The Relic Unearthed')->first();

        $this->assertDatabaseHas('timeline_events', [
            'timeline_id' => $timeline->id,
            'event_id' => $event->id,
            'scene_id' => $scene->id,
            'date_label' => 'Day 12 of Harvest',
            'importance' => 'major',
            'sort_order' => 1,
        ]);

        $scene->refresh();
        static::assertEquals($event->id, $scene->event_id);
    }

    public function test_timeline_event_scene_options_are_loaded_when_modal_opens(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Timeline Chapter',
            'slug' => 'timeline-chapter',
            'sort_order' => 1,
        ]);
        Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Timeline Scene Option',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'timeline')
            ->set('showNewEventModal', true)
            ->assertSee('Associated Scene (Optional)')
            ->assertSee('Timeline Chapter')
            ->assertSee('Timeline Scene Option');
    }

    public function test_timeline_event_reordering_preserves_non_linear_manuscript_order(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One: Flashback',
            'slug' => 'chapter-one-flashback',
            'sort_order' => 1,
        ]);

        $scene1 = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene 1: Present Day Investigation',
            'sort_order' => 1,
        ]);

        $scene2 = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene 2: Ten Years Earlier',
            'sort_order' => 2,
        ]);

        $timeline = Timeline::create([
            'franchise_id' => $this->novel->franchise_id,
            'novel_id' => $this->novel->id,
            'name' => 'Chronology',
        ]);

        $eventA = Event::create([
            'franchise_id' => $this->novel->franchise_id,
            'title' => 'Event A: Present Day Discovery',
        ]);

        $eventB = Event::create([
            'franchise_id' => $this->novel->franchise_id,
            'title' => 'Event B: The Past Incident',
        ]);

        $te1 = TimelineEvent::create([
            'timeline_id' => $timeline->id,
            'event_id' => $eventA->id,
            'scene_id' => $scene1->id,
            'date_label' => 'Year 10',
            'sort_order' => 1,
        ]);

        $te2 = TimelineEvent::create([
            'timeline_id' => $timeline->id,
            'event_id' => $eventB->id,
            'scene_id' => $scene2->id,
            'date_label' => 'Year 0',
            'sort_order' => 2,
        ]);

        // Move Event B (te2) up to sort_order 1 because Year 0 is chronologically earlier
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectTimeline', $timeline->id)
            ->call('moveTimelineEvent', $te2->id, 'up')
            ->assertHasNoErrors();

        $te2->refresh();
        $te1->refresh();

        static::assertSame(1, $te2->sort_order);
        static::assertSame(2, $te1->sort_order);

        // Verify that scene reading order in the chapter was completely untouched
        $scene1->refresh();
        $scene2->refresh();
        static::assertSame(1, $scene1->sort_order);
        static::assertSame(2, $scene2->sort_order);
    }

    public function test_editor_can_link_and_persist_historical_event_to_scene(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);

        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Opening Scene',
            'sort_order' => 1,
            'content' => 'Sample scene content',
        ]);

        $event = Event::create([
            'franchise_id' => $this->novel->franchise_id,
            'title' => 'The Great Siege',
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $scene->id)
            ->set('editorEventId', $event->id)
            ->call('saveEditor')
            ->assertHasNoErrors();

        $scene->refresh();
        static::assertEquals($event->id, $scene->event_id);
    }

    public function test_unauthorized_user_cannot_modify_or_delete_another_users_timeline(): void
    {
        $timeline = Timeline::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Secret Chronology',
        ]);

        $otherFranchise = Franchise::create([
            'user_id' => $this->otherUser->getKey(),
            'name' => 'Other Universe',
            'slug' => 'other-universe',
        ]);

        $otherNovel = Novel::create([
            'franchise_id' => $otherFranchise->id,
            'title' => 'Other Book',
            'slug' => 'other-book',
            'author_name' => 'Jane Doe',
        ]);

        Livewire::actingAs($this->otherUser)
            ->test(Workspace::class, ['novel' => $otherNovel])
            ->call('deleteTimeline', $timeline->id)
            ->assertNotFound();

        $this->assertDatabaseHas('timelines', [
            'id' => $timeline->id,
        ]);
    }

    public function test_workspace_corkboard_and_outline_filter_state_management(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Filtered Chapter',
            'slug' => 'filtered-chapter',
            'sort_order' => 1,
        ]);

        $storyline = Storyline::create([
            'novel_id' => $this->novel->id,
            'title' => 'Main Arc',
            'color' => '#0d9488',
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('filterChapterId', $chapter->id)
            ->set('filterStatus', 'draft')
            ->set('filterStorylineId', $storyline->id)
            ->set('outlineSearch', 'mysterious clue')
            ->assertSet('filterChapterId', $chapter->id)
            ->assertSet('filterStatus', 'draft')
            ->assertSet('filterStorylineId', $storyline->id)
            ->assertSet('outlineSearch', 'mysterious clue')
            ->call('resetOutlineSearch')
            ->assertSet('outlineSearch', '')
            ->assertSet('filterChapterId', $chapter->id)
            ->call('resetCorkboardFilters')
            ->assertSet('filterChapterId', null)
            ->assertSet('filterStatus', 'all')
            ->assertSet('filterStorylineId', null)
            ->assertSet('outlineSearch', '');
    }

    public function test_deleting_filtered_chapter_clears_filter_chapter_id(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter To Delete',
            'slug' => 'chapter-to-delete',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('filterChapterId', $chapter->id)
            ->call('deleteSelectedChapter', $chapter->id)
            ->assertSet('filterChapterId', null);

        $this->assertSoftDeleted('chapters', ['id' => $chapter->id]);
    }

    public function test_deleting_filtered_storyline_clears_filter_storyline_id(): void
    {
        $storyline = Storyline::create([
            'novel_id' => $this->novel->id,
            'title' => 'Storyline To Delete',
            'color' => '#e11d48',
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('filterStorylineId', $storyline->id)
            ->call('deleteStoryline', $storyline->id)
            ->assertSet('filterStorylineId', null);

        $this->assertDatabaseMissing('storylines', ['id' => $storyline->id]);
    }

    public function test_workspace_character_and_timeline_filter_state_management(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->set('characterSignificanceFilter', 'Main')
            ->set('characterSearch', 'Elena')
            ->assertSet('characterSignificanceFilter', 'Main')
            ->assertSet('characterSearch', 'Elena')
            ->assertSee('wire:click="resetCharacterFilters"', false)
            ->call('resetCharacterFilters')
            ->assertSet('characterSignificanceFilter', 'all')
            ->assertSet('characterSearch', '')
            ->assertDontSee('wire:click="resetCharacterFilters"', false)
            ->set('activeTab', 'timeline')
            ->set('timelineScope', 'franchise')
            ->set('timelineImportanceFilter', 'major')
            ->set('timelineSearch', 'Coronation')
            ->assertSet('timelineScope', 'franchise')
            ->assertSet('timelineImportanceFilter', 'major')
            ->assertSet('timelineSearch', 'Coronation')
            ->assertSee('wire:click="resetTimelineFilters"', false)
            ->call('resetTimelineFilters')
            ->assertSet('timelineScope', 'novel')
            ->assertSet('timelineImportanceFilter', 'all')
            ->assertSet('timelineSearch', '')
            ->assertDontSee('wire:click="resetTimelineFilters"', false);
    }

    public function test_character_and_timeline_filter_resets_are_isolated(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('characterSignificanceFilter', 'Supporting')
            ->set('characterSearch', 'Marcus')
            ->set('timelineScope', 'franchise')
            ->set('timelineImportanceFilter', 'minor')
            ->set('timelineSearch', 'Siege')
            ->call('resetCharacterFilters')
            ->assertSet('characterSignificanceFilter', 'all')
            ->assertSet('characterSearch', '')
            ->assertSet('timelineScope', 'franchise')
            ->assertSet('timelineImportanceFilter', 'minor')
            ->assertSet('timelineSearch', 'Siege')
            ->set('characterSignificanceFilter', 'Supporting')
            ->set('characterSearch', 'Marcus')
            ->call('resetTimelineFilters')
            ->assertSet('characterSignificanceFilter', 'Supporting')
            ->assertSet('characterSearch', 'Marcus')
            ->assertSet('timelineScope', 'novel')
            ->assertSet('timelineImportanceFilter', 'all')
            ->assertSet('timelineSearch', '');
    }

    public function test_workspace_worldbuilding_search_and_clear(): void
    {
        $settingA = Setting::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Emerald Citadel',
            'setting_type' => 'City',
        ]);
        $this->novel->settings()->attach($settingA->id);

        $settingB = Setting::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Whispering Catacombs',
            'setting_type' => 'Historical Location',
        ]);
        $this->novel->settings()->attach($settingB->id);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'world')
            ->call('setWorldCategory', 'settings')
            ->assertSet('worldCategory', 'settings')
            ->assertSet('worldSearch', '')
            ->assertDontSee('wire:click="resetWorldSearch"', false)
            ->assertSee('Emerald Citadel')
            ->assertSee('Whispering Catacombs')
            ->set('worldSearch', 'Emerald')
            ->assertSet('worldSearch', 'Emerald')
            ->assertSee('wire:click="resetWorldSearch"', false)
            ->assertSee('Emerald Citadel')
            ->assertDontSee('Whispering Catacombs')
            ->call('resetWorldSearch')
            ->assertSet('worldSearch', '')
            ->assertSet('worldCategory', 'settings')
            ->assertDontSee('wire:click="resetWorldSearch"', false)
            ->assertSee('Emerald Citadel')
            ->assertSee('Whispering Catacombs');
    }

    public function test_worldbuilding_search_reset_is_isolated(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('worldSearch', 'Arcane')
            ->call('setWorldCategory', 'cultures')
            ->set('characterSearch', 'Elena')
            ->set('timelineSearch', 'Coronation')
            ->set('outlineSearch', 'Mystery')
            ->call('resetWorldSearch')
            ->assertSet('worldSearch', '')
            ->assertSet('worldCategory', 'cultures')
            ->assertSet('characterSearch', 'Elena')
            ->assertSet('timelineSearch', 'Coronation')
            ->assertSet('outlineSearch', 'Mystery');
    }

    public function test_character_roster_empty_state_distinguishes_filtered_vs_empty_collection(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->assertSee('No characters created yet.')
            ->assertSee('Create first character')
            ->assertDontSee('No characters match your current filter.')
            ->assertDontSee('Reset character filters');

        $character = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Garrick Vance',
        ]);
        $this->novel->characters()->attach($character->id, [
            'role' => 'Protagonist',
            'significance' => 'Main',
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->assertSee('Garrick Vance')
            ->assertDontSee('No characters created yet.')
            ->set('characterSearch', 'Nonexistent')
            ->assertSee('No characters match your current filter.')
            ->assertSee('Reset character filters')
            ->assertDontSee('No characters created yet.');
    }

    public function test_timeline_chronology_empty_state_distinguishes_filtered_vs_empty_collection(): void
    {
        $timeline = Timeline::create([
            'franchise_id' => $this->novel->franchise_id,
            'novel_id' => $this->novel->id,
            'name' => 'Main Story Arc',
            'scope' => 'novel',
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'timeline')
            ->set('selectedTimelineId', $timeline->id)
            ->assertSee('No Events in this Timeline')
            ->assertSee('Add First Event')
            ->assertDontSee('No Events Match Filter');

        $event = Event::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'The Grand Eclipse',
        ]);

        TimelineEvent::create([
            'timeline_id' => $timeline->id,
            'event_id' => $event->id,
            'importance' => 'major',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'timeline')
            ->set('selectedTimelineId', $timeline->id)
            ->assertSee('The Grand Eclipse')
            ->assertDontSee('No Events in this Timeline')
            ->set('timelineImportanceFilter', 'minor')
            ->assertSee('No Events Match Filter')
            ->assertSee('Reset Filters')
            ->assertDontSee('No Events in this Timeline');
    }

    public function test_worldbuilding_settings_empty_state_distinguishes_filtered_vs_empty_collection(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'world')
            ->call('setWorldCategory', 'settings')
            ->assertSee('No settings recorded yet.')
            ->assertSee('Create first setting')
            ->assertDontSee('No settings match your search.');

        $setting = Setting::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Sunken Observatory',
            'setting_type' => 'Historical Location',
        ]);
        $this->novel->settings()->attach($setting->id);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'world')
            ->call('setWorldCategory', 'settings')
            ->assertSee('Sunken Observatory')
            ->assertDontSee('No settings recorded yet.')
            ->set('worldSearch', 'Skyhold')
            ->assertSee('No settings match your search.')
            ->assertSee('Clear search')
            ->assertDontSee('No settings recorded yet.');
    }

    public function test_outline_empty_state_distinguishes_filtered_vs_empty_collection(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'outline')
            ->assertSee('No outline records found.')
            ->assertSee('Create first chapter');

        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Prologue Awakening',
            'slug' => 'prologue-awakening',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'outline')
            ->assertSee('Prologue Awakening')
            ->assertSee('No scenes in this chapter yet.')
            ->set('outlineSearch', 'Nonexistent')
            ->assertSee('No outline records match your search filter.')
            ->assertDontSee('Prologue Awakening')
            ->assertDontSee('No scenes in this chapter yet.');
    }

    public function test_delete_chapter_and_storyline_and_timeline_dispatch_toasts(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Temporary Chapter',
            'slug' => 'temporary-chapter',
            'sort_order' => 99,
        ]);

        $storyline = Storyline::create([
            'novel_id' => $this->novel->id,
            'title' => 'Secondary Romance Arc',
            'color' => '#f43f5e',
        ]);

        $timeline = Timeline::create([
            'franchise_id' => $this->novel->franchise_id,
            'novel_id' => $this->novel->id,
            'name' => 'Temporary Timeline',
            'scope' => 'novel',
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('deleteSelectedChapter', $chapter->id)
            ->assertDispatched('toast', message: 'Chapter deleted successfully.', type: 'success')
            ->assertSet('saveNotification', 'Chapter deleted.')
            ->call('deleteStoryline', $storyline->id)
            ->assertDispatched('toast', message: 'Storyline deleted successfully.', type: 'success')
            ->assertSet('saveNotification', 'Storyline deleted.')
            ->call('deleteTimeline', $timeline->id)
            ->assertDispatched('toast', message: 'Timeline deleted successfully.', type: 'success')
            ->assertSet('saveNotification', 'Timeline deleted.');
    }

    public function test_world_encyclopedia_grid_empty_state_distinguishes_search_from_empty_collection(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'world')
            ->call('setWorldCategory', 'cultures')
            ->assertSee('No records found')
            ->assertSee('Add First Record')
            ->assertDontSee('match your search')
            ->set('worldSearch', 'Nomadic')
            ->assertSee('match your search')
            ->assertSee('Clear search')
            ->assertDontSee('Add First Record');
    }

    public function test_storyline_create_and_update_dispatch_toasts(): void
    {
        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('newStorylineTitle', 'Rebellion in the Core')
            ->set('newStorylineColor', '#e11d48')
            ->set('newStorylineDescription', 'Underground resistance plot')
            ->call('createStoryline')
            ->assertDispatched('toast', message: 'Storyline created successfully.', type: 'success')
            ->assertSet('saveNotification', 'Storyline created.');

        $storyline = Storyline::query()->where('title', 'Rebellion in the Core')->first();
        static::assertNotNull($storyline);

        $component
            ->call('editStoryline', $storyline->id)
            ->set('editStorylineTitle', 'Rebellion in the Core (Revised)')
            ->call('updateStoryline')
            ->assertDispatched('toast', message: 'Storyline updated successfully.', type: 'success')
            ->assertSet('saveNotification', 'Storyline updated.');

        // Verify failed validation does not dispatch success toast or update notification
        $component
            ->set('newStorylineTitle', '')
            ->call('createStoryline')
            ->assertHasErrors(['newStorylineTitle' => 'required'])
            ->assertNotDispatched('toast', message: 'Storyline created successfully.');
    }

    public function test_setting_delete_and_detach_dispatch_toasts(): void
    {
        $setting = Setting::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Obsidian Spire',
            'setting_type' => 'Historical Location',
        ]);
        $this->novel->settings()->attach($setting->id);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('selectedSettingId', $setting->id)
            ->call('detachSetting', $setting->id)
            ->assertDispatched('toast', message: 'Setting detached successfully.', type: 'success')
            ->assertSet('saveNotification', 'Setting detached.')
            ->assertSet('selectedSettingId', null);

        $this->novel->settings()->attach($setting->id);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('selectedSettingId', $setting->id)
            ->call('deleteSetting', $setting->id)
            ->assertDispatched('toast', message: 'Setting deleted successfully.', type: 'success')
            ->assertSet('saveNotification', 'Setting deleted.')
            ->assertSet('selectedSettingId', null);
    }

    public function test_workspace_url_synchronization_restores_valid_tab_and_category(): void
    {
        Livewire::withQueryParams(['tab' => 'characters'])
            ->actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->assertSet('activeTab', 'characters')
            ->assertSet('worldCategory', 'settings');

        Livewire::withQueryParams(['tab' => 'world', 'category' => 'cultures'])
            ->actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->assertSet('activeTab', 'worldbuilding')
            ->assertSet('worldCategory', 'cultures')
            ->assertSee('Cultures & Traditions');
    }

    public function test_workspace_url_synchronization_falls_back_on_invalid_parameters(): void
    {
        Livewire::withQueryParams(['tab' => 'invalid-tab', 'category' => 'invalid-category'])
            ->actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->assertSet('activeTab', 'metadata')
            ->assertSet('worldCategory', 'settings');
    }

    public function test_workspace_url_query_updates_when_tab_or_category_changes(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->assertSet('activeTab', 'metadata')
            ->assertSet('worldCategory', 'settings')
            ->call('setTab', 'board')
            ->assertSet('activeTab', 'board')
            ->call('setTab', 'world')
            ->call('setWorldCategory', 'magic_systems')
            ->assertSet('worldCategory', 'magic_systems')
            ->assertSee('Magic Systems & Powers');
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

    public function test_workspace_modals_render_accessible_dialog_semantics_and_focus_attributes(): void
    {
        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel]);

        // Manuscript modals: New Chapter
        $component
            ->set('showNewChapterModal', true)
            ->assertSee('id="new-chapter-dialog"', false)
            ->assertSee('role="dialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('aria-labelledby="new-chapter-title"', false)
            ->assertSee('x-trap.inert.noscroll="true"', false)
            ->assertSee('aria-label="Close new chapter modal"', false);

        // Manuscript modals: Edit Chapter
        $component
            ->set('showNewChapterModal', false)
            ->set('showEditChapterModal', true)
            ->assertSee('id="edit-chapter-dialog"', false)
            ->assertSee('aria-labelledby="edit-chapter-title"', false)
            ->assertSee('aria-label="Close rename chapter modal"', false);

        // Storyline modals: New & Edit
        $component
            ->set('showEditChapterModal', false)
            ->set('showNewStorylineModal', true)
            ->assertSee('id="new-storyline-dialog"', false)
            ->assertSee('aria-labelledby="new-storyline-title"', false)
            ->assertSee('aria-label="Close new storyline modal"', false);

        $component
            ->set('showNewStorylineModal', false)
            ->set('showEditStorylineModal', true)
            ->assertSee('id="edit-storyline-dialog"', false)
            ->assertSee('aria-labelledby="edit-storyline-title"', false)
            ->assertSee('aria-label="Close edit storyline modal"', false);

        // Character modals: New & Attach
        $component
            ->set('showEditStorylineModal', false)
            ->set('showNewCharacterModal', true)
            ->assertSee('id="new-character-dialog"', false)
            ->assertSee('aria-labelledby="new-character-title"', false)
            ->assertSee('aria-label="Close add character modal"', false);

        $component
            ->set('showNewCharacterModal', false)
            ->set('showAttachCharacterModal', true)
            ->assertSee('id="attach-character-dialog"', false)
            ->assertSee('aria-labelledby="attach-character-title"', false)
            ->assertSee('aria-label="Close link franchise character modal"', false);

        // Worldbuilding modals: New Setting, Attach Setting, New Lore Entity
        $component
            ->set('showAttachCharacterModal', false)
            ->set('activeTab', 'worldbuilding')
            ->set('showNewSettingModal', true)
            ->assertSee('id="new-setting-dialog"', false)
            ->assertSee('aria-labelledby="new-setting-title"', false)
            ->assertSee('aria-label="Close new setting modal"', false);

        $component
            ->set('showNewSettingModal', false)
            ->set('showAttachSettingModal', true)
            ->assertSee('id="attach-setting-dialog"', false)
            ->assertSee('aria-labelledby="attach-setting-title"', false)
            ->assertSee('aria-label="Close link franchise location modal"', false);

        $component
            ->set('showAttachSettingModal', false)
            ->set('showNewWorldEntityModal', true)
            ->assertSee('id="new-world-entity-dialog"', false)
            ->assertSee('aria-labelledby="new-world-entity-title"', false)
            ->assertSee('aria-label="Close new lore record modal"', false);

        // Timeline modals: New Timeline, Edit Timeline, New Event, Attach Event
        $component
            ->set('showNewWorldEntityModal', false)
            ->set('showNewTimelineModal', true)
            ->assertSee('id="new-timeline-dialog"', false)
            ->assertSee('aria-labelledby="new-timeline-title"', false)
            ->assertSee('aria-label="Close new timeline modal"', false);

        $component
            ->set('showNewTimelineModal', false)
            ->set('showEditTimelineModal', true)
            ->assertSee('id="edit-timeline-dialog"', false)
            ->assertSee('aria-labelledby="edit-timeline-title"', false)
            ->assertSee('aria-label="Close edit timeline modal"', false);

        $component
            ->set('showEditTimelineModal', false)
            ->set('showNewEventModal', true)
            ->assertSee('id="new-event-dialog"', false)
            ->assertSee('aria-labelledby="new-event-title"', false)
            ->assertSee('aria-label="Close add event modal"', false);

        $component
            ->set('showNewEventModal', false)
            ->set('showAttachEventModal', true)
            ->assertSee('id="attach-event-dialog"', false)
            ->assertSee('aria-labelledby="attach-event-title"', false)
            ->assertSee('aria-label="Close link canon event modal"', false);
    }

    public function test_workspace_interactive_lists_and_tables_render_accessible_roles_and_controls(): void
    {
        $character = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Accessible Hero',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($character->id, [
            'role' => 'Protagonist',
            'significance' => 'Main',
        ]);

        $setting = Setting::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Accessible Citadel',
            'slug' => 'accessible-citadel-' . uniqid(),
            'setting_type' => 'City',
        ]);
        $this->novel->settings()->attach($setting->id);

        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Keyboard Chapter',
            'slug' => 'keyboard-chapter-' . uniqid(),
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Keyboard Scene',
            'content' => 'Accessible scene content',
            'sort_order' => 1,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel]);

        // 1. Character Workspace: roster rendered as accessible list with button controls
        $component
            ->set('activeTab', 'characters')
            ->assertSee('role="list"', false)
            ->assertSee('aria-label="Character roster"', false)
            ->assertSee('role="listitem"', false)
            ->assertSee('aria-label="Select character Accessible Hero"', false)
            ->assertSee('focus-visible:outline-teal-600', false);

        // 2. Character Dossier: tablist with accessible tab/tabpanel semantics
        $component
            ->call('selectCharacter', $character->id)
            ->assertSee('role="tablist"', false)
            ->assertSee('aria-label="Character dossier sections"', false)
            ->assertSee('role="tab"', false)
            ->assertSee('id="character-tab-identity"', false)
            ->assertSee('aria-controls="character-tabpanel-identity"', false)
            ->assertSee('id="character-tabpanel-identity"', false)
            ->assertSee('role="tabpanel"', false);

        // 3. Worldbuilding Workspace: settings list rendered as accessible list with button items
        $component
            ->set('activeTab', 'world')
            ->set('worldCategory', 'settings')
            ->assertSee('aria-label="Novel settings and locations"', false)
            ->assertSee('aria-label="Select location Accessible Citadel"', false);

        // 4. Outline: accessible action button labels and focus rings
        $component
            ->set('activeTab', 'outline')
            ->assertSee('aria-label="Move chapter Keyboard Chapter up"', false)
            ->assertSee('aria-label="Rename chapter Keyboard Chapter"', false)
            ->assertSee('aria-label="Open scene Keyboard Scene in editor"', false)
            ->assertSee('aria-label="Write scene Keyboard Scene in editor"', false);

        // 5. Corkboard: accessible action button labels on scene cards
        $component
            ->set('activeTab', 'corkboard')
            ->assertSee('aria-label="Edit index card for scene Keyboard Scene"', false)
            ->assertSee('aria-label="Write scene Keyboard Scene in editor"', false)
            ->assertSee('aria-label="Delete scene card Keyboard Scene"', false);
    }

    public function test_asynchronous_mutations_expose_screen_reader_announcements_and_toasts(): void
    {
        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel]);

        // 1. Chapter creation announcement
        $component
            ->set('newChapterTitle', 'Announced Act I')
            ->call('createChapter')
            ->assertDispatched('toast', message: "Chapter 'Announced Act I' created successfully.", type: 'success');

        $chapter = Chapter::query()->where('title', 'Announced Act I')->first();
        static::assertNotNull($chapter);

        // 2. Chapter rename announcement
        $component
            ->call('editChapter', $chapter->id)
            ->set('editingChapterTitle', 'Announced Act I (Revised)')
            ->call('updateChapter')
            ->assertDispatched(
                'toast',
                message: "Chapter renamed to 'Announced Act I (Revised)' successfully.",
                type: 'success',
            )
            ->assertSet('saveNotification', "Chapter renamed to 'Announced Act I (Revised)'.");

        // 3. Scene creation announcement
        $component
            ->set('newSceneTitle', 'Announced Opening')
            ->call('createScene', $chapter->id)
            ->assertDispatched('toast', message: "Scene 'Announced Opening' created successfully.", type: 'success')
            ->assertSet('saveNotification', "Scene 'Announced Opening' created.");

        $scene = Scene::query()->where('title', 'Announced Opening')->first();
        static::assertNotNull($scene);

        // 4. Scene and chapter reordering announcements
        $component
            ->call('moveScene', $scene->id, 'up')
            ->assertDispatched('toast', message: 'Scene moved up.', type: 'info')
            ->assertSet('saveNotification', 'Scene moved up.');

        $component
            ->call('moveChapter', $chapter->id, 'down')
            ->assertDispatched('toast', message: 'Chapter moved down.', type: 'info')
            ->assertSet('saveNotification', 'Chapter moved down.');

        // 5. Quick edit card update announcement
        $component
            ->set('quickEditSceneId', $scene->id)
            ->set('quickEditTitle', 'Announced Opening (Polished)')
            ->set('quickEditStatus', 'outline')
            ->set('quickEditImportance', 3)
            ->set('quickEditChapterId', $chapter->id)
            ->call('saveQuickEditCard')
            ->assertDispatched(
                'toast',
                message: "Card 'Announced Opening (Polished)' updated successfully.",
                type: 'success',
            )
            ->assertSet('saveNotification', "Card 'Announced Opening (Polished)' updated.");

        // 6. Character creation & detach announcements
        $component
            ->set('newCharacterName', 'Announced Protagonist')
            ->set('newCharacterRole', 'Hero')
            ->set('newCharacterSignificance', 'Main')
            ->call('createCharacter')
            ->assertDispatched(
                'toast',
                message: "Character 'Announced Protagonist' created successfully.",
                type: 'success',
            )
            ->assertSet('saveNotification', "Character 'Announced Protagonist' created.");

        $character = Character::query()->where('name', 'Announced Protagonist')->first();
        static::assertNotNull($character);

        $component
            ->call('detachCharacter', $character->id)
            ->assertDispatched('toast', message: 'Character detached from novel successfully.', type: 'success')
            ->assertSet('saveNotification', 'Character detached from novel.');

        // 7. World entity creation & deletion announcements
        $component
            ->set('newWorldEntityType', 'culture')
            ->set('newWorldEntityName', 'Solar Nomads')
            ->set('newWorldEntityDescription', 'Wanderers following solar cycles')
            ->call('createWorldEntity')
            ->assertDispatched('toast', message: 'World lore entry created successfully.', type: 'success')
            ->assertSet('saveNotification', 'New encyclopedic entity recorded.');

        $culture = Culture::query()->where('name', 'Solar Nomads')->first();
        static::assertNotNull($culture);

        $component
            ->call('deleteWorldEntity', 'culture', $culture->id)
            ->assertDispatched('toast', message: 'World lore entry deleted successfully.', type: 'success')
            ->assertSet('saveNotification', 'World lore entry deleted.');

        // 8. Timeline creation & event announcements
        $component
            ->set('newTimelineName', 'Announced Chronicle')
            ->set('newTimelineScope', 'novel')
            ->call('createTimeline')
            ->assertDispatched(
                'toast',
                message: "Timeline 'Announced Chronicle' created successfully.",
                type: 'success',
            )
            ->assertSet('saveNotification', "Timeline 'Announced Chronicle' created.");

        $timeline = Timeline::query()->where('name', 'Announced Chronicle')->first();
        static::assertNotNull($timeline);

        $component
            ->call('selectTimeline', $timeline->id)
            ->set('newEventTitle', 'The Great Convergence')
            ->set('newEventDateLabel', 'Year 100')
            ->set('newEventImportance', 'major')
            ->call('createTimelineEvent')
            ->assertDispatched(
                'toast',
                message: "Event 'The Great Convergence' added to chronology successfully.",
                type: 'success',
            )
            ->assertSet('saveNotification', "Event 'The Great Convergence' added to chronology.");

        $timelineEvent = $timeline->events()->first();
        static::assertNotNull($timelineEvent);

        $component
            ->call('deleteTimelineEvent', $timelineEvent->id)
            ->assertDispatched('toast', message: 'Event unlinked from timeline successfully.', type: 'success')
            ->assertSet('saveNotification', 'Event unlinked from timeline.');
    }

    public function test_standalone_novel_cannot_create_franchise_timeline(): void
    {
        $standaloneNovel = Novel::create([
            'user_id' => $this->user->id,
            'title' => 'Standalone Timeline',
            'slug' => 'standalone-timeline',
            'author_name' => 'Owner',
        ]);

        $this->expectException(\InvalidArgumentException::class);

        app(TimelineMutationAction::class)->create($standaloneNovel, [
            'scope' => 'novel',
            'name' => 'Unauthorized Timeline',
            'description' => null,
        ]);
    }

    public function test_standalone_novel_cannot_create_franchise_character(): void
    {
        $standaloneNovel = Novel::create([
            'user_id' => $this->user->id,
            'title' => 'Standalone Character',
            'slug' => 'standalone-character',
            'author_name' => 'Owner',
        ]);

        $this->expectException(\InvalidArgumentException::class);

        app(CharacterMutationAction::class)->create($standaloneNovel, [
            'name' => 'Unauthorized Character',
            'role' => 'Supporting',
            'significance' => 'Major',
            'summary' => null,
        ]);
    }

    public function test_standalone_novel_cannot_create_franchise_setting(): void
    {
        $standaloneNovel = Novel::create([
            'user_id' => $this->user->id,
            'title' => 'Standalone Setting',
            'slug' => 'standalone-setting',
            'author_name' => 'Owner',
        ]);

        $this->expectException(\InvalidArgumentException::class);

        app(WorldbuildingMutationAction::class)->createSetting($standaloneNovel, [
            'parent_id' => null,
            'name' => 'Unauthorized Setting',
            'type' => 'Planet',
            'summary' => null,
            'description' => null,
        ]);
    }

    public function test_standalone_novel_cannot_create_franchise_worldbuilding_entity(): void
    {
        $standaloneNovel = Novel::create([
            'user_id' => $this->user->id,
            'title' => 'Standalone World',
            'slug' => 'standalone-world',
            'author_name' => 'Owner',
        ]);

        $this->expectException(\InvalidArgumentException::class);

        app(WorldbuildingMutationAction::class)->createWorldEntity(
            $standaloneNovel,
            'culture',
            'Unauthorized Culture',
            'Standalone cultures are franchise-owned.',
        );
    }

    public function test_workspace_renders_wcag_compliant_contrast_classes_across_light_and_dark_modes(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->getKey(),
            'title' => 'Prologue',
            'slug' => 'prologue',
            'sort_order' => 1,
            'status' => 'draft',
        ]);

        $scene = Scene::create([
            'chapter_id' => $chapter->getKey(),
            'title' => 'Opening Scene',
            'sort_order' => 1,
            'status' => 'draft',
            'content' => 'Initial words.',
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel]);
        $component->set('activeTab', 'editor');

        // 1. Header contrast classes
        $component->assertSee('text-slate-500 uppercase dark:text-slate-400', false);
        $component->assertSee('Total Words');

        // 2. Badge atom high-contrast classes
        $component->assertSee(
            'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/70 dark:text-amber-300',
            false,
        );

        // 3. Form input and label classes
        $component->assertSee('field-input', false);
        $component->assertSee('text-slate-700 dark:text-slate-200', false);

        // 4. Outline tab high-contrast classes
        $component->call('setTab', 'outline');
        $component->assertSee('text-xs text-slate-600 dark:text-slate-400', false);
        $component->assertSee('text-[10px] font-normal text-slate-500 dark:text-slate-400', false);

        // 5. Editor footer and metric contrast classes
        $component->call('setTab', 'editor');
        $component->assertSee('text-xs text-slate-500 dark:text-slate-400', false);
    }
}
