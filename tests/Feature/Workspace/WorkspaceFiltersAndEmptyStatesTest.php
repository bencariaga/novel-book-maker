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

class WorkspaceFiltersAndEmptyStatesTest extends TestCase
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


}
