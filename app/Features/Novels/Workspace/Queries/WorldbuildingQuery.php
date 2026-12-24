<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Queries;

use App\Models\Culture;
use App\Models\Item;
use App\Models\Language;
use App\Models\MagicSystem;
use App\Models\Novel;
use App\Models\Organization;
use App\Models\Religion;
use App\Models\Scene;
use App\Models\Setting;
use App\Models\Species;
use App\Models\Technology;
use Illuminate\Support\Collection;

class WorldbuildingQuery
{
    /**
     * Find a franchise setting for workspace selection.
     */
    public function findSettingForSelection(Novel $novel, int $settingId): ?Setting
    {
        return $novel->franchise_id === null
            ? $novel->settings()->find($settingId)
            : Setting::query()->where('franchise_id', $novel->franchise_id)->find($settingId);
    }

    /**
     * Map a setting model to workspace component form state.
     *
     * @return array{
     *     settingName: string,
     *     settingType: string,
     *     settingParentId: ?int,
     *     settingSummary: string,
     *     settingDescription: string
     * }
     */
    public function toSettingFormState(Setting $setting): array
    {
        $settingType = \is_object($setting->setting_type)
            ? $setting->setting_type->value
            : 'City';

        return [
            'settingName' => $setting->name ?? '',
            'settingType' => $settingType,
            'settingParentId' => $setting->parent_id,
            'settingSummary' => $setting->summary ?? '',
            'settingDescription' => $setting->description ?? '',
        ];
    }

    /**
     * @return array{
     *     settings: Collection<int, Setting>,
     *     franchiseSettings: Collection<int, Setting>,
     *     selectedSetting: ?Setting,
     *     scenesGroupedBySetting: Collection<int, Collection<int, Scene>>,
     *     cultures: Collection<int, Culture>,
     *     species: Collection<int, Species>,
     *     languages: Collection<int, Language>,
     *     religions: Collection<int, Religion>,
     *     organizations: Collection<int, Organization>,
     *     items: Collection<int, Item>,
     *     technologies: Collection<int, Technology>,
     *     magicSystems: Collection<int, MagicSystem>,
     *     worldCounts: array<string, int>
     * }
     */
    public function forWorkspace(
        Novel $novel,
        string $activeTab,
        bool $showNewSettingModal,
        bool $showNewEventModal,
        bool $showAttachSettingModal,
        string $worldSearch,
        ?int $selectedSettingId,
    ): array {
        $franchiseId = $novel->franchise_id;
        $searchTerm = '%' . trim($worldSearch) . '%';

        $needsDetailedSettings = $activeTab === 'worldbuilding' || $showNewSettingModal || $showNewEventModal;
        $needsSettings = \in_array($activeTab, ['editor', 'worldbuilding'], true) || $showNewSettingModal || $showNewEventModal;
        $settings = collect();

        if ($needsSettings) {
            $settingsQuery = $novel->settings();

            if ($needsDetailedSettings) {
                $settingsQuery->with(['parent', 'children', 'attributes', 'cultures']);
            }

            if (! empty(trim($worldSearch))) {
                $settingsQuery->where('name', 'like', $searchTerm);
            }

            $settings = $settingsQuery->orderBy('name')->get();
        }

        $franchiseSettings = collect();
        if ($activeTab === 'worldbuilding' || $showAttachSettingModal) {
            $franchiseSettings = $franchiseId === null
                ? Setting::query()
                    ->whereNull('franchise_id')
                    ->whereHas('novels', static fn ($query) => $query
                        ->whereNull('franchise_id')
                        ->where('user_id', $novel->user_id))
                    ->whereNotIn('id', $settings->pluck('id'))
                    ->orderBy('name')
                    ->get()
                : Setting::query()
                    ->where('franchise_id', $franchiseId)
                    ->whereNotIn('id', $settings->pluck('id'))
                    ->orderBy('name')
                    ->get();
        }

        $selectedSetting = null;
        if ($activeTab === 'worldbuilding' && $selectedSettingId) {
            $selectedSetting = $franchiseId === null
                ? $novel->settings()->with(['parent', 'children', 'attributes', 'cultures'])->find($selectedSettingId)
                : Setting::query()
                    ->where('franchise_id', $franchiseId)
                    ->with(['parent', 'children', 'attributes', 'cultures'])
                    ->find($selectedSettingId);
        }

        $scenesGroupedBySetting = $activeTab === 'worldbuilding'
            ? Scene::query()
                ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novel->id))
                ->whereNotNull('setting_id')
                ->with('chapter')
                ->get()
                ->groupBy('setting_id')
            : collect();

        $cultures = collect();
        $species = collect();
        $languages = collect();
        $religions = collect();
        $organizations = collect();
        $items = collect();
        $technologies = collect();
        $magicSystems = collect();
        $worldCounts = [
            'settings' => 0,
            'cultures' => 0,
            'species' => 0,
            'languages' => 0,
            'religions' => 0,
            'organizations' => 0,
            'items' => 0,
            'technologies' => 0,
            'magic_systems' => 0,
        ];

        if ($activeTab === 'worldbuilding') {
            $worldQuery = $franchiseId === null
                ? static fn (string $modelClass) => collect()
                : static fn (string $modelClass) => $modelClass::where('franchise_id', $franchiseId)
                    ->when(! empty(trim($worldSearch)), static fn ($query) => $query->where(
                        'name',
                        'like',
                        $searchTerm,
                    ))
                    ->orderBy('name')
                    ->get();

            $cultures = $worldQuery(Culture::class);
            $species = $worldQuery(Species::class);
            $languages = $worldQuery(Language::class);
            $religions = $worldQuery(Religion::class);
            $organizations = $worldQuery(Organization::class);
            $items = $worldQuery(Item::class);
            $technologies = $worldQuery(Technology::class);
            $magicSystems = $worldQuery(MagicSystem::class);

            $worldCounts = [
                'settings' => $settings->count(),
                'cultures' => $cultures->count(),
                'species' => $species->count(),
                'languages' => $languages->count(),
                'religions' => $religions->count(),
                'organizations' => $organizations->count(),
                'items' => $items->count(),
                'technologies' => $technologies->count(),
                'magic_systems' => $magicSystems->count(),
            ];
        }

        return [
            'settings' => $settings,
            'franchiseSettings' => $franchiseSettings,
            'selectedSetting' => $selectedSetting,
            'scenesGroupedBySetting' => $scenesGroupedBySetting,
            'cultures' => $cultures,
            'species' => $species,
            'languages' => $languages,
            'religions' => $religions,
            'organizations' => $organizations,
            'items' => $items,
            'technologies' => $technologies,
            'magicSystems' => $magicSystems,
            'worldCounts' => $worldCounts,
        ];
    }
}
