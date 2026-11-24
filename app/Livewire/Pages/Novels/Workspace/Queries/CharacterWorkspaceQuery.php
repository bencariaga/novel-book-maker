<?php

namespace App\Livewire\Pages\Novels\Workspace\Queries;

use App\Models\Character;
use App\Models\Novel;
use App\Models\Scene;
use Illuminate\Support\Collection;

class CharacterWorkspaceQuery
{
    /**
     * @return array{
     *     characters: Collection<int, Character>,
     *     selectedCharacter: ?Character,
     *     characterPovSceneCounts: Collection<int, int>,
     *     characterPovScenes: Collection<int, Scene>,
     *     franchiseCharacters: Collection<int, Character>
     * }
     */
    public function forWorkspace(
        Novel $novel,
        string $activeTab,
        string $characterSignificanceFilter,
        string $characterSearch,
        ?int $selectedCharacterId,
        bool $showAttachCharacterModal,
    ): array {
        $characters = collect();
        $selectedCharacter = null;
        $characterPovSceneCounts = collect();
        $characterPovScenes = collect();

        if ($activeTab === 'editor') {
            $characters = $novel->characters()
                ->select(['characters.id', 'characters.name'])
                ->orderBy('name')
                ->get();
        } elseif (in_array($activeTab, ['characters', 'matrix'], true)) {
            $charactersQuery = $novel->characters();

            if ($characterSignificanceFilter && $characterSignificanceFilter !== 'all') {
                $charactersQuery->wherePivot('significance', $characterSignificanceFilter);
            }

            if (! empty(trim($characterSearch))) {
                $searchTerm = '%' . trim($characterSearch) . '%';
                $charactersQuery->where(function ($query) use ($searchTerm) {
                    $query->where('name', 'like', $searchTerm)
                        ->orWhere('full_name', 'like', $searchTerm)
                        ->orWhere('alias', 'like', $searchTerm);
                });
            }

            $characterRelations = $activeTab === 'characters'
                ? [
                    'profile',
                    'personality',
                    'arcs',
                    'goals',
                    'desires',
                    'fears',
                    'values',
                    'strengths',
                    'flaws',
                    'relationships.relatedCharacter',
                ]
                : ['arcs'];

            $characters = $charactersQuery
                ->with($characterRelations)
                ->orderBy('name')
                ->get();

            if ($activeTab === 'characters' && $selectedCharacterId) {
                $selectedCharacter = $characters->firstWhere('id', $selectedCharacterId)
                    ?: $novel->characters()->with($characterRelations)->find($selectedCharacterId);
            }
        }

        if ($activeTab === 'characters') {
            $characterPovSceneCounts = Scene::query()
                ->whereHas('chapter', fn ($query) => $query->where('novel_id', $novel->id))
                ->whereNotNull('pov_character_id')
                ->selectRaw('pov_character_id, COUNT(*) AS scene_count')
                ->groupBy('pov_character_id')
                ->pluck('scene_count', 'pov_character_id');

            if ($selectedCharacter) {
                $characterPovScenes = Scene::query()
                    ->whereHas('chapter', fn ($query) => $query->where('novel_id', $novel->id))
                    ->where('pov_character_id', $selectedCharacter->id)
                    ->with('chapter:id,title')
                    ->orderBy('chapter_id')
                    ->orderBy('sort_order')
                    ->get(['id', 'chapter_id', 'title', 'status', 'word_count']);
            }
        }

        $franchiseCharacters = $activeTab === 'characters' || $showAttachCharacterModal
            ? Character::where('franchise_id', $novel->franchise_id)
                ->whereNotIn('id', $novel->characters->pluck('id'))
                ->orderBy('name')
                ->get()
            : collect();

        return [
            'characters' => $characters,
            'selectedCharacter' => $selectedCharacter,
            'characterPovSceneCounts' => $characterPovSceneCounts,
            'characterPovScenes' => $characterPovScenes,
            'franchiseCharacters' => $franchiseCharacters,
        ];
    }
}
