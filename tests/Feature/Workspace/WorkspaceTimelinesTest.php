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

class WorkspaceTimelinesTest extends TestCase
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

}
