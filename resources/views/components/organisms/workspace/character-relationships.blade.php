@props ([
    'relatedCharacters',
    'selectedCharacter',
])

<div class="space-y-6">
    {{-- Add Relationship --}}
    <div class="space-y-3 rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/60">
        <h4 class="text-xs font-bold tracking-wider text-slate-500 uppercase">
            <i class="fa-solid fa-plus-circle mr-1 text-teal-600"></i>
            Link Cast Relationship
        </h4>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="space-y-1">
                <x-atoms.label>Connected Character</x-atoms.label>
                <select wire:model="newRelRelatedCharacterId" class="field-input text-xs">
                    <option value="">Select cast member...</option>
                    @foreach ($relatedCharacters->where('id', '!=', $selectedCharacter->id) as $otherChar)
                        <option value="{{ $otherChar->id }}">{{ $otherChar->name }} ({{ $otherChar->pivot->role }})</option>
                    @endforeach
                </select>
                @error ('newRelRelatedCharacterId')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div class="space-y-1">
                <x-atoms.label>Relationship Type</x-atoms.label>
                <input type="text" wire:model.defer="newRelType" class="field-input text-xs" placeholder="e.g. Ally, Bitter Rival, Mentor, Sibling" />
                @error ('newRelType')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div class="space-y-1">
                <x-atoms.label>Dynamic / History</x-atoms.label>
                <input type="text" wire:model.defer="newRelDescription" class="field-input text-xs" placeholder="e.g. Distrusts due to old family feud" />
            </div>
        </div>
        <div class="flex justify-end">
            <x-atoms.button type="button" wire:click="addCharacterRelationship" variant="primary" size="sm" icon="fa-plus">Add Relationship</x-atoms.button>
        </div>
    </div>

    {{-- Existing Relationships List --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        @forelse ($selectedCharacter->relationships as $rel)
            <div class="surface-card flex items-start justify-between p-3.5">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <h5 class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $rel->relatedCharacter->name ?? 'Unknown Character' }}</h5>
                        <span class="rounded bg-teal-50 px-2 py-0.5 text-[10px] font-semibold text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">{{ $rel->type }}</span>
                    </div>
                    @if ($rel->description)
                        <p class="text-xs text-slate-500">{{ $rel->description }}</p>
                    @endif
                </div>
                <button
                    type="button"
                    wire:click="deleteCharacterRelationship({{ $rel->id }})"
                    class="ml-2 text-slate-400 hover:text-rose-500 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-rose-500"
                    aria-label="Remove relationship with {{ $rel->relatedCharacter->name ?? 'Unknown Character' }}"
                    title="Remove relationship"
                >
                    <i class="fa-solid fa-times" aria-hidden="true"></i>
                </button>
            </div>
        @empty
            <div class="col-span-full rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500 dark:border-slate-700">
                <p>No character-to-character relationships linked yet.</p>
            </div>
        @endforelse
    </div>
</div>
