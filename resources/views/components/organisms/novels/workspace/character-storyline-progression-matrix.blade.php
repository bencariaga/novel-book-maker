@props ([
    'characters',
    'storylines',
    'matrixData',
    'matrixSceneResults',
    'matrixSceneSearch',
    'matrixCharacterId',
    'matrixStorylineId',
    'editorRevision',
])

<div class="space-y-6">
    <div class="surface-card flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300">
                    <i class="fa-solid fa-table-cells text-sm"></i>
                </span>
                <h2 class="font-display text-2xl font-bold">Character–Storyline Progression Matrix</h2>
            </div>
            <p class="mt-1 text-xs text-slate-500">Cross-sectional overview mapping character appearances across parallel narrative storylines.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-atoms.button type="button" wire:click="$set('activeTab', 'characters')" variant="secondary" icon="fa-users">Manage Characters</x-atoms.button>
            <x-atoms.button type="button" wire:click="$set('activeTab', 'storylines')" variant="secondary" icon="fa-diagram-project">Manage Storylines</x-atoms.button>
        </div>
    </div>
    @if ($matrixCharacterId && $matrixStorylineId)
        @php
            $matrixCharacter = $characters->firstWhere('id', $matrixCharacterId);
            $matrixStoryline = $storylines->firstWhere('id', $matrixStorylineId);
        @endphp
        <div class="surface-card p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100">Manage Scene Appearances</h3>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        {{ $matrixCharacter?->name ?? 'Character' }} in {{ $matrixStoryline?->title ?? 'Storyline' }}
                    </p>
                </div>
                <button type="button" wire:click="closeMatrixInspector" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300">Close</button>
            </div>

            <div class="mt-4">
                <label for="matrix-scene-search" class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Search scenes</label>
                <x-molecules.search-input id="matrix-scene-search" wire-model="matrixSceneSearch" placeholder="Search chapter or scene title..." :show-shortcut="false" wrapper-class="relative w-full max-w-lg" />
            </div>

            @if ($matrixSceneSearch !== '')
                <div class="mt-4 space-y-2">
                    @forelse ($matrixSceneResults as $scene)
                        @php
                            $characterAttached = $scene->characters->contains('id', $matrixCharacterId);
                            $storylineAttached = $scene->storylines->contains('id', $matrixStorylineId);
                            $isAssociated = $storylineAttached
                                && ($characterAttached || $scene->pov_character_id === $matrixCharacterId);
                        @endphp
                        <div class="flex flex-col gap-3 rounded-xl border border-slate-200 p-3 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                            <div>
                                <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $scene->title ?: 'Untitled Scene' }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $scene->chapter->title ?? 'Unknown Chapter' }}</p>
                                @if ($storylineAttached)
                                    <span class="mt-1 inline-flex text-[10px] font-semibold text-teal-700 dark:text-teal-300">In selected storyline</span>
                                @endif
                            </div>
                            @if ($isAssociated)
                                <button type="button" wire:click="detachMatrixScene({{ $scene->id }})" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 dark:border-rose-900/60 dark:text-rose-400">Remove appearance</button>
                            @else
                                <button type="button" wire:click="associateMatrixScene({{ $scene->id }})" class="rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-semibold text-white dark:bg-teal-600">Add appearance</button>
                            @endif
                        </div>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 p-5 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">No scenes matched “{{ $matrixSceneSearch }}”.</p>
                    @endforelse
                </div>
            @else
                <p class="mt-4 text-sm text-slate-500 dark:text-slate-400">Enter a scene or chapter title to search within this novel.</p>
            @endif
        </div>
    @endif

    @if ($characters->isNotEmpty() && $storylines->isNotEmpty())
        <div class="surface-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/80 text-xs font-bold text-slate-700 dark:border-slate-800 dark:bg-slate-900/80 dark:text-slate-300">
                            <th class="w-64 border-r border-slate-200 p-4 dark:border-slate-800">Character / Role</th>
                            @foreach ($storylines as $slHeader)
                                <th class="min-w-[220px] border-r border-slate-200 p-4 dark:border-slate-800">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $slHeader->colorForDisplay() }}"></span>
                                        <span class="truncate">{{ $slHeader->title }}</span>
                                    </div>
                                    <span class="text-[10px] font-normal text-slate-400">{{ $slHeader->scenes_count }} scenes in storyline</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs dark:divide-slate-800">
                        @foreach ($matrixData as $mRow)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-900/40">
                                {{-- Character Column --}}
                                <td class="border-r border-slate-200 bg-slate-50/30 p-4 align-top dark:border-slate-800 dark:bg-slate-900/20">
                                    <div class="space-y-1">
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ $mRow['character']->name }}</span>
                                            <button type="button" wire:click="selectCharacter({{ $mRow['character']->id }})" class="text-[11px] text-teal-600 hover:text-teal-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600" title="Inspect Character" aria-label="Inspect character {{ $mRow['character']->name }}">
                                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        <p class="text-[11px] font-medium text-teal-700 dark:text-teal-400">{{ $mRow['character']->pivot->role ?: 'Cast Member' }}</p>
                                        <span class="inline-flex rounded bg-slate-100 px-1.5 py-0.5 text-[9px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-400">{{ $mRow['character']->pivot->significance }}</span>

                                        @if ($mRow['character']->arcs->isNotEmpty())
                                            <div class="mt-2 border-t border-slate-200/60 pt-2 dark:border-slate-800">
                                                <span class="text-[10px] font-bold text-slate-400">Arc Stage:</span>
                                                <p class="text-[11px] text-slate-600 italic dark:text-slate-300">{{ $mRow['character']->arcs->last()->stage }}: {{ $mRow['character']->arcs->last()->title }}</p>
                                            </div>
                                        @endif
                                    </div>
                                </td>

                                {{-- Storyline Intersection Cells --}}
                                @foreach ($storylines as $slCol)
                                    @php
                                        $cell = $mRow['storylines'][$slCol->id] ?? null;
                                        $appearanceScenes = $cell ? $cell['scenes'] : collect();
                                    @endphp
                                    <td class="border-r border-slate-200 p-4 align-top dark:border-slate-800">
                                        @if ($appearanceScenes->isNotEmpty())
                                            <div class="space-y-2">
                                                <div class="flex items-center gap-1.5 text-[11px] font-bold text-emerald-600 dark:text-emerald-400">
                                                    <i class="fa-solid fa-circle-check text-[10px]"></i>
                                                    <span>{{ $appearanceScenes->count() }} {{ Str::plural('scene appearance', $appearanceScenes->count()) }}</span>
                                                    <button type="button" wire:click="openMatrixInspector({{ $mRow['character']->id }}, {{ $slCol->id }})" class="ml-auto text-slate-500 hover:text-teal-600" title="Inspect and manage scene appearances" aria-label="Inspect scene appearances for {{ $mRow['character']->name }} in {{ $slCol->title }}">
                                                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                                    </button>
                                                </div>

                                                <div class="space-y-1">
                                                    @foreach ($appearanceScenes as $sc)
                                                        <button type="button" wire:click="selectScene({{ $sc->id }}, {{ $editorRevision }})" aria-label="Open scene {{ $sc->title ?: 'Untitled Scene' }} in editor" class="w-full rounded bg-slate-100 px-2 py-1 text-left text-[11px] hover:bg-teal-100 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 dark:bg-slate-800 dark:hover:bg-teal-950/60">
                                                            <p class="truncate font-medium text-slate-800 dark:text-slate-200">{{ $sc->title ?: 'Untitled Scene' }}</p>
                                                            <p class="text-[9px] text-slate-400">{{ $sc->chapter->title ?? '' }}</p>
                                                        </button>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @else
                                            <div class="flex items-center justify-between gap-2 text-[11px] text-slate-400 italic dark:text-slate-600">
                                                <span>No scene appearances</span>
                                                <button type="button" wire:click="openMatrixInspector({{ $mRow['character']->id }}, {{ $slCol->id }})" class="text-slate-500 hover:text-teal-600" title="Add scene appearance" aria-label="Add scene appearance for {{ $mRow['character']->name }} in {{ $slCol->title }}">
                                                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="surface-card p-12 text-center text-slate-500">
            <i class="fa-solid fa-table-cells mb-3 text-4xl text-slate-300 dark:text-slate-700"></i>
            <h4 class="font-display text-lg font-bold text-slate-700 dark:text-slate-300">Matrix Requires Both Characters and Storylines</h4>
            <p class="mx-auto mt-1 max-w-sm text-xs text-slate-400">Add characters and storylines to this novel to generate a live progression matrix mapping character arcs against parallel plot threads.</p>
        </div>
    @endif
</div>
