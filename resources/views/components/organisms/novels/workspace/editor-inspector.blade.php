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
])

<aside id="scene-inspector-panel" x-show="rightInspectorOpen" x-cloak class="self-start lg:sticky lg:top-4">
    <div class="surface-card overflow-hidden">
        <header class="flex items-center justify-between border-b border-slate-200/80 bg-slate-50/70 px-4 py-3 dark:border-slate-800 dark:bg-slate-900/40">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg border border-teal-200 bg-teal-50 text-teal-700 dark:border-teal-900 dark:bg-teal-950/60 dark:text-teal-300">
                    <i class="fa-solid fa-sliders text-xs" aria-hidden="true"></i>
                </span>
                <div>
                    <h2 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">Scene Inspector</h2>
                    <p class="text-[10px] font-medium text-slate-500 dark:text-slate-400">{{ $selectedSceneId ? 'Scene details' : 'Chapter details' }}</p>
                </div>
            </div>
            <span class="chip text-[9px]">{{ ucfirst($editorStatus) }}</span>
        </header>

        <div class="max-h-[calc(100vh-10rem)] space-y-4 overflow-y-auto p-3">
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-3">
                <x-atoms.select-menu
                    label="Status"
                    model="editorStatus"
                    :selected="$editorStatus"
                    :options="[
                        ['value' => 'idea', 'label' => 'Idea'],
                        ['value' => 'outline', 'label' => 'Outline'],
                        ['value' => 'draft', 'label' => 'Draft'],
                        ['value' => 'revised', 'label' => 'Revised'],
                        ['value' => 'finished', 'label' => 'Finished'],
                    ]"
                />
                <x-atoms.select-menu
                    label="Importance"
                    model="editorImportance"
                    :selected="$editorImportance"
                    :options="[
                        ['value' => '1', 'label' => '1 - Minor'],
                        ['value' => '2', 'label' => '2 - Supporting'],
                        ['value' => '3', 'label' => '3 - Standard'],
                        ['value' => '4', 'label' => '4 - Crucial'],
                        ['value' => '5', 'label' => '5 - Climax'],
                    ]"
                />
                <x-atoms.select-menu label="POV Character" model="editorPovCharacterId" :selected="$editorPovCharacterId" :options="$characters->map(fn ($character) => ['value' => (string) $character->id, 'label' => $character->name])->prepend(['value' => null, 'label' => 'No POV Assigned'])->all()" />
                <x-atoms.select-menu label="Setting / Location" model="editorSettingId" :selected="$editorSettingId" :options="$settings->map(fn ($setting) => ['value' => (string) $setting->id, 'label' => $setting->name])->prepend(['value' => null, 'label' => 'No Location Assigned'])->all()" />
                <x-atoms.select-menu label="Linked Timeline Event" model="editorEventId" :selected="$editorEventId" :options="$franchiseEvents->map(fn ($event) => ['value' => (string) $event->id, 'label' => $event->title])->prepend(['value' => null, 'label' => 'No Event Linked'])->all()" />
                <div>
                    <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Target Word Count</x-atoms.label>
                    <input type="number" wire:model.live.debounce.500ms="editorTargetWords" placeholder="e.g. 1500" class="field-input px-1.5 py-2 text-xs" />
                    @error ('editorTargetWords')
                        <p class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if ($selectedSceneId)
                <div>
                    <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Characters Appearing</x-atoms.label>
                    <p class="mb-2 text-[10px] text-slate-500 dark:text-slate-400">Track the cast present in this scene. The selected POV character is included automatically.</p>
                    <div class="grid max-h-32 grid-cols-1 gap-1 overflow-y-auto sm:grid-cols-2">
                        @forelse ($characters as $character)
                            @php($isPovCharacter = $editorPovCharacterId === $character->id)
                            <label class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-xs text-slate-700 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-900">
                                <input
                                    type="checkbox"
                                    wire:model.live="editorCharacterIds"
                                    value="{{ $character->id }}"
                                    @checked($isPovCharacter || in_array($character->id, $editorCharacterIds))
                                    @disabled($isPovCharacter)
                                    class="rounded text-teal-600 focus:ring-teal-500"
                                />
                                <span class="truncate">{{ $character->name }}</span>
                                @if ($isPovCharacter)
                                    <span class="ml-auto shrink-0 text-[9px] font-semibold text-teal-700 dark:text-teal-300">POV</span>
                                @endif
                            </label>
                        @empty
                            <p class="text-xs text-slate-400">Add characters to this novel to track scene appearances.</p>
                        @endforelse
                    </div>
                    @error ('editorCharacterIds')
                        <p class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                    @enderror
                    @error ('editorCharacterIds.*')
                        <p class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div>
                <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Storylines & Plots</x-atoms.label>
                <div class="max-h-36 space-y-1.5 overflow-y-auto pr-1">
                    @forelse ($storylines as $sl)
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                            <input type="checkbox" wire:model.live="editorStorylineIds" value="{{ $sl->id }}" class="rounded text-teal-600 focus:ring-teal-500" />
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $sl->colorForDisplay() }}"></span>
                            <span class="truncate">{{ $sl->title }}</span>
                        </label>
                    @empty
                        <span class="text-xs text-slate-400">No storylines yet.</span>
                    @endforelse
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                <div>
                    <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Summary / Logline</x-atoms.label>
                    <textarea wire:model.live.debounce.500ms="editorSummary" rows="3" placeholder="What happens in this scene..." class="field-input text-xs"></textarea>
                </div>

                <div>
                    <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Notes & Reminders</x-atoms.label>
                    <textarea wire:model.live.debounce.500ms="editorNotes" rows="3" placeholder="Continuity reminders, revisions..." class="field-input text-xs"></textarea>
                </div>
            </div>

            @if ($selectedSceneId)
                <div class="border-t border-slate-200 pt-2 dark:border-slate-800">
                    <button type="button" wire:click="deleteSelectedScene({{ $selectedSceneId }})" wire:confirm="Are you sure you want to delete this scene?" class="text-xs font-semibold text-rose-600 hover:text-rose-800">
                        <i class="fa-regular fa-trash-can mr-1"></i>
                        Delete this scene
                    </button>
                </div>
            @elseif ($selectedChapterId)
                <div class="border-t border-slate-200 pt-2 dark:border-slate-800">
                    <button type="button" wire:click="deleteSelectedChapter({{ $selectedChapterId }})" wire:confirm="Delete this chapter and all associated scenes?" class="text-xs font-semibold text-rose-600 hover:text-rose-800">
                        <i class="fa-regular fa-trash-can mr-1"></i>
                        Delete this chapter
                    </button>
                </div>
            @endif
        </div>
    </div>
</aside>
