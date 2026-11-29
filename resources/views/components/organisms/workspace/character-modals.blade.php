@props([
    'franchiseCharacters',
    'showAttachCharacterModal' => false,
    'showNewCharacterModal' => false,
])

@if ($showNewCharacterModal)
    <div
        id="new-character-dialog"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-labelledby="new-character-title"
        x-data
        x-trap.inert.noscroll="true"
        @keydown.escape.window="$wire.set('showNewCharacterModal', false)"
    >
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                <h3 id="new-character-title" class="font-display text-xl font-bold">Add Character to Novel</h3>
                <button
                    type="button"
                    wire:click="$set('showNewCharacterModal', false)"
                    aria-label="Close add character modal"
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                >
                    <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                </button>
            </div>
            <div>
                <x-atoms.label for="new-character-name-input" class="mb-1 text-xs font-bold text-slate-500 uppercase">Name</x-atoms.label>
                <input id="new-character-name-input" type="text" wire:model.defer="newCharacterName" class="field-input" placeholder="Character Name" autofocus />
                @error('newCharacterName')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-atoms.label for="new-character-role-input" class="mb-1 text-xs font-bold text-slate-500 uppercase">Role</x-atoms.label>
                    <input id="new-character-role-input" type="text" wire:model.defer="newCharacterRole" class="field-input text-xs" placeholder="e.g. Protagonist, Detective" />
                    @error('newCharacterRole')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-atoms.label for="new-character-significance-select" class="mb-1 text-xs font-bold text-slate-500 uppercase">Significance</x-atoms.label>
                    <select id="new-character-significance-select" wire:model.defer="newCharacterSignificance" class="field-input text-xs">
                        <option value="Main">Main Cast</option>
                        <option value="Supporting">Supporting</option>
                        <option value="Minor">Minor</option>
                        <option value="Background">Background</option>
                    </select>
                </div>
            </div>
            <div>
                <x-atoms.label for="new-character-summary-input" class="mb-1 text-xs font-bold text-slate-500 uppercase">Short Description</x-atoms.label>
                <textarea id="new-character-summary-input" wire:model.defer="newCharacterSummary" rows="3" class="field-input text-xs" placeholder="Core motivation, traits..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showNewCharacterModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="createCharacter" variant="primary">Save Character</x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showAttachCharacterModal)
    <div
        id="attach-character-dialog"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-labelledby="attach-character-title"
        x-data
        x-trap.inert.noscroll="true"
        @keydown.escape.window="$wire.set('showAttachCharacterModal', false)"
    >
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                <h3 id="attach-character-title" class="font-display text-xl font-bold">Link Franchise Character</h3>
                <button
                    type="button"
                    wire:click="$set('showAttachCharacterModal', false)"
                    aria-label="Close link franchise character modal"
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                >
                    <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                </button>
            </div>
            <p class="text-xs text-slate-500">Include an existing character from your franchise universe without duplicating records.</p>
            <div>
                <x-atoms.label for="attach-character-select" class="mb-1 text-xs font-bold text-slate-500 uppercase">Franchise Character</x-atoms.label>
                <select id="attach-character-select" wire:model="attachCharacterId" class="field-input text-xs" autofocus>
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
                    <x-atoms.label for="attach-character-role-input" class="mb-1 text-xs font-bold text-slate-500 uppercase">Role in Novel</x-atoms.label>
                    <input id="attach-character-role-input" type="text" wire:model.defer="attachCharacterRole" class="field-input text-xs" placeholder="e.g. Supporting, Mentor" />
                </div>
                <div>
                    <x-atoms.label for="attach-character-significance-select" class="mb-1 text-xs font-bold text-slate-500 uppercase">Significance</x-atoms.label>
                    <select id="attach-character-significance-select" wire:model.defer="attachCharacterSignificance" class="field-input text-xs">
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
