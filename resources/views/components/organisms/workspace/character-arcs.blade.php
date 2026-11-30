@props ([
    'selectedCharacter',
])

<div class="space-y-6">
    {{-- Arc Step Creation --}}
    <div class="space-y-3 rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/60">
        <h4 class="text-xs font-bold tracking-wider text-slate-500 uppercase">
            <i class="fa-solid fa-plus-circle mr-1 text-teal-600"></i>
            Add Character Arc Stage
        </h4>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="space-y-1">
                <x-atoms.label>Arc Stage</x-atoms.label>
                <select wire:model="newArcStage" class="field-input text-xs">
                    <option value="Introduction">1. Introduction (Status Quo)</option>
                    <option value="Inciting Change">2. Inciting Change (Call)</option>
                    <option value="Conflict">3. Conflict & Resistance</option>
                    <option value="Development">4. Development & Lessons</option>
                    <option value="Crisis">5. Crisis (Dark Night)</option>
                    <option value="Climax">6. Climax (Defining Choice)</option>
                    <option value="Resolution">7. Resolution (Transformed)</option>
                </select>
            </div>
            <div class="space-y-1 sm:col-span-2">
                <x-atoms.label>Milestone Title</x-atoms.label>
                <input type="text" wire:model.defer="newArcTitle" class="field-input text-xs" placeholder="e.g. Refusing the promotion out of fear" />
                @error ('newArcTitle')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <div class="space-y-1">
            <x-atoms.label>Narrative Description & Inner Shift</x-atoms.label>
            <textarea wire:model.defer="newArcDescription" rows="2" class="field-input text-xs" placeholder="What changes inside the character during this stage?"></textarea>
        </div>
        <div class="flex justify-end">
            <x-atoms.button type="button" wire:click="addCharacterArc" variant="primary" size="sm" icon="fa-plus">Add Arc Stage</x-atoms.button>
        </div>
    </div>

    {{-- Arc Timeline Display --}}
    <div class="space-y-3">
        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-200">Character Arc Timeline</h4>
        @forelse ($selectedCharacter->arcs as $arc)
            <div class="flex items-start justify-between rounded-xl border border-slate-200/80 p-4 dark:border-slate-800 dark:bg-slate-900/40">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="rounded bg-teal-100 px-2 py-0.5 text-[10px] font-bold text-teal-800 dark:bg-teal-900/60 dark:text-teal-300">{{ $arc->stage ?: 'Milestone' }}</span>
                        <h5 class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ $arc->title }}</h5>
                    </div>
                    @if ($arc->description)
                        <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ $arc->description }}</p>
                    @endif
                </div>
                <button
                    type="button"
                    wire:click="deleteCharacterArc({{ $arc->id }})"
                    wire:confirm="Delete this arc milestone?"
                    class="p-1 text-slate-400 hover:text-rose-500 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-rose-500"
                    aria-label="Delete arc milestone {{ $arc->title }}"
                    title="Delete arc milestone"
                >
                    <i class="fa-solid fa-trash-can text-xs" aria-hidden="true"></i>
                </button>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500 dark:border-slate-700">
                <i class="fa-solid fa-route mb-2 text-2xl text-slate-300"></i>
                <p>No character arc stages planned yet.</p>
                <p class="mt-1 text-[11px] text-slate-400">Add stages from Introduction through Climax and Resolution to map psychological growth.</p>
            </div>
        @endforelse
    </div>
</div>
