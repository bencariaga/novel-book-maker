<?php

declare(strict_types=1);

namespace Tests\Feature\Workspace\Accessibility;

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

class WorkspaceAccessibilityTest extends TestCase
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
