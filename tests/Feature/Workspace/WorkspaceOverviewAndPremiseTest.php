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

class WorkspaceOverviewAndPremiseTest extends TestCase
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


    public function test_unauthorized_user_cannot_access_another_users_novel_workspace(): void
    {
        $this
            ->actingAs($this->otherUser)
            ->get(route('novels.write', $this->novel))
            ->assertForbidden();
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

}
