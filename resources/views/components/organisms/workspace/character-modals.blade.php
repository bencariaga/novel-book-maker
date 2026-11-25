@props([
    'franchiseCharacters',
    'showAttachCharacterModal' => false,
    'showNewCharacterModal' => false,
])

@if ($showNewCharacterModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <h3 class="font-display text-xl font-bold">Add Character to Novel</h3>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Name</x-atoms.label>
                <input type="text" wire:model.defer="newCharacterName" class="field-input" placeholder="Character Name" />
                @error('newCharacterName')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Role</x-atoms.label>
                    <input type="text" wire:model.defer="newCharacterRole" class="field-input text-xs" placeholder="e.g. Protagonist, Detective" />
                    @error('newCharacterRole')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Significance</x-atoms.label>
                    <select wire:model.defer="newCharacterSignificance" class="field-input text-xs">
                        <option value="Main">Main Cast</option>
                        <option value="Supporting">Supporting</option>
                        <option value="Minor">Minor</option>
                        <option value="Background">Background</option>
                    </select>
                </div>
            </div>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Short Description</x-atoms.label>
                <textarea wire:model.defer="newCharacterSummary" rows="3" class="field-input text-xs" placeholder="Core motivation, traits..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showNewCharacterModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="createCharacter" variant="primary">Save Character</x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showAttachCharacterModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <h3 class="font-display text-xl font-bold">Link Franchise Character</h3>
            <p class="text-xs text-slate-500">Include an existing character from your franchise universe without duplicating records.</p>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Franchise Character</x-atoms.label>
                <select wire:model="attachCharacterId" class="field-input text-xs">
                    <option value="">Select a character...</option>
                    @foreach ($franchiseCharacters as $fChar)
                        <option value="{{ $fChar->id }}">{{ $fChar->name }} ({{ $fChar->full_name ?: 'No canon name' }})</option>
                    @endforeach
                </select>
                @error('attachCharacterId')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Role in Novel</x-atoms.label>
                    <input type="text" wire:model.defer="attachCharacterRole" class="field-input text-xs" placeholder="e.g. Supporting, Mentor" />
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Significance</x-atoms.label>
                    <select wire:model.defer="attachCharacterSignificance" class="field-input text-xs">
                        <option value="Main">Main Cast</option>
                        <option value="Supporting">Supporting</option>
                        <option value="Minor">Minor</option>
                        <option value="Background">Background</option>
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showAttachCharacterModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="attachExistingCharacter" variant="primary">Link to Novel</x-atoms.button>
            </div>
        </div>
    </div>
@endif
