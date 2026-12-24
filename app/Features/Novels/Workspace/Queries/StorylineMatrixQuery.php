<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Queries;

use App\Models\Character;
use App\Models\Novel;
use App\Models\Scene;
use App\Models\Storyline;
use Illuminate\Support\Collection;

class StorylineMatrixQuery
{
    /**
     * @return Collection<int, Scene>
     */
    public function searchScenes(Novel $novel, string $search): Collection
    {
        $search = trim(preg_replace('/\s+/u', ' ', $search) ?? '');
        if ($search === '') {
            return collect();
        }

        $term = '%' . $search . '%';

        return Scene::query()
            ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novel->id))
            ->where(static function ($query) use ($term) {
                $query
                    ->where('title', 'like', $term)
                    ->orWhere('summary', 'like', $term)
                    ->orWhereHas('chapter', static fn ($chapterQuery) => $chapterQuery
                        ->where('title', 'like', $term));
            })
            ->with(['chapter', 'characters:id,name', 'storylines:id,title'])
            ->orderBy('sort_order')
            ->limit(20)
            ->get();
    }
    /**
     * @param  Collection<int, Character>  $characters
     * @return array{
     *     storylines: Collection<int, Storyline>,
     *     matrixData: list<array{
     *         character: Character,
     *         storylines: array<int, array{
     *             storyline: Storyline,
     *             appearance_scenes_count: int,
     *             scenes: Collection<int, Scene>
     *         }>
     *     }>
     * }
     */
    public function forWorkspace(
        Novel $novel,
        string $activeTab,
        bool $showNewEventModal,
        Collection $characters,
    ): array {
        $needsDetailedStorylines = \in_array($activeTab, ['storylines', 'story-arcs'], true) || $showNewEventModal;
        $needsStorylines =
            \in_array($activeTab, ['editor', 'board', 'outline', 'storylines', 'story-arcs'], true)
            || $showNewEventModal;
        $storylines = collect();

        if ($needsStorylines) {
            $storylinesQuery = $novel->storylines();

            if ($needsDetailedStorylines) {
                $storylinesQuery->with([
                    'scenes' => static function ($query) use ($activeTab) {
                        $query->with('chapter')->orderBy('sort_order');

                        if ($activeTab === 'story-arcs') {
                            $query->with('characters:id,name');
                        }
                    },
                ])
                    ->withCount('scenes');
            }

            $storylines = $storylinesQuery->orderBy('sort_order')->get();
        }

        $matrixData = [];
        if ($activeTab === 'story-arcs') {
            foreach ($characters as $character) {
                $characterMatrix = [
                    'character' => $character,
                    'storylines' => [],
                ];

                foreach ($storylines as $storyline) {
                    $appearanceScenes = $storyline->scenes->filter(static fn (Scene $scene): bool => (
                        $scene->pov_character_id === $character->id
                        || $scene->characters->contains('id', $character->id)
                    ));

                    $characterMatrix['storylines'][$storyline->id] = [
                        'storyline' => $storyline,
                        'appearance_scenes_count' => $appearanceScenes->count(),
                        'scenes' => $appearanceScenes,
                    ];
                }

                $matrixData[] = $characterMatrix;
            }
        }

        return [
            'storylines' => $storylines,
            'matrixData' => $matrixData,
        ];
    }
}
