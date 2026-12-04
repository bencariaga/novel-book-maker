<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Actions;

use App\Models\Character;
use App\Models\Event;
use App\Models\Novel;
use App\Models\Scene;
use App\Models\Setting;
use App\Models\Storyline;
use App\Models\Timeline;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TimelineMutationAction
{
    private function findTimeline(Novel $novel, int $timelineId): Timeline
    {
        return $novel->franchise_id === null
            ? $novel->timelines()->findOrFail($timelineId)
            : Timeline::query()->where('franchise_id', $novel->franchise_id)->findOrFail($timelineId);
    }

    public function create(Novel $novel, array $attributes): Timeline
    {
        if ($novel->franchise_id === null) {
            throw new InvalidArgumentException('Standalone novels cannot create franchise timelines.');
        }

        return Timeline::create([
            'franchise_id' => $novel->franchise_id,
            'novel_id' => $attributes['scope'] === 'novel' ? $novel->id : null,
            'name' => $attributes['name'],
            'slug' => Str::slug($attributes['name']),
            'description' => $attributes['description'],
            'scope' => $attributes['scope'],
        ]);
    }

    public function update(Novel $novel, int $timelineId, string $name, ?string $description): Timeline
    {
        $timeline = $this->findTimeline($novel, $timelineId);
        $timeline->update(['name' => $name, 'description' => $description]);

        return $timeline;
    }

    public function delete(Novel $novel, int $timelineId): void
    {
        $this->findTimeline($novel, $timelineId)->delete();
    }

    public function createEvent(Novel $novel, int $timelineId, array $attributes): Event
    {
        return DB::transaction(function () use ($novel, $timelineId, $attributes) {
            $timeline = $this->findTimeline($novel, $timelineId);
            $scene = $attributes['scene_id'] !== null
                ? Scene::query()
                    ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novel->id))
                    ->findOrFail($attributes['scene_id'])
                : null;
            $storyline = $attributes['storyline_id'] !== null
                ? Storyline::query()->where('novel_id', $novel->id)->findOrFail($attributes['storyline_id'])
                : null;
            $event = Event::create([
                'franchise_id' => $novel->franchise_id,
                'name' => $attributes['title'],
                'slug' => Str::slug($attributes['title']),
                'description' => $attributes['description'],
            ]);

            if (! empty($attributes['character_ids'])) {
                $validIds = $novel->franchise_id === null
                    ? Character::query()
                        ->whereNull('franchise_id')
                        ->whereHas('novels', static fn ($query) => $query
                            ->whereNull('franchise_id')
                            ->where('user_id', $novel->user_id))
                        ->whereIn('id', $attributes['character_ids'])
                        ->pluck('id')
                    : Character::query()
                        ->where('franchise_id', $novel->franchise_id)
                        ->whereIn('id', $attributes['character_ids'])
                        ->pluck('id');
                $event->characters()->sync($validIds);
            }

            if ($attributes['setting_id']) {
                $setting = $novel->franchise_id === null
                    ? $novel->settings()->find($attributes['setting_id'])
                    : Setting::query()->where('franchise_id', $novel->franchise_id)->find($attributes['setting_id']);
                if ($setting) {
                    $event->locations()->sync([$setting->id]);
                }
            }

            $maxOrder = (int) ($timeline->events()->max('sort_order') ?? 0);
            $timeline
                ->events()
                ->create([
                    'event_id' => $event->id,
                    'date_label' => $attributes['date_label'] ?: 'Unspecified date',
                    'sort_order' => $maxOrder + 1,
                    'scene_id' => $scene?->id,
                    'storyline_id' => $storyline?->id,
                    'importance' => $attributes['importance'],
                    'notes' => $attributes['description'],
                ]);

            if ($scene !== null) {
                $scene->update(['event_id' => $event->id]);
            }

            return $event;
        });
    }

    public function attachEvent(Novel $novel, int $timelineId, int $eventId, ?string $dateLabel): Event
    {
        if ($novel->franchise_id === null) {
            throw new InvalidArgumentException('Standalone novels cannot attach franchise events.');
        }

        $timeline = $this->findTimeline($novel, $timelineId);
        $event = Event::where('franchise_id', $novel->franchise_id)->findOrFail($eventId);
        $maxOrder = (int) ($timeline->events()->max('sort_order') ?? 0);
        $timeline
            ->events()
            ->create([
                'event_id' => $event->id,
                'date_label' => $dateLabel ?: 'Unspecified date',
                'sort_order' => $maxOrder + 1,
                'importance' => 'normal',
            ]);

        return $event;
    }

    public function deleteEvent(Novel $novel, int $timelineId, int $timelineEventId): void
    {
        $timeline = $this->findTimeline($novel, $timelineId);
        $timeline->events()->findOrFail($timelineEventId)->delete();
    }

    public function moveEvent(Novel $novel, int $timelineId, int $timelineEventId, string $direction): void
    {
        $timeline = $this->findTimeline($novel, $timelineId);
        $events = $timeline->events()->orderBy('sort_order')->get();
        $targetIndex = $events->search(static fn ($event) => $event->id === $timelineEventId);

        if ($targetIndex === false) {
            return;
        }

        $swapIndex = $direction === 'up' ? $targetIndex - 1 : $targetIndex + 1;
        if ($swapIndex < 0 || $swapIndex >= $events->count()) {
            return;
        }

        $current = $events[$targetIndex];
        $swap = $events[$swapIndex];
        $currentOrder = $current->sort_order;
        $swapOrder = $swap->sort_order;

        if ($currentOrder === $swapOrder) {
            $swapOrder = $direction === 'up' ? $currentOrder - 1 : $currentOrder + 1;
        }

        $current->update(['sort_order' => $swapOrder]);
        $swap->update(['sort_order' => $currentOrder]);
    }
}
