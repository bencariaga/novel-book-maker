<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Queries;

use App\Enums\CharacterSignificance;
use App\Enums\CharacterStatus;
use App\Models\Character;
use App\Models\Novel;
use App\Models\Scene;
use Illuminate\Support\Collection;

class CharacterWorkspaceQuery
{
    /**
     * Find a novel character loaded with relations required for editing.
     */
    public function findForSelection(Novel $novel, int $characterId): ?Character
    {
        return $novel
            ->characters()
            ->with(['profile', 'personality'])
            ->find($characterId);
    }

    /**
     * Map a character and its related profile/personality/pivot attributes to workspace component form state.
     *
     * @return array{
     *     charEditName: string,
     *     charEditFullName: string,
     *     charEditAlias: string,
     *     charEditStatus: string,
     *     charEditRole: string,
     *     charEditSignificance: string,
     *     charEditSummary: string,
     *     charEditBio: string,
     *     charEditAge: string,
     *     charEditGender: string,
     *     charPersonalityOverview: string,
     *     charPersonalityTemperament: string,
     *     charPersonalityMannerisms: string
     * }
     */
    public function toFormState(Character $character): array
    {
        $status = $character->status instanceof CharacterStatus
            ? $character->status->value
            : ($character->status ?: 'active');

        $pivotSignificance = $character->pivot?->getAttribute('significance');
        $significance = $pivotSignificance instanceof CharacterSignificance
            ? $pivotSignificance->value
            : ($pivotSignificance ?: 'Main');

        $role = $character->pivot?->getAttribute('role') ?: 'Cast Member';

        return [
            'charEditName' => $character->name ?? '',
            'charEditFullName' => $character->full_name ?? '',
            'charEditAlias' => $character->alias ?? '',
            'charEditStatus' => $status,
            'charEditRole' => $role,
            'charEditSignificance' => $significance,
            'charEditSummary' => $character->summary ?? '',
            'charEditBio' => $character->profile->bio ?? '',
            'charEditAge' => $character->profile->age ?? '',
            'charEditGender' => $character->profile->gender ?? '',
            'charPersonalityOverview' => $character->personality->overview ?? '',
            'charPersonalityTemperament' => $character->personality->temperament ?? '',
            'charPersonalityMannerisms' => $character->personality->mannerisms ?? '',
        ];
    }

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
            $characters = $novel
                ->characters()
                ->select(['characters.id', 'characters.name'])
                ->orderBy('name')
                ->get();
        } elseif (\in_array($activeTab, ['characters', 'matrix'], true)) {
            $charactersQuery = $novel->characters();

            if ($characterSignificanceFilter && $characterSignificanceFilter !== 'all') {
                $charactersQuery->wherePivot('significance', $characterSignificanceFilter);
            }

            if (! empty(trim($characterSearch))) {
                $searchTerm = '%' . trim($characterSearch) . '%';
                $charactersQuery->where(static function ($query) use ($searchTerm) {
                    $query
                        ->where('name', 'like', $searchTerm)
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
                $selectedCharacter = $characters->firstWhere('id', $selectedCharacterId) ?: $novel
                    ->characters()
                    ->with($characterRelations)
                    ->find($selectedCharacterId);
            }
        }

        if ($activeTab === 'characters') {
            $characterPovSceneCounts = Scene::query()
                ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novel->id))
                ->whereNotNull('pov_character_id')
                ->selectRaw('pov_character_id, COUNT(*) AS scene_count')
                ->groupBy('pov_character_id')
                ->pluck('scene_count', 'pov_character_id');

            if ($selectedCharacter) {
                $characterPovScenes = Scene::query()
                    ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novel->id))
                    ->where('pov_character_id', $selectedCharacter->id)
                    ->with('chapter:id,title')
                    ->orderBy('chapter_id')
                    ->orderBy('sort_order')
                    ->get(['id', 'chapter_id', 'title', 'status', 'word_count']);
            }
        }

        $franchiseCharacters = collect();
        if ($activeTab === 'characters' || $showAttachCharacterModal) {
            $franchiseCharacters = $novel->franchise_id === null
                ? Character::query()
                    ->whereNull('franchise_id')
                    ->whereHas('novels', static fn ($query) => $query
                        ->whereNull('franchise_id')
                        ->where('user_id', $novel->user_id))
                    ->whereDoesntHave('novels', static fn ($query) => $query->whereKey($novel->id))
                    ->orderBy('name')
                    ->get()
                : Character::query()
                    ->where('franchise_id', $novel->franchise_id)
                    ->whereDoesntHave('novels', static fn ($query) => $query->whereKey($novel->id))
                    ->orderBy('name')
                    ->get();
        }

        return [
            'characters' => $characters,
            'selectedCharacter' => $selectedCharacter,
            'characterPovSceneCounts' => $characterPovSceneCounts,
            'characterPovScenes' => $characterPovScenes,
            'franchiseCharacters' => $franchiseCharacters,
        ];
    }
}
