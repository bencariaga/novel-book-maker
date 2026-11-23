@props ([])

<div class="space-y-4">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="space-y-1">
            <x-atoms.label>Display Name</x-atoms.label>
            <input type="text" wire:model.defer="charEditName" class="field-input text-sm" />
            @error ('charEditName')
                <p class="text-xs text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1">
            <x-atoms.label>Full Legal / Canon Name</x-atoms.label>
            <input type="text" wire:model.defer="charEditFullName" class="field-input text-sm" />
        </div>

        <div class="space-y-1">
            <x-atoms.label>Alias / Moniker</x-atoms.label>
            <input type="text" wire:model.defer="charEditAlias" class="field-input text-sm" />
        </div>

        <div class="space-y-1">
            <x-atoms.label>Status</x-atoms.label>
            <select wire:model.defer="charEditStatus" class="field-input text-sm">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="deceased">Deceased</option>
                <option value="unknown">Unknown</option>
            </select>
        </div>

        <div class="space-y-1">
            <x-atoms.label>Role in this Novel</x-atoms.label>
            <input type="text" wire:model.defer="charEditRole" class="field-input text-sm" placeholder="e.g. Protagonist, Detective, Mentor" />
            @error ('charEditRole')
                <p class="text-xs text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1">
            <x-atoms.label>Narrative Significance</x-atoms.label>
            <select wire:model.defer="charEditSignificance" class="field-input text-sm">
                <option value="Main">Main Cast</option>
                <option value="Supporting">Supporting</option>
                <option value="Minor">Minor</option>
                <option value="Background">Background</option>
            </select>
        </div>

        <div class="space-y-1">
            <x-atoms.label>Age</x-atoms.label>
            <input type="text" wire:model.defer="charEditAge" class="field-input text-sm" placeholder="e.g. 29, Ageless" />
        </div>

        <div class="space-y-1">
            <x-atoms.label>Gender / Expression</x-atoms.label>
            <input type="text" wire:model.defer="charEditGender" class="field-input text-sm" placeholder="e.g. Female, Male, Non-binary" />
        </div>
    </div>

    <div class="space-y-1">
        <x-atoms.label>Core Hook / Character Summary</x-atoms.label>
        <textarea wire:model.defer="charEditSummary" rows="3" class="field-input text-sm" placeholder="Short description of who this character is and why they matter..."></textarea>
    </div>

    <div class="space-y-1">
        <x-atoms.label>Backstory & History</x-atoms.label>
        <textarea wire:model.defer="charEditBio" rows="4" class="field-input text-sm" placeholder="Comprehensive background history, origin, formative wounds..."></textarea>
    </div>

    <div class="flex justify-end pt-2">
        <x-atoms.button type="button" wire:click="saveCharacterIdentity" variant="primary" icon="fa-floppy-disk">Save Identity & Bio</x-atoms.button>
    </div>
</div>
