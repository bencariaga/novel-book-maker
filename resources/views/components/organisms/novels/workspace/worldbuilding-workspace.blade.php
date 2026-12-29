@props ([
    'franchiseSettings',
    'worldCounts',
    'worldCategory',
    'settings',
    'scenesGroupedBySetting',
    'selectedSettingId',
    'selectedSetting',
    'cultures',
    'species',
    'languages',
    'religions',
    'organizations',
    'items',
    'technologies',
    'magicSystems',
    'editorRevision' => 0,
    'worldSearch' => '',
    'worldbuildingCategories',
    'worldbuildingCategoryLinks',
    'worldbuildingElements',
    'worldbuildingRelationshipCandidates',
    'selectedWorldElement',
    'editingWorldElementId' => null,
    'showAttachSettingModal' => false,
    'showNewSettingModal' => false,
    'showNewWorldEntityModal' => false,
    'worldMode' => 'roster',
    'worldChartView' => 'grid',
    'worldChartPillar' => 'all',
    'showWorldElementForm' => false,
])

<div class="space-y-6">
    {{-- Header Actions --}}
    <div class="surface-card flex flex-col gap-4 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300">
                    <i class="fa-solid fa-earth-americas text-sm"></i>
                </span>
                <h2 class="font-display text-2xl font-bold">Worldbuilding</h2>
            </div>
            <p class="mt-1 text-xs text-slate-500">Manage hierarchical locations, cultures, species, factions, and relics linked to your manuscript and franchise canon.</p>
        </div>

        <div class="flex w-full flex-col gap-2 sm:flex-row sm:items-center lg:w-auto">
            <div class="inline-flex w-full shrink-0 rounded-lg border border-slate-200 bg-slate-50 p-1 dark:border-slate-800 dark:bg-slate-900 sm:w-auto" role="group" aria-label="Worldbuilding workspace mode">
                <button type="button" wire:click="setWorldMode('roster')" wire:loading.attr="disabled" wire:target="setWorldMode" aria-pressed="{{ $worldMode === 'roster' ? 'true' : 'false' }}" class="rounded-md px-3 py-2 text-xs font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 {{ $worldMode === 'roster' ? 'bg-teal-600 text-white' : 'text-slate-600 hover:bg-white dark:text-slate-400 dark:hover:bg-slate-800' }}">
                    <span wire:loading.remove wire:target="setWorldMode('roster')">Lore Roster</span>
                    <span wire:loading.inline-flex wire:target="setWorldMode('roster')" class="items-center gap-1">
                        <i class="fa-solid fa-spinner fa-spin text-[10px]"></i>
                        Loading
                    </span>
                </button>
                <button type="button" wire:click="setWorldMode('chart')" wire:loading.attr="disabled" wire:target="setWorldMode" aria-pressed="{{ $worldMode === 'chart' ? 'true' : 'false' }}" class="rounded-md px-3 py-2 text-xs font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 {{ $worldMode === 'chart' ? 'bg-teal-600 text-white' : 'text-slate-600 hover:bg-white dark:text-slate-400 dark:hover:bg-slate-800' }}">
                    <span wire:loading.remove wire:target="setWorldMode('chart')">Creation Chart</span>
                    <span wire:loading.inline-flex wire:target="setWorldMode('chart')" class="items-center gap-1">
                        <i class="fa-solid fa-spinner fa-spin text-[10px]"></i>
                        Loading
                    </span>
                </button>
            </div>

            <div class="grid w-full grid-cols-1 gap-2 min-[480px]:grid-cols-2 sm:flex sm:w-auto sm:items-center sm:justify-end">
                @if ($worldMode === 'chart')
                    <x-atoms.button type="button" wire:click="startCreatingWorldElement" wire:loading.attr="disabled" wire:target="startCreatingWorldElement" class="min-h-10 w-full sm:w-auto" variant="primary" icon="fa-plus">
                        <span wire:loading.remove wire:target="startCreatingWorldElement">New Chart Element</span>
                        <span wire:loading.inline-flex wire:target="startCreatingWorldElement" class="items-center gap-1">
                            <i class="fa-solid fa-spinner fa-spin text-[10px]"></i>
                            Opening
                        </span>
                    </x-atoms.button>
                @else
                    @if ($franchiseSettings->isNotEmpty())
                        <x-atoms.button type="button" wire:click="$set('showAttachSettingModal', true)" class="min-h-10 w-full sm:w-auto" variant="secondary" icon="fa-link">Link Franchise Location</x-atoms.button>
                    @endif

                    <x-atoms.button type="button" wire:click="openNewSettingModal" wire:loading.attr="disabled" wire:target="openNewSettingModal" class="min-h-10 w-full sm:w-auto" variant="primary" icon="fa-plus">
                        <span wire:loading.remove wire:target="openNewSettingModal">New Location</span>
                        <span wire:loading.inline-flex wire:target="openNewSettingModal" class="items-center gap-1">
                            <i class="fa-solid fa-spinner fa-spin text-[10px]"></i>
                            Opening
                        </span>
                    </x-atoms.button>

                    <x-atoms.button type="button" wire:click="openNewWorldEntityModal" wire:loading.attr="disabled" wire:target="openNewWorldEntityModal" class="min-h-10 w-full sm:w-auto" variant="secondary" icon="fa-book-bookmark">
                        <span wire:loading.remove wire:target="openNewWorldEntityModal">New Lore Record</span>
                        <span wire:loading.inline-flex wire:target="openNewWorldEntityModal" class="items-center gap-1">
                            <i class="fa-solid fa-spinner fa-spin text-[10px]"></i>
                            Opening
                        </span>
                    </x-atoms.button>
                @endif
            </div>
        </div>
    </div>

    @php
        $canonicalWorldRecordCount = array_sum($worldCounts);
    @endphp
    <section class="surface-card grid grid-cols-1 gap-4 p-4 sm:grid-cols-3 sm:p-5" aria-labelledby="worldbuilding-overview-title">
        <div class="sm:col-span-3">
            <h3 id="worldbuilding-overview-title" class="font-display text-base font-bold text-slate-900 dark:text-slate-100">Worldbuilding overview</h3>
            <p class="mt-1 max-w-4xl text-xs leading-relaxed text-slate-500">The Lore Roster edits your existing canonical locations and encyclopedia records. The Creation Chart is a separate planning layer for optional prompts and saved connections; it does not create duplicate canon records automatically.</p>
        </div>
        <article class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/50">
            <p class="text-[10px] font-bold tracking-wide text-slate-500 uppercase">{{ $worldSearch !== '' ? 'Matching Lore Records' : 'Existing Lore Roster' }}</p>
            <p class="font-display mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ number_format($canonicalWorldRecordCount) }}</p>
            <p class="mt-1 text-[11px] leading-relaxed text-slate-500">Canonical records across locations, cultures, species, religions, factions, and other existing types.</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/50">
            <p class="text-[10px] font-bold tracking-wide text-slate-500 uppercase">{{ $worldMode === 'chart' && ($worldSearch !== '' || $worldChartPillar !== 'all') ? 'Matching Chart Elements' : 'Creation Chart Elements' }}</p>
            <p class="font-display mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $worldMode === 'chart' ? number_format($worldbuildingElements->count()) : '—' }}</p>
            <p class="mt-1 text-[11px] leading-relaxed text-slate-500">{{ $worldMode === 'chart' ? 'Optional notes attached to chart categories. Search and pillar filters apply.' : 'Switch to Creation Chart to add or inspect planning notes.' }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/50">
            <p class="text-[10px] font-bold tracking-wide text-slate-500 uppercase">Three-pillar method</p>
            <p class="font-display mt-1 text-base font-bold text-slate-900 dark:text-slate-100">Geography · Population · History</p>
            <p class="mt-1 text-[11px] leading-relaxed text-slate-500">Use the chart as prompts, develop only what serves your story, and connect related notes when useful.</p>
        </article>
    </section>

    {{-- Category Filter Navigation Bar --}}
    <div class="surface-card p-3">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-1.5">
                @if ($worldMode === 'roster')
                    @php
                            $wCategories = [
                                ['id' => 'settings', 'label' => 'Locations', 'icon' => 'fa-location-dot', 'count' => $worldCounts['settings']],
                                ['id' => 'cultures', 'label' => 'Cultures', 'icon' => 'fa-users-line', 'count' => $worldCounts['cultures']],
                                ['id' => 'species', 'label' => 'Species', 'icon' => 'fa-dna', 'count' => $worldCounts['species']],
                                ['id' => 'languages', 'label' => 'Languages', 'icon' => 'fa-language', 'count' => $worldCounts['languages']],
                                ['id' => 'religions', 'label' => 'Religions', 'icon' => 'fa-star-and-crescent', 'count' => $worldCounts['religions']],
                                ['id' => 'organizations', 'label' => 'Factions', 'icon' => 'fa-shield-halved', 'count' => $worldCounts['organizations']],
                                ['id' => 'items', 'label' => 'Artifacts & Items', 'icon' => 'fa-gem', 'count' => $worldCounts['items']],
                                ['id' => 'technologies', 'label' => 'Tech Systems', 'icon' => 'fa-microchip', 'count' => $worldCounts['technologies']],
                                ['id' => 'magic_systems', 'label' => 'Magic Systems', 'icon' => 'fa-wand-sparkles', 'count' => $worldCounts['magic_systems']],
                            ];
                        @endphp
                    @foreach ($wCategories as $wCat)
                        <button type="button" wire:click="setWorldCategory('{{ $wCat['id'] }}')" class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium  {{ $worldCategory === $wCat['id'] ? 'bg-teal-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                            <i class="fa-solid {{ $wCat['icon'] }} text-[11px]"></i>
                            <span>{{ $wCat['label'] }}</span>
                            <span class="rounded-full px-1 text-[10px] {{ $worldCategory === $wCat['id'] ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300' }}">{{ $wCat['count'] }}</span>
                        </button>
                    @endforeach
                @else
                    @foreach (['all' => 'All Pillars', 'geography' => 'Geography', 'population' => 'Population', 'history' => 'History'] as $pillar => $label)
                        <button type="button" wire:click="setWorldChartPillar('{{ $pillar }}')" class="rounded-lg px-2.5 py-1.5 text-xs font-medium {{ $worldChartPillar === $pillar ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">{{ $label }}</button>
                    @endforeach
                @endif
            </div>

            {{-- Search Input --}}
            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <x-molecules.search-input wire-model="worldSearch" debounce="300ms" placeholder="Filter entries..." aria-label="Search worldbuilding entries" wrapper-class="relative w-full sm:w-64" input-class="field-input pl-9 pr-3 text-sm" icon-class="pl-3" :show-shortcut="false" />

                @if ($worldSearch !== '')
                    <button type="button" wire:click="resetWorldSearch" class="rounded-lg border border-slate-200 bg-white/80 px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-800 dark:bg-slate-900/80 dark:text-slate-300 dark:hover:bg-slate-800" title="Clear worldbuilding search" aria-label="Clear worldbuilding search">
                        <i class="fa-solid fa-xmark mr-1 text-[10px]" aria-hidden="true"></i>
                        Clear
                    </button>
                @endif
            </div>
        </div>
    </div>

    @if ($worldMode === 'chart')
    <x-organisms.novels.workspace.worldbuilding-chart :categories="$worldbuildingCategories" :category-links="$worldbuildingCategoryLinks" :elements="$worldbuildingElements" :relationship-candidates="$worldbuildingRelationshipCandidates" :selected-element="$selectedWorldElement" :world-search="$worldSearch" :world-mode="$worldMode" :world-chart-view="$worldChartView" :world-chart-pillar="$worldChartPillar" :show-world-element-form="$showWorldElementForm" />
    @else
    {{-- CATEGORY 1: LOCATIONS & SETTINGS (MASTER-DETAIL WORKSPACE) --}}
    @if ($worldCategory === 'settings')
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Left: Settings List (4 Cols) --}}
        <div class="space-y-4 lg:col-span-4">
            <div class="surface-card space-y-3 p-4">
                <h4 class="text-xs font-bold tracking-wider text-slate-500 uppercase dark:text-slate-400">Novel Settings & Locations ({{ $settings->count() }})</h4>

                <div class="max-h-[650px] divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800" role="list" aria-label="Novel settings and locations">
                    @forelse ($settings as $setItem)
                    @php
                                        $isSelected = $selectedSettingId === $setItem->id;
                                        $sceneCount = ($scenesGroupedBySetting[$setItem->id] ?? collect())->count();
                                    @endphp
                    <button type="button" wire:click="selectSetting({{ $setItem->id }})" role="listitem" @if ($isSelected) aria-current="true" @endif aria-label="Select location {{ $setItem->name }}" class="w-full text-left p-3 rounded-xl my-1 flex items-start justify-between gap-3 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 {{ $isSelected ? 'bg-teal-50/80 border border-teal-200 dark:bg-teal-950/40 dark:border-teal-800' : 'hover:bg-slate-50 dark:hover:bg-slate-900/60' }}">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <h4 class="truncate text-sm font-bold text-slate-900 dark:text-slate-100">{{ $setItem->name }}</h4>
                                @if ($setItem->parent)
                                    <span class="truncate text-[10px] text-slate-500 dark:text-slate-400">in {{ $setItem->parent->name }}</span>
                                @endif
                            </div>
                            <div class="mt-1 flex items-center gap-2">
                                <span class="inline-flex items-center rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ is_object($setItem->setting_type) ? $setItem->setting_type->value : ($setItem->setting_type ?: 'Location') }}</span>
                                <span class="text-[10px] text-slate-500 dark:text-slate-400">{{ $sceneCount }} {{ Str::plural('scene', $sceneCount) }}</span>
                            </div>
                        </div>
                    </button>
                </div>
                @empty
                <div class="py-8 text-center text-xs text-slate-500">
                    <i class="fa-solid fa-map-location-dot mb-2 text-2xl text-slate-400 dark:text-slate-500"></i>
                    @if ($worldSearch !== '')
                        <p class="font-medium text-slate-700 dark:text-slate-300">No settings match your search.</p>
                        <button type="button" wire:click="resetWorldSearch" class="mt-2 inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white/80 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                            <i class="fa-solid fa-xmark text-[10px]" aria-hidden="true"></i>
                            Clear search
                        </button>
                    @else
                        <p class="font-medium text-slate-700 dark:text-slate-300">No settings recorded yet.</p>
                        <button type="button" wire:click="openNewSettingModal" class="mt-2 inline-flex items-center gap-1 rounded-lg bg-teal-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600">
                            <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i>
                            Create first setting
                        </button>
                    @endif
                </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Right: Location Dossier & Scene Integrations (8 Cols) --}}
    <div class="lg:col-span-8">
        @if ($selectedSetting)
            <div class="surface-card space-y-6 p-5 sm:p-7">
                {{-- Header --}}
                <div class="flex flex-col justify-between gap-4 border-b border-slate-200/80 pb-5 sm:flex-row sm:items-center dark:border-slate-800">
                    <div>
                        <div class="flex items-center gap-3">
                            <h3 class="font-display text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $selectedSetting->name }}</h3>
                            <span class="rounded-full bg-teal-100 px-2.5 py-0.5 text-xs font-semibold text-teal-800 dark:bg-teal-900/50 dark:text-teal-300">{{ is_object($selectedSetting->setting_type) ? $selectedSetting->setting_type->value : ($selectedSetting->setting_type ?: 'Location') }}</span>
                        </div>
                        @if ($selectedSetting->parent)
                            <p class="mt-0.5 text-xs text-slate-400">
                                Parent Region:
                                <strong>{{ $selectedSetting->parent->name }}</strong>
                            </p>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="detachSetting({{ $selectedSetting->id }})" wire:confirm="Unlink {{ $selectedSetting->name }} from this novel? Canonical franchise record will remain preserved." class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                            <i class="fa-solid fa-link-slash text-[10px]"></i>
                            <span>Unlink from Novel</span>
                        </button>
                        <button type="button" wire:click="deleteSetting({{ $selectedSetting->id }})" wire:confirm="Permanently delete {{ $selectedSetting->name }} across the entire franchise?" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-900 dark:text-rose-400 dark:hover:bg-rose-950/40">
                            <i class="fa-solid fa-trash-can text-[10px]"></i>
                            <span>Delete Canon</span>
                        </button>
                    </div>
                </div>

                {{-- Edit Location Form --}}
                <div class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="space-y-1">
                            <x-atoms.label>Setting / Location Name</x-atoms.label>
                            <input type="text" wire:model.defer="settingName" class="field-input text-sm" />
                            @error ('settingName')
                                <p class="text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1">
                            <x-atoms.label>Setting Scale / Type</x-atoms.label>
                            <select wire:model.defer="settingType" class="field-input text-sm">
                                @foreach (App\Enums\SettingType::cases() as $stType)
                                    <option value="{{ $stType->value }}">{{ $stType->value }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1 sm:col-span-2">
                            <x-atoms.label>Parent Location (Hierarchy)</x-atoms.label>
                            <select wire:model.defer="settingParentId" class="field-input text-sm">
                                <option value="">None (Top-Level World / Domain)</option>
                                @foreach ($settings->where('id', '!=', $selectedSetting->id) as $potentialParent)
                                    <option value="{{ $potentialParent->id }}">{{ $potentialParent->name }} ({{ is_object($potentialParent->setting_type) ? $potentialParent->setting_type->value : $potentialParent->setting_type }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <x-atoms.label>Brief Summary</x-atoms.label>
                        <textarea wire:model.defer="settingSummary" rows="2" class="field-input text-sm" placeholder="Atmospheric hook, key visual impression..."></textarea>
                    </div>

                    <div class="space-y-1">
                        <x-atoms.label>Comprehensive Lore & Physical Description</x-atoms.label>
                        <textarea wire:model.defer="settingDescription" rows="5" class="field-input text-sm" placeholder="Geography, architecture, sensory details, hazards, historical legacy..."></textarea>
                    </div>

                    <div class="flex justify-end pt-2">
                        <x-atoms.button type="button" wire:click="updateSetting" variant="primary" icon="fa-floppy-disk">Save Location Details</x-atoms.button>
                    </div>
                </div>

                {{-- Attributes & Lore Factors --}}
                <x-organisms.novels.workspace.world-location-attributes :selected-setting="$selectedSetting" />

                {{-- Connected Manuscript Scenes --}}
                <x-organisms.novels.workspace.world-location-connected-scenes :selected-setting="$selectedSetting" :scenes-grouped-by-setting="$scenesGroupedBySetting" :editor-revision="$editorRevision" />
            </div>
        @else
            <div class="surface-card flex flex-col items-center justify-center p-12 text-center text-slate-500">
                <i class="fa-solid fa-compass mb-3 text-4xl text-slate-300 dark:text-slate-700"></i>
                <h4 class="font-display text-lg font-bold text-slate-700 dark:text-slate-300">No Location Selected</h4>
                <p class="mt-1 max-w-sm text-xs text-slate-400">Select a location on the left to inspect its physical attributes, environmental notes, and assigned scenes.</p>
            </div>
        @endif
    </div>
@else
{{-- ENCYCLOPEDIA CATEGORIES (CULTURES, SPECIES, FACTIONS, RELICS, ARCANUM, ETC.) --}}
@php
                    $currentEntityList = match ($worldCategory) {
                        'cultures' => $cultures,
                        'species' => $species,
                        'languages' => $languages,
                        'religions' => $religions,
                        'organizations' => $organizations,
                        'items' => $items,
                        'technologies' => $technologies,
                        'magic_systems' => $magicSystems,
                        default => collect(),
                    };
                    $categoryTitle = match ($worldCategory) {
                        'cultures' => 'Cultures & Traditions',
                        'species' => 'Species & Lineages',
                        'languages' => 'Languages & Dialects',
                        'religions' => 'Religions & Cosmologies',
                        'organizations' => 'Organizations & Factions',
                        'items' => 'Items & Relics',
                        'technologies' => 'Technologies & Inventions',
                        'magic_systems' => 'Magic Systems & Powers',
                        default => 'World Records',
                    };
                @endphp
<x-organisms.novels.workspace.world-encyclopedia-grid :current-entity-list="$currentEntityList" :category-title="$categoryTitle" :world-category="$worldCategory" :world-search="$worldSearch" />
@endif
@endif

<div wire:key="world-modals-container">
    <x-organisms.novels.workspace.world-modals
        :franchise-settings="$franchiseSettings"
        :settings="$settings"
        :show-attach-setting-modal="$showAttachSettingModal"
        :show-new-setting-modal="$showNewSettingModal"
        :show-new-world-entity-modal="$showNewWorldEntityModal"
    />
</div>

@if ($showWorldElementForm && $editingWorldElementId === null)
    <div id="new-world-element-dialog" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="new-world-element-title" x-data x-trap.inert.noscroll="true" @keydown.escape.window="$wire.set('showWorldElementForm', false)">
        <div class="surface-panel max-h-[85vh] w-full max-w-2xl space-y-4 overflow-y-auto p-5 sm:p-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                <h3 id="new-world-element-title" class="font-display text-lg font-bold text-slate-900 dark:text-slate-100">New chart element</h3>
                <button type="button" wire:click="$set('showWorldElementForm', false)" aria-label="Close new chart element modal" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                    <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                </button>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="world-element-category" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Chart category</label>
                    <select id="world-element-category" wire:model="worldElementCategoryId" class="field-input text-sm">
                        <option value="">Choose a prompt</option>
                        @foreach ($worldbuildingCategories as $category)
                            <option value="{{ $category->id }}">{{ ucfirst($category->pillar) }} — {{ $category->label }}</option>
                        @endforeach
                    </select>
                    @error ('worldElementCategoryId')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="world-element-name" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Element name</label>
                    <input id="world-element-name" type="text" wire:model="worldElementName" class="field-input text-sm" maxlength="255" />
                    @error ('worldElementName')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="world-element-description" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Notes and details</label>
                    <textarea id="world-element-description" wire:model="worldElementDescription" rows="3" class="field-input text-sm"></textarea>
                </div>
                <div class="flex flex-wrap justify-end gap-2 sm:col-span-2">
                    <x-atoms.button type="button" wire:click="$set('showWorldElementForm', false)" variant="secondary">Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="saveWorldElement" wire:loading.attr="disabled" wire:target="saveWorldElement" variant="primary" icon="fa-floppy-disk">Save Element</x-atoms.button>
                </div>
            </div>
        </div>
    </div>
@endif
</div>
