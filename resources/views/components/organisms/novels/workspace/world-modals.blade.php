@props ([
    'franchiseSettings',
    'settings',
    'showAttachSettingModal' => false,
    'showNewSettingModal' => false,
    'showNewWorldEntityModal' => false,
])

@if ($showNewSettingModal)
    <div id="new-setting-dialog" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="new-setting-title" x-data x-trap.inert.noscroll="true" @keydown.escape.window="$wire.set('showNewSettingModal', false)">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                <h3 id="new-setting-title" class="font-display text-xl font-bold">New Setting / Location</h3>
                <button type="button" wire:click="$set('showNewSettingModal', false)" aria-label="Close new setting modal" class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                    <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                </button>
            </div>
            <div>
                <x-atoms.label for="new-setting-name-input" class="mb-1 text-xs font-bold text-slate-500 uppercase">Location Name</x-atoms.label>
                <input id="new-setting-name-input" type="text" wire:model.defer="settingName" class="field-input" placeholder="e.g. Ironspire Keep, Blackwood Forest" autofocus />
                @error ('settingName')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-atoms.label for="new-setting-type-select" class="mb-1 text-xs font-bold text-slate-500 uppercase">Type / Scale</x-atoms.label>
                    <select id="new-setting-type-select" wire:model.defer="settingType" class="field-input text-xs">
                        @foreach (App\Enums\SettingType::cases() as $stType)
                            <option value="{{ $stType->value }}">{{ $stType->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-atoms.label for="new-setting-parent-select" class="mb-1 text-xs font-bold text-slate-500 uppercase">Parent Realm</x-atoms.label>
                    <select id="new-setting-parent-select" wire:model.defer="settingParentId" class="field-input text-xs">
                        <option value="">None (Top-Level)</option>
                        @foreach ($settings as $parentOpt)
                            <option value="{{ $parentOpt->id }}">{{ $parentOpt->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <x-atoms.label for="new-setting-summary-input" class="mb-1 text-xs font-bold text-slate-500 uppercase">Brief Summary</x-atoms.label>
                <textarea id="new-setting-summary-input" wire:model.defer="settingSummary" rows="2" class="field-input text-xs" placeholder="Core atmospheric visual hook..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showNewSettingModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="createSetting" wire:loading.attr="disabled" wire:target="createSetting" variant="primary">
                    <span wire:loading.remove wire:target="createSetting">Create Location</span>
                    <span wire:loading.inline-flex wire:target="createSetting" class="items-center gap-1">
                        <i class="fa-solid fa-spinner fa-spin text-[10px]"></i>
                        Creating
                    </span>
                </x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showAttachSettingModal)
    <div id="attach-setting-dialog" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="attach-setting-title" x-data x-trap.inert.noscroll="true" @keydown.escape.window="$wire.set('showAttachSettingModal', false)">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                <h3 id="attach-setting-title" class="font-display text-xl font-bold">Link Franchise Location</h3>
                <button type="button" wire:click="$set('showAttachSettingModal', false)" aria-label="Close link franchise location modal" class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                    <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                </button>
            </div>
            <p class="text-xs text-slate-500">Include an existing canonical location from your franchise without duplicating records.</p>
            <div>
                <x-atoms.label for="attach-setting-select" class="mb-1 text-xs font-bold text-slate-500 uppercase">Franchise Location</x-atoms.label>
                <select id="attach-setting-select" wire:model="attachSettingId" class="field-input text-xs" autofocus>
                    <option value="">Select a location...</option>
                    @foreach ($franchiseSettings as $fSet)
                        <option value="{{ $fSet->id }}">{{ $fSet->name }} ({{ is_object($fSet->setting_type) ? $fSet->setting_type->value : $fSet->setting_type }})</option>
                    @endforeach
                </select>
                @error ('attachSettingId')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showAttachSettingModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="attachExistingSetting" wire:loading.attr="disabled" wire:target="attachExistingSetting" variant="primary">
                    <span wire:loading.remove wire:target="attachExistingSetting">Link to Novel</span>
                    <span wire:loading.inline-flex wire:target="attachExistingSetting" class="items-center gap-1">
                        <i class="fa-solid fa-spinner fa-spin text-[10px]"></i>
                        Linking
                    </span>
                </x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showNewWorldEntityModal)
    <div id="new-world-entity-dialog" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="new-world-entity-title" x-data x-trap.inert.noscroll="true" @keydown.escape.window="$wire.set('showNewWorldEntityModal', false)">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                <h3 id="new-world-entity-title" class="font-display text-xl font-bold">New Lore Record</h3>
                <button type="button" wire:click="$set('showNewWorldEntityModal', false)" aria-label="Close new lore record modal" class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                    <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                </button>
            </div>
            <div>
                <x-atoms.label for="new-world-entity-type-select" class="mb-1 text-xs font-bold text-slate-500 uppercase">Category</x-atoms.label>
                <select id="new-world-entity-type-select" wire:model="newWorldEntityType" class="field-input text-xs" autofocus>
                    <option value="culture">Culture / Society</option>
                    <option value="species">Species / Lineage</option>
                    <option value="language">Language / Dialect</option>
                    <option value="religion">Religion / Belief System</option>
                    <option value="organization">Faction / Guild / Order</option>
                    <option value="item">Artifact / Weapon / Relic</option>
                    <option value="technology">Technology / Invention</option>
                    <option value="magic_system">Magic System / Arcane Rule</option>
                </select>
            </div>
            <div>
                <x-atoms.label for="new-world-entity-name-input" class="mb-1 text-xs font-bold text-slate-500 uppercase">Name</x-atoms.label>
                <input id="new-world-entity-name-input" type="text" wire:model.defer="newWorldEntityName" class="field-input" placeholder="Entity name" />
                @error ('newWorldEntityName')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <x-atoms.label for="new-world-entity-description-input" class="mb-1 text-xs font-bold text-slate-500 uppercase">Description & Lore</x-atoms.label>
                <textarea id="new-world-entity-description-input" wire:model.defer="newWorldEntityDescription" rows="4" class="field-input text-xs" placeholder="Historical notes, cultural traits, rules..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showNewWorldEntityModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="createWorldEntity" wire:loading.attr="disabled" wire:target="createWorldEntity" variant="primary">
                    <span wire:loading.remove wire:target="createWorldEntity">Save Lore Record</span>
                    <span wire:loading.inline-flex wire:target="createWorldEntity" class="items-center gap-1">
                        <i class="fa-solid fa-spinner fa-spin text-[10px]"></i>
                        Saving
                    </span>
                </x-atoms.button>
            </div>
        </div>
    </div>
@endif
