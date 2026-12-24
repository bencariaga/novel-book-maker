<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Queries;

use App\Enums\CharacterSignificance;
use App\Enums\CharacterStatus;
use App\Models\Character;
use App\Models\Novel;
use App\Models\PersonalityTrait;
use App\Models\Scene;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
     *     characterAppearanceCounts: Collection<int, int>,
     *     characterAppearanceScenes: Collection<int, Scene>,
     *     franchiseCharacters: Collection<int, Character>,
     *     personalityTraits: Collection<int, PersonalityTrait>
     * }
     */
    public function forWorkspace(
        Novel $novel,
        string $activeTab,
        string $characterSignificanceFilter,
        string $characterSearch,
        ?int $selectedCharacterId,
        bool $showAttachCharacterModal,
        string $characterSubTab = 'identity',
        string $traitSearch = '',
        string $traitCategoryFilter = 'all',
    ): array {
        $characters = collect();
        $selectedCharacter = null;
        $characterAppearanceCounts = collect();
        $characterAppearanceScenes = collect();
        $personalityTraits = collect();

        if ($activeTab === 'editor') {
            $characters = $novel
                ->characters()
                ->select(['characters.id', 'characters.name'])
                ->orderBy('name')
                ->get();
        } elseif (\in_array($activeTab, ['characters', 'story-arcs'], true)) {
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

            if ($activeTab === 'characters' && $characterSubTab === 'personality') {
                $characterRelations[] = 'traits.personalityTrait';
            }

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

            if ($activeTab === 'characters' && $characterSubTab === 'personality') {
                $personalityTraits = PersonalityTrait::query()
                    ->availableToNovel($novel)
                    ->when($traitCategoryFilter !== 'all', static fn ($query) => $query
                        ->where('category', $traitCategoryFilter))
                    ->when(trim($traitSearch) !== '', static function ($query) use ($traitSearch) {
                        $query->where('name', 'like', '%' . trim($traitSearch) . '%');
                    })
                    ->orderBy('name')
                    ->limit(60)
                    ->get();
            }
        }

        if ($activeTab === 'characters') {
            $explicitSceneAppearances = DB::table('scene_characters')
                ->join('scenes', 'scenes.id', '=', 'scene_characters.scene_id')
                ->join('chapters', 'chapters.id', '=', 'scenes.chapter_id')
                ->where('chapters.novel_id', $novel->id)
                ->select('scene_characters.character_id')
                ->selectRaw('scenes.id AS scene_id');
            $povSceneAppearances = DB::table('scenes')
                ->join('chapters', 'chapters.id', '=', 'scenes.chapter_id')
                ->where('chapters.novel_id', $novel->id)
                ->whereNotNull('scenes.pov_character_id')
                ->selectRaw('scenes.pov_character_id AS character_id, scenes.id AS scene_id');

            $characterAppearanceCounts = DB::query()
                ->fromSub($explicitSceneAppearances->unionAll($povSceneAppearances), 'scene_appearances')
                ->select('character_id')
                ->selectRaw('COUNT(DISTINCT scene_id) AS scene_count')
                ->groupBy('character_id')
                ->pluck('scene_count', 'character_id');

            if ($selectedCharacter) {
                $characterAppearanceScenes = Scene::query()
                    ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novel->id))
                    ->where(static fn ($query) => $query
                        ->where('pov_character_id', $selectedCharacter->id)
                        ->orWhereHas('characters', static fn ($characterQuery) => $characterQuery
                            ->whereKey($selectedCharacter->id)))
                    ->with('chapter:id,title')
                    ->orderBy('chapter_id')
                    ->orderBy('sort_order')
                    ->get(['id', 'chapter_id', 'title', 'status', 'word_count', 'pov_character_id']);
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
            'characterAppearanceCounts' => $characterAppearanceCounts,
            'characterAppearanceScenes' => $characterAppearanceScenes,
            'franchiseCharacters' => $franchiseCharacters,
            'personalityTraits' => $personalityTraits,
        ];
    }
}
