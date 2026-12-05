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
        $needsDetailedStorylines = \in_array($activeTab, ['storylines', 'matrix'], true) || $showNewEventModal;
        $needsStorylines =
            \in_array($activeTab, ['editor', 'corkboard', 'outline', 'storylines', 'matrix'], true)
            || $showNewEventModal;
        $storylines = collect();

        if ($needsStorylines) {
            $storylinesQuery = $novel->storylines();

            if ($needsDetailedStorylines) {
                $storylinesQuery->with([
                    'scenes' => static function ($query) use ($activeTab) {
                        $query->with('chapter')->orderBy('sort_order');

                        if ($activeTab === 'matrix') {
                            $query->with('characters:id,name');
                        }
                    },
                ])
                    ->withCount('scenes');
            }

            $storylines = $storylinesQuery->orderBy('sort_order')->get();
        }

        $matrixData = [];
        if ($activeTab === 'matrix') {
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
