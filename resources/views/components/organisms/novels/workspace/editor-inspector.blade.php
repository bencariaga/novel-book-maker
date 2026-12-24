@props ([
    'selectedSceneId',
    'selectedChapterId',
    'editorStatus',
    'editorImportance',
    'editorPovCharacterId',
    'editorCharacterIds',
    'editorSettingId',
    'editorEventId',
    'characters',
    'settings',
    'franchiseEvents',
    'storylines',
    'saveStatus' => 'saved',
    'saveNotification' => '',
])

<aside id="scene-inspector-panel" x-show="rightInspectorOpen" x-cloak class="self-start lg:sticky lg:top-4">
    <div class="surface-card overflow-hidden">
        <header class="flex items-center justify-between gap-3 border-b border-slate-200/80 bg-gradient-to-b from-slate-50/80 to-white/70 px-4 py-4 sm:px-5 dark:border-slate-800 dark:from-slate-900/70 dark:to-slate-900/30">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-teal-200/80 bg-teal-50 text-teal-700 dark:border-teal-900 dark:bg-teal-950/60 dark:text-teal-300">
                    <i class="fa-solid fa-sliders text-sm" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="font-display text-lg font-bold tracking-tight text-slate-900 dark:text-slate-100">Scene Inspector</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $selectedSceneId ? 'Scene details & narrative metadata' : 'Chapter details' }}</p>
                </div>
            </div>
            <span class="inline-flex shrink-0 items-center gap-2 rounded-full border border-teal-200 bg-teal-50 px-3 py-1.5 text-[10px] font-bold tracking-wider text-teal-800 uppercase dark:border-teal-900 dark:bg-teal-950/60 dark:text-teal-200">
                <span class="h-1.5 w-1.5 rounded-full bg-teal-600 dark:bg-teal-400" aria-hidden="true"></span>
                {{ ucfirst($editorStatus) }}
            </span>
        </header>

        <div class="max-h-[calc(100vh-10rem)] space-y-6 overflow-y-auto p-4 sm:p-5">
            @php
                $metadataFields = [
                    [
                        'label' => 'Status',
                        'model' => 'editorStatus',
                        'selected' => $editorStatus,
                        'options' => [
                            ['value' => 'idea', 'label' => 'Idea'],
                            ['value' => 'outline', 'label' => 'Outline'],
                            ['value' => 'draft', 'label' => 'Draft'],
                            ['value' => 'revised', 'label' => 'Revised'],
                            ['value' => 'finished', 'label' => 'Finished'],
                        ],
                    ],
                    [
                        'label' => 'Importance',
                        'model' => 'editorImportance',
                        'selected' => $editorImportance,
                        'options' => [
                            ['value' => '1', 'label' => '1 - Minor'],
                            ['value' => '2', 'label' => '2 - Supporting'],
                            ['value' => '3', 'label' => '3 - Standard'],
                            ['value' => '4', 'label' => '4 - Crucial'],
                            ['value' => '5', 'label' => '5 - Climax'],
                        ],
                    ],
                    [
                        'label' => 'POV Character',
                        'model' => 'editorPovCharacterId',
                        'selected' => $editorPovCharacterId,
                        'options' => $characters->map(fn ($character) => ['value' => (string) $character->id, 'label' => $character->name])->prepend(['value' => null, 'label' => 'No POV Assigned'])->all(),
                    ],
                    [
                        'label' => 'Setting / Location',
                        'model' => 'editorSettingId',
                        'selected' => $editorSettingId,
                        'options' => $settings->map(fn ($setting) => ['value' => (string) $setting->id, 'label' => $setting->name])->prepend(['value' => null, 'label' => 'No Location Assigned'])->all(),
                    ],
                    [
                        'label' => 'Linked Timeline Event',
                        'model' => 'editorEventId',
                        'selected' => $editorEventId,
                        'options' => $franchiseEvents->map(fn ($event) => ['value' => (string) $event->id, 'label' => $event->title])->prepend(['value' => null, 'label' => 'No Event Linked'])->all(),
                    ],
                ];
            @endphp

            <section aria-label="Scene metadata" class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($metadataFields as $field)
                    <x-atoms.select-menu :label="$field['label']" :model="$field['model']" :selected="$field['selected']" :options="$field['options']" />
                @endforeach
                <div>
                    <x-atoms.label for="scene-target-word-count" class="mb-1 text-[11px] font-semibold tracking-[0.07em] text-slate-500 uppercase dark:text-slate-400">Target Word Count</x-atoms.label>
                    <div class="relative">
                        <input id="scene-target-word-count" type="number" min="0" max="1000000" step="50" wire:model.live.debounce.500ms="editorTargetWords" placeholder="e.g. 1500" class="field-input h-11 min-h-11 w-full pr-14 text-sm" />
                        <span class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-[14px] text-slate-400">words</span>
                    </div>
                    @error ('editorTargetWords')
                        <p class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </section>

            @if ($selectedSceneId)
                <section aria-label="Characters appearing in scene" class="space-y-2.5">
                    <div>
                        <h3 class="text-[11px] font-semibold tracking-[0.07em] text-slate-600 uppercase dark:text-slate-300">Characters Appearing</h3>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">Record everyone present. The POV character is included automatically.</p>
                    </div>
                    <div class="grid max-h-44 grid-cols-1 gap-1 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/70 p-2 sm:grid-cols-2 dark:border-slate-800 dark:bg-slate-900/50">
                        @forelse ($characters as $character)
                            @php
                                $isPovCharacter = (int) $editorPovCharacterId === $character->id;
                                $isSelectedCharacter = $isPovCharacter || in_array($character->id, array_map('intval', $editorCharacterIds), true);
                            @endphp
                            <label class="flex min-w-0 cursor-pointer items-center gap-2 rounded-lg px-2.5 py-2 text-sm text-slate-700 transition-colors focus-within:ring-2 focus-within:ring-teal-600 hover:bg-white dark:text-slate-200 dark:hover:bg-slate-800">
                                <input type="checkbox" wire:model.live="editorCharacterIds" value="{{ $character->id }}" @checked ($isSelectedCharacter) @disabled ($isPovCharacter) aria-label="Mark {{ $character->name }} as appearing in this scene" class="rounded border-slate-300 text-teal-700 focus:ring-teal-600 disabled:opacity-70 dark:border-slate-600" />
                                <span class="min-w-0 flex-1 truncate">{{ $character->name }}</span>
                                @if ($isPovCharacter)
                                    <span class="shrink-0 rounded-full bg-teal-100 px-2 py-0.5 text-[9px] font-bold tracking-wide text-teal-800 uppercase dark:bg-teal-950 dark:text-teal-200">POV</span>
                                @endif
                            </label>
                        @empty
                            <p class="col-span-full px-2 py-3 text-xs text-slate-500 dark:text-slate-400">Add characters to this novel to track scene appearances.</p>
                        @endforelse
                    </div>
                    @error ('editorCharacterIds')
                        <p class="text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                    @enderror
                    @error ('editorCharacterIds.*')
                        <p class="text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                    @enderror
                </section>
            @endif

            <section aria-label="Storylines and plots" class="space-y-2.5">
                <h3 class="text-[11px] font-semibold tracking-[0.07em] text-slate-600 uppercase dark:text-slate-300">Storylines & Plots</h3>
                <div class="flex max-h-40 min-h-11 flex-wrap items-center gap-2 overflow-y-auto rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-2.5 dark:border-slate-700 dark:bg-slate-900/50">
                    @forelse ($storylines as $storyline)
                        <label class="inline-flex max-w-full cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs font-medium text-slate-700 focus-within:ring-2 focus-within:ring-teal-600 hover:border-teal-300 hover:bg-teal-50/60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-teal-800 dark:hover:bg-teal-950/50">
                            <input type="checkbox" wire:model.live="editorStorylineIds" value="{{ $storyline->id }}" aria-label="Include storyline {{ $storyline->title }} in this scene" class="rounded border-slate-300 text-teal-700 focus:ring-teal-600 dark:border-slate-600" />
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $storyline->colorForDisplay() }}" aria-hidden="true"></span>
                            <span class="truncate">{{ $storyline->title }}</span>
                        </label>
                    @empty
                        <p class="px-1 text-sm text-slate-500 dark:text-slate-400">No storylines yet.</p>
                    @endforelse
                    <button type="button" wire:click="$set('showNewStorylineModal', true)" class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-teal-700 transition-colors hover:border-teal-300 hover:bg-teal-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 dark:border-slate-700 dark:bg-slate-900 dark:text-teal-300 dark:hover:border-teal-800 dark:hover:bg-teal-950/50">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        Add storyline
                    </button>
                </div>
            </section>

            <section aria-label="Scene writing notes" class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="space-y-2">
                    <x-atoms.label for="scene-summary" class="text-[11px] font-semibold tracking-[0.07em] text-slate-600 uppercase dark:text-slate-300">Summary / Logline</x-atoms.label>
                    <textarea id="scene-summary" wire:model.live.debounce.500ms="editorSummary" rows="4" placeholder="What happens in this scene..." class="field-input min-h-28 resize-y text-sm leading-relaxed"></textarea>
                    @error ('editorSummary')
                        <p class="text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-2">
                    <x-atoms.label for="scene-notes" class="text-[11px] font-semibold tracking-[0.07em] text-slate-600 uppercase dark:text-slate-300">Notes & Reminders</x-atoms.label>
                    <textarea id="scene-notes" wire:model.live.debounce.500ms="editorNotes" rows="4" placeholder="Continuity reminders, revisions..." class="field-input min-h-28 resize-y text-sm leading-relaxed"></textarea>
                    @error ('editorNotes')
                        <p class="text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </section>
        </div>

        <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200/80 bg-slate-50/60 px-4 py-3 sm:px-5 dark:border-slate-800 dark:bg-slate-900/30">
            @if ($selectedSceneId)
                <button type="button" wire:click="deleteSelectedScene({{ $selectedSceneId }})" wire:confirm="Are you sure you want to delete this scene?" class="inline-flex min-h-9 items-center gap-2 rounded-lg px-2 text-xs font-semibold text-rose-600 transition-colors hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600 dark:text-rose-400 dark:hover:bg-rose-950/40">
                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                    Delete this scene
                </button>
            @elseif ($selectedChapterId)
                <button type="button" wire:click="deleteSelectedChapter({{ $selectedChapterId }})" wire:confirm="Delete this chapter and all associated scenes?" class="inline-flex min-h-9 items-center gap-2 rounded-lg px-2 text-xs font-semibold text-rose-600 transition-colors hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600 dark:text-rose-400 dark:hover:bg-rose-950/40">
                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                    Delete this chapter
                </button>
            @else
                <span></span>
            @endif

            <span role="status" aria-live="polite" class="inline-flex items-center gap-1.5 text-xs {{ $saveStatus === 'error' ? 'text-rose-600 dark:text-rose-400' : 'text-slate-500 dark:text-slate-400' }}">
                @if ($saveStatus === 'saving')
                    <i class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                    Saving changes...
                @elseif ($saveStatus === 'unsaved')
                    <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    Unsaved changes
                @elseif ($saveStatus === 'error')
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    {{ $saveNotification ?: 'Unable to save changes.' }}
                @else
                    <i class="fa-regular fa-circle-check text-teal-600 dark:text-teal-400" aria-hidden="true"></i>
                    {{ $saveNotification ?: 'All changes saved' }}
                @endif
            </span>
        </footer>
    </div>
</aside>
