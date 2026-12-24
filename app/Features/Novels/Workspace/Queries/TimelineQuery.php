<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Queries;

use App\Models\Event;
use App\Models\Novel;
use App\Models\Timeline;
use App\Models\TimelineEvent;
use Illuminate\Support\Collection;

class TimelineQuery
{
    /**
     * Find a franchise timeline for workspace selection.
     */
    public function findForSelection(Novel $novel, int $timelineId): ?Timeline
    {
        return $novel->franchise_id === null
            ? Timeline::query()->where('novel_id', $novel->id)->find($timelineId)
            : Timeline::query()->where('franchise_id', $novel->franchise_id)->find($timelineId);
    }

    /**
     * Map a timeline model to workspace component form state.
     *
     * @return array{
     *     editTimelineName: string,
     *     editTimelineDescription: string
     * }
     */
    public function toFormState(Timeline $timeline): array
    {
        return [
            'editTimelineName' => $timeline->name ?? '',
            'editTimelineDescription' => $timeline->description ?? '',
        ];
    }

    /**
     * @return array{
     *     timelines: Collection<int, Timeline>,
     *     selectedTimelineId: ?int,
     *     selectedTimeline: ?Timeline,
     *     timelineEvents: Collection<int, TimelineEvent>,
     *     franchiseEvents: Collection<int, Event>
     * }
     */
    public function forWorkspace(
        Novel $novel,
        string $activeTab,
        ?int $selectedTimelineId,
        string $timelineScope,
        string $importanceFilter,
        string $search,
        string $sortDirection,
        bool $showAttachEventModal = false,
    ): array {
        $timelines = collect();
        $selectedTimeline = null;
        $timelineEvents = collect();

        $needsFranchiseEvents = \in_array($activeTab, ['editor', 'chronology'], true) || $showAttachEventModal;
        $franchiseEvents = $needsFranchiseEvents && $novel->franchise_id !== null
            ? Event::where('franchise_id', $novel->franchise_id)->orderBy('name')->get()
            : collect();

        if ($activeTab !== 'chronology') {
            return [
                'timelines' => $timelines,
                'selectedTimelineId' => $selectedTimelineId,
                'selectedTimeline' => $selectedTimeline,
                'timelineEvents' => $timelineEvents,
                'franchiseEvents' => $franchiseEvents,
            ];
        }

        $timelinesQuery = $novel->franchise_id === null
            ? $novel->timelines()->getQuery()
            : Timeline::query()
                ->where('franchise_id', $novel->franchise_id)
                ->where(static function ($query) use ($novel) {
                    $query
                        ->where('novel_id', $novel->id)
                        ->orWhereNull('novel_id')
                        ->orWhere('scope', 'franchise');
                });

        if ($timelineScope === 'novel') {
            $timelinesQuery->where('novel_id', $novel->id);
        } elseif ($timelineScope === 'franchise') {
            $timelinesQuery->where(
                static fn ($query) => $query
                    ->whereNull('novel_id')
                    ->orWhere('scope', 'franchise'),
            );
        }

        $timelines = $timelinesQuery
            ->withCount('events')
            ->orderBy('name')
            ->get();

        if ($selectedTimelineId === null) {
            $firstTimeline = $timelines->first();

            if ($firstTimeline !== null) {
                $selectedTimelineId = $firstTimeline->id;
            }
        }

        if ($selectedTimelineId !== null) {
            $selectedTimeline = $novel->franchise_id === null
                ? Timeline::query()
                    ->where('novel_id', $novel->id)
                    ->withCount('events')
                    ->find($selectedTimelineId)
                : Timeline::query()
                    ->where('franchise_id', $novel->franchise_id)
                    ->withCount('events')
                    ->find($selectedTimelineId);

            if ($selectedTimeline !== null) {
                $eventsQuery = $selectedTimeline
                    ->events()
                    ->with(['event.characters', 'event.locations', 'scene.chapter', 'storyline']);

                if ($importanceFilter !== 'all') {
                    $eventsQuery->where('importance', $importanceFilter);
                }

                if (! empty(trim($search))) {
                    $term = '%' . trim($search) . '%';
                    $eventsQuery->where(static function ($query) use ($term) {
                        $query
                            ->where('date_label', 'like', $term)
                            ->orWhere('notes', 'like', $term)
                            ->orWhereHas('event', static fn ($eventQuery) => $eventQuery
                                ->where('name', 'like', $term)
                                ->orWhere('description', 'like', $term));
                    });
                }

                $direction = strtolower($sortDirection) === 'desc' ? 'desc' : 'asc';
                $timelineEvents = $eventsQuery
                    ->orderBy('sort_order', $direction)
                    ->get();
            }
        }

        return [
            'timelines' => $timelines,
            'selectedTimelineId' => $selectedTimelineId,
            'selectedTimeline' => $selectedTimeline,
            'timelineEvents' => $timelineEvents,
            'franchiseEvents' => $franchiseEvents,
        ];
    }
}
