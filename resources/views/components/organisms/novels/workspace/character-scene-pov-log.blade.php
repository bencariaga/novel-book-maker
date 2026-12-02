@props ([
    'selectedCharacter',
    'characterPovScenes',
    'editorRevision',
])

<div class="space-y-4">
    <div class="rounded-lg bg-teal-50/70 p-3 text-xs text-teal-900 dark:bg-teal-950/30 dark:text-teal-200">
        <i class="fa-solid fa-eye mr-1.5"></i>
        All scenes where {{ $selectedCharacter->name }} serves as the POV perspective character.
    </div>

    <div class="space-y-2">
        @forelse ($characterPovScenes as $scene)
            <div class="surface-card flex items-center justify-between p-3.5">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold text-teal-600 dark:text-teal-400">{{ $scene->chapter->title }}:</span>
                        <span class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ $scene->title ?: 'Untitled Scene' }}</span>
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500">Status: {{ ucfirst($scene->status) }} &bull; {{ $scene->word_count }} words</p>
                </div>
                <button
                    type="button"
                    wire:click="selectScene({{ $scene->id }}, {{ $editorRevision }})"
                    aria-label="Open scene {{ $scene->title ?: 'Untitled Scene' }} in Editor"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-teal-600 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-teal-600"
                >
                    <i class="fa-solid fa-pen-nib text-[10px]" aria-hidden="true"></i>
                    <span>Open in Editor</span>
                </button>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500 dark:border-slate-700">
                <p>No scenes currently assigned with {{ $selectedCharacter->name }} as the POV character.</p>
                <p class="mt-1 text-[11px] text-slate-400">Assign POV characters inside the Manuscript Editor sidebar.</p>
            </div>
        @endforelse
    </div>
</div>
