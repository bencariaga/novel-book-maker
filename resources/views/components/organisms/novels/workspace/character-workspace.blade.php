@props([
    'franchiseCharacters',
    'characters',
    'characterPovSceneCounts',
    'selectedCharacterId',
    'selectedCharacter',
    'characterSubTab',
    'characterPovScenes',
    'novel',
    'editorRevision' => 0,
    'characterSignificanceFilter' => 'all',
    'characterSearch' => '',
])

        <div class="space-y-6">
            {{-- Header Actions --}}
            <div class="surface-card flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300">
                            <i class="fa-solid fa-users text-sm"></i>
                        </span>
                        <h2 class="font-display text-2xl font-bold">Character Development Workspace</h2>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Develop multidimensional characters, track behavioral motivations, map narrative arcs, and
                        monitor POV scenes.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($franchiseCharacters->isNotEmpty())
                        <x-atoms.button
                            type="button"
                            wire:click="$set('showAttachCharacterModal', true)"
                            variant="secondary"
                            icon="fa-link"
                        >
                            Link Franchise Character
                        </x-atoms.button>
                    @endif

                    <x-atoms.button
                        type="button"
                        wire:click="$set('showNewCharacterModal', true)"
                        variant="primary"
                        icon="fa-plus"
                    >
                        New Character
                    </x-atoms.button>
                </div>
            </div>

            {{-- Main Split View: Roster (Left) vs Character Dossier (Right) --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                {{-- Left: Character Roster & Filters (4 Cols) --}}
                <div class="space-y-4 lg:col-span-4">
                    <div class="surface-card space-y-3 p-4">
                        {{-- Search & Significance Filter --}}
                        <div class="space-y-2">
                            <div class="relative">
                                <i class="fa-solid fa-magnifying-glass absolute top-2.5 left-3 text-xs text-slate-400"></i>
                                <input
                                    type="text"
                                    wire:model.live.debounce.300ms="characterSearch"
                                    placeholder="Filter cast by name..."
                                    class="field-input pl-8 text-xs"
                                />
                            </div>

                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Significance:</span>
                                <select wire:model.live="characterSignificanceFilter" class="field-input py-1 text-xs">
                                    <option value="all">All Roles</option>
                                    <option value="Main">Main Cast</option>
                                    <option value="Supporting">Supporting</option>
                                    <option value="Minor">Minor</option>
                                    <option value="Background">Background</option>
                                </select>

                                @if ($characterSignificanceFilter !== 'all' || $characterSearch !== '')
                                    <button
                                        type="button"
                                        wire:click="resetCharacterFilters"
                                        class="rounded-lg border border-slate-200 bg-white/80 px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-800 dark:bg-slate-900/80 dark:text-slate-300 dark:hover:bg-slate-800"
                                        title="Reset character filters and search"
                                        aria-label="Reset character filters and search"
                                    >
                                        <i class="fa-solid fa-xmark mr-1 text-[10px]" aria-hidden="true"></i>Reset
                                    </button>
                                @endif
                            </div>
                        </div>

                        {{-- Character List --}}
                        <div
                            class="max-h-[650px] divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800"
                            role="list"
                            aria-label="Character roster"
                        >
                            @forelse ($characters as $charItem)
                                @php
                                    $isSelected = $selectedCharacterId === $charItem->id;
                                    $povCount = $characterPovSceneCounts->get($charItem->id, 0);
                                @endphp
                                <button
                                    type="button"
                                    wire:click="selectCharacter({{ $charItem->id }})"
                                    role="listitem"
                                    @if ($isSelected) aria-current="true" @endif
                                    aria-label="Select character {{ $charItem->name }}"
                                    class="w-full text-left p-3 rounded-xl my-1 flex items-start justify-between gap-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 {{ $isSelected ? 'bg-teal-50/80 border border-teal-200 dark:bg-teal-950/40 dark:border-teal-800' : 'hover:bg-slate-50 dark:hover:bg-slate-900/60' }}"
                                >
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5">
                                            <h4 class="truncate text-sm font-bold text-slate-900 dark:text-slate-100">
                                                {{ $charItem->name }}
                                            </h4>
                                            @if ($charItem->alias)
                                                <span class="truncate text-[11px] text-slate-500 dark:text-slate-400">"{{ $charItem->alias }}"</span>
                                            @endif
                                        </div>
                                        <div class="mt-1 flex items-center gap-2">
                                            <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $charItem->pivot->significance === 'Main' ? 'bg-teal-100 text-teal-800 dark:bg-teal-900/60 dark:text-teal-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                                {{ $charItem->pivot->role ?: 'Cast Member' }}
                                            </span>
                                            <span class="text-[10px] text-slate-500 dark:text-slate-400">
                                                {{ $povCount }} POV {{ Str::plural('scene', $povCount) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <span class="inline-flex h-2 w-2 rounded-full {{ $charItem->status === 'active' || $charItem->status?->value === 'active' ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    </div>
                                </button>
                            @empty
                                <div class="py-8 text-center text-xs text-slate-500">
                                    <i class="fa-solid fa-user-slash mb-2 text-2xl text-slate-400 dark:text-slate-500"></i>
                                    @if ($characterSignificanceFilter !== 'all' || $characterSearch !== '')
                                        <p class="font-medium text-slate-700 dark:text-slate-300">No characters match your current filter.</p>
                                        <button
                                            type="button"
                                            wire:click="resetCharacterFilters"
                                            class="mt-2 inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white/80 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                                        >
                                            <i class="fa-solid fa-xmark text-[10px]" aria-hidden="true"></i>
                                            Reset character filters
                                        </button>
                                    @else
                                        <p class="font-medium text-slate-700 dark:text-slate-300">No characters created yet.</p>
                                        <button
                                            type="button"
                                            wire:click="$set('showNewCharacterModal', true)"
                                            class="mt-2 inline-flex items-center gap-1 rounded-lg bg-teal-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600"
                                        >
                                            <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i>
                                            Create first character
                                        </button>
                                    @endif
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Right: Comprehensive Character Dossier (8 Cols) --}}
                <div class="lg:col-span-8">
                    @if ($selectedCharacter)
                        <div class="surface-card space-y-6 p-5 sm:p-7">
                            {{-- Header & Sub-tab navigation --}}
                            <div class="flex flex-col justify-between gap-4 border-b border-slate-200/80 pb-5 sm:flex-row sm:items-center dark:border-slate-800">
                                <div>
                                    <div class="flex items-center gap-3">
                                        <h3 class="font-display text-2xl font-bold text-slate-900 dark:text-slate-100">
                                            {{ $selectedCharacter->name }}
                                        </h3>
                                        <span class="rounded-full bg-teal-100 px-2.5 py-0.5 text-xs font-semibold text-teal-800 dark:bg-teal-900/50 dark:text-teal-300">
                                            {{ $selectedCharacter->pivot->role }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-400">
                                        Significance:
                                        <strong>{{ $selectedCharacter->pivot->significance }}</strong> &bull; Status:
                                        <span class="capitalize">{{ is_object($selectedCharacter->status) ? $selectedCharacter->status->value : $selectedCharacter->status }}</span>
                                    </p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <a
                                        href="{{ route('characters.show', $selectedCharacter) }}"
                                        target="_blank"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600  hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                        title="Open full franchise character profile"
                                    >
                                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                        <span>Full Profile</span>
                                    </a>

                                    <button
                                        type="button"
                                        wire:click="detachCharacter({{ $selectedCharacter->id }})"
                                        wire:confirm="Remove {{ $selectedCharacter->name }} from this novel? The franchise character profile will remain preserved."
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-600  hover:bg-rose-50 dark:border-rose-900 dark:text-rose-400 dark:hover:bg-rose-950/40"
                                    >
                                        <i class="fa-solid fa-user-minus text-[10px]"></i>
                                        <span>Remove from Novel</span>
                                    </button>
                                </div>
                            </div>

                            {{-- Sub-tab Bar --}}
                            <div
                                class="flex flex-wrap items-center gap-1.5 border-b border-slate-200/80 pb-3 dark:border-slate-800"
                                role="tablist"
                                aria-label="Character dossier sections"
                            >
                                @php
                                    $cTabs = [
                                        ['id' => 'identity', 'label' => 'Identity & Bio', 'icon' => 'fa-id-badge'],
                                        ['id' => 'personality', 'label' => 'Personality', 'icon' => 'fa-masks-theater'],
                                        ['id' => 'motivations', 'label' => 'Internal Motivations', 'icon' => 'fa-bullseye'],
                                        ['id' => 'arcs', 'label' => 'Character Arcs', 'icon' => 'fa-route'],
                                        ['id' => 'relationships', 'label' => 'Relationships', 'icon' => 'fa-heart-circle-bolt'],
                                        ['id' => 'appearances', 'label' => 'Scene POV & Log', 'icon' => 'fa-clapperboard'],
                                    ];
                                @endphp
                                @foreach ($cTabs as $ct)
                                    @php $isTabActive = $characterSubTab === $ct['id']; @endphp
                                    <button
                                        type="button"
                                        role="tab"
                                        id="character-tab-{{ $ct['id'] }}"
                                        aria-controls="character-tabpanel-{{ $ct['id'] }}"
                                        aria-selected="{{ $isTabActive ? 'true' : 'false' }}"
                                        tabindex="{{ $isTabActive ? '0' : '-1' }}"
                                        wire:click="setCharacterSubTab('{{ $ct['id'] }}')"
                                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 {{ $isTabActive ? 'bg-teal-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}"
                                    >
                                        <i class="fa-solid {{ $ct['icon'] }} text-[11px]" aria-hidden="true"></i>
                                        <span>{{ $ct['label'] }}</span>
                                    </button>
                                @endforeach
                            </div>

                            {{-- SUB-TAB 1: IDENTITY & BIO --}}
                            @if ($characterSubTab === 'identity')
                                <div id="character-tabpanel-identity" role="tabpanel" aria-labelledby="character-tab-identity">
                                    <x-organisms.novels.workspace.character-identity-bio />
                                </div>
                            @endif

                            {{-- SUB-TAB 2: PERSONALITY --}}
                            @if ($characterSubTab === 'personality')
                                <div id="character-tabpanel-personality" role="tabpanel" aria-labelledby="character-tab-personality">
                                    <x-organisms.novels.workspace.character-personality
                                        :selected-character="$selectedCharacter"
                                    />
                                </div>
                            @endif

                            {{-- SUB-TAB 3: INTERNAL MOTIVATIONS --}}
                            @if ($characterSubTab === 'motivations')
                                <div id="character-tabpanel-motivations" role="tabpanel" aria-labelledby="character-tab-motivations">
                                    <x-organisms.novels.workspace.character-internal-motivations
                                        :selected-character="$selectedCharacter"
                                    />
                                </div>
                            @endif

                            {{-- SUB-TAB 4: CHARACTER ARCS --}}
                            @if ($characterSubTab === 'arcs')
                                <div id="character-tabpanel-arcs" role="tabpanel" aria-labelledby="character-tab-arcs">
                                    <x-organisms.novels.workspace.character-arcs :selected-character="$selectedCharacter" />
                                </div>
                            @endif

                            {{-- SUB-TAB 5: RELATIONSHIPS --}}
                            @if ($characterSubTab === 'relationships')
                                <div id="character-tabpanel-relationships" role="tabpanel" aria-labelledby="character-tab-relationships">
                                    <x-organisms.novels.workspace.character-relationships
                                        :related-characters="$novel->characters"
                                        :selected-character="$selectedCharacter"
                                    />
                                </div>
                            @endif

                            {{-- SUB-TAB 6: SCENE POV & LOG --}}
                            @if ($characterSubTab === 'appearances')
                                <div id="character-tabpanel-appearances" role="tabpanel" aria-labelledby="character-tab-appearances">
                                    <x-organisms.novels.workspace.character-scene-pov-log
                                        :selected-character="$selectedCharacter"
                                        :character-pov-scenes="$characterPovScenes"
                                        :editor-revision="$editorRevision"
                                    />
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="surface-card flex flex-col items-center justify-center p-12 text-center text-slate-500">
                            <i class="fa-solid fa-address-card mb-3 text-4xl text-slate-300 dark:text-slate-700"></i>
                            <h4 class="font-display text-lg font-bold text-slate-700 dark:text-slate-300">
                                No Character Selected
                            </h4>
                            <p class="mt-1 max-w-sm text-xs text-slate-400">
                                Select a cast member from the roster on the left, or create a new character to develop
                                their personality, internal motivations, and narrative arc.
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    
