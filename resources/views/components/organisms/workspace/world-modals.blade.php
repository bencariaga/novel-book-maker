@props([
    'franchiseSettings',
    'settings',
    'showAttachSettingModal' => false,
    'showNewSettingModal' => false,
    'showNewWorldEntityModal' => false,
])

@if ($showNewSettingModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <h3 class="font-display text-xl font-bold">New Setting / Location</h3>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Location Name</x-atoms.label>
                <input type="text" wire:model.defer="settingName" class="field-input" placeholder="e.g. Ironspire Keep, Blackwood Forest" />
                @error('settingName')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Type / Scale</x-atoms.label>
                    <select wire:model.defer="settingType" class="field-input text-xs">
                        @foreach (App\Enums\SettingType::cases() as $stType)
                            <option value="{{ $stType->value }}">{{ $stType->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Parent Realm</x-atoms.label>
                    <select wire:model.defer="settingParentId" class="field-input text-xs">
                        <option value="">None (Top-Level)</option>
                        @foreach ($settings as $parentOpt)
                            <option value="{{ $parentOpt->id }}">{{ $parentOpt->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Brief Summary</x-atoms.label>
                <textarea wire:model.defer="settingSummary" rows="2" class="field-input text-xs" placeholder="Core atmospheric visual hook..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showNewSettingModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="createSetting" variant="primary">Create Location</x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showAttachSettingModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <h3 class="font-display text-xl font-bold">Link Franchise Location</h3>
            <p class="text-xs text-slate-500">Include an existing canonical location from your franchise without duplicating records.</p>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Franchise Location</x-atoms.label>
                <select wire:model="attachSettingId" class="field-input text-xs">
                    <option value="">Select a location...</option>
                    @foreach ($franchiseSettings as $fSet)
                        <option value="{{ $fSet->id }}">{{ $fSet->name }} ({{ is_object($fSet->setting_type) ? $fSet->setting_type->value : $fSet->setting_type }})</option>
                    @endforeach
                </select>
                @error('attachSettingId')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showAttachSettingModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="attachExistingSetting" variant="primary">Link to Novel</x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showNewWorldEntityModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <h3 class="font-display text-xl font-bold">New Lore Record</h3>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Category</x-atoms.label>
                <select wire:model="newWorldEntityType" class="field-input text-xs">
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
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Name</x-atoms.label>
                <input type="text" wire:model.defer="newWorldEntityName" class="field-input" placeholder="Entity name" />
                @error('newWorldEntityName')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Description & Lore</x-atoms.label>
                <textarea wire:model.defer="newWorldEntityDescription" rows="4" class="field-input text-xs" placeholder="Historical notes, cultural traits, rules..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showNewWorldEntityModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="createWorldEntity" variant="primary">Save Lore Record</x-atoms.button>
            </div>
        </div>
    </div>
@endif
