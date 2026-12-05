@props ([
    'showNovelContext' => true,
    'formSubmit' => false,
    'saveLabel' => 'Save Identity & Bio',
])

<div class="space-y-4">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="space-y-1">
            <x-atoms.label for="character-edit-name">Display Name</x-atoms.label>
            <input id="character-edit-name" type="text" wire:model.defer="charEditName" class="field-input text-sm" />
            @error ('charEditName')
                <p class="text-xs text-rose-500" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1">
            <x-atoms.label for="character-edit-full-name">Full Legal / Canon Name</x-atoms.label>
            <input id="character-edit-full-name" type="text" wire:model.defer="charEditFullName" class="field-input text-sm" />
            @error ('charEditFullName')
                <p class="text-xs text-rose-500" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1">
            <x-atoms.label for="character-edit-alias">Alias / Moniker</x-atoms.label>
            <input id="character-edit-alias" type="text" wire:model.defer="charEditAlias" class="field-input text-sm" />
            @error ('charEditAlias')
                <p class="text-xs text-rose-500" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1">
            <x-atoms.label for="character-edit-status">Status</x-atoms.label>
            <select id="character-edit-status" wire:model.defer="charEditStatus" class="field-input text-sm">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="deceased">Deceased</option>
                <option value="unknown">Unknown</option>
            </select>
            @error ('charEditStatus')
                <p class="text-xs text-rose-500" role="alert">{{ $message }}</p>
            @enderror
        </div>

        @if ($showNovelContext)
            <div class="space-y-1">
                <x-atoms.label for="character-edit-role">Role in this Novel</x-atoms.label>
                <input id="character-edit-role" type="text" wire:model.defer="charEditRole" class="field-input text-sm" placeholder="e.g. Protagonist, Detective, Mentor" />
                @error ('charEditRole')
                    <p class="text-xs text-rose-500" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1">
                <x-atoms.label for="character-edit-significance">Narrative Significance</x-atoms.label>
                <select id="character-edit-significance" wire:model.defer="charEditSignificance" class="field-input text-sm">
                    <option value="Main">Main Cast</option>
                    <option value="Supporting">Supporting</option>
                    <option value="Minor">Minor</option>
                    <option value="Background">Background</option>
                </select>
            </div>
        @endif

        <div class="space-y-1">
            <x-atoms.label for="character-edit-age">Age</x-atoms.label>
            <input id="character-edit-age" type="text" wire:model.defer="charEditAge" class="field-input text-sm" placeholder="e.g. 29, Ageless" />
            @error ('charEditAge')
                <p class="text-xs text-rose-500" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1">
            <x-atoms.label for="character-edit-gender">Gender / Expression</x-atoms.label>
            <input id="character-edit-gender" type="text" wire:model.defer="charEditGender" class="field-input text-sm" placeholder="e.g. Female, Male, Non-binary" />
            @error ('charEditGender')
                <p class="text-xs text-rose-500" role="alert">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="space-y-1">
        <x-atoms.label for="character-edit-summary">Core Hook / Character Summary</x-atoms.label>
        <textarea id="character-edit-summary" wire:model.defer="charEditSummary" rows="3" class="field-input text-sm" placeholder="Short description of who this character is and why they matter..."></textarea>
        @error ('charEditSummary')
            <p class="text-xs text-rose-500" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="space-y-1">
        <x-atoms.label for="character-edit-bio">Backstory & History</x-atoms.label>
        <textarea id="character-edit-bio" wire:model.defer="charEditBio" rows="4" class="field-input text-sm" placeholder="Comprehensive background history, origin, formative wounds..."></textarea>
        @error ('charEditBio')
            <p class="text-xs text-rose-500" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex justify-end pt-2">
        @if ($formSubmit)
            <x-atoms.button type="submit" variant="primary" icon="fa-floppy-disk">{{ $saveLabel }}</x-atoms.button>
        @else
            <x-atoms.button type="button" wire:click="saveCharacterIdentity" variant="primary" icon="fa-floppy-disk">{{ $saveLabel }}</x-atoms.button>
        @endif
    </div>
</div>
