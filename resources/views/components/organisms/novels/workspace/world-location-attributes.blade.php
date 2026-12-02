@props ([
    'selectedSetting',
])

<div class="space-y-4 border-t border-slate-200/80 pt-5 dark:border-slate-800">
    <h4 class="font-display flex items-center justify-between text-base font-bold text-slate-900 dark:text-slate-100">
        <span>
            <i class="fa-solid fa-list-check mr-2 text-teal-600"></i>
            Location Attributes
        </span>
    </h4>

    {{-- Add Attribute Inline --}}
    <div class="space-y-2 rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/60">
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
            <div>
                <input type="text" wire:model.defer="newAttributeName" class="field-input text-xs" placeholder="Attribute (e.g. Climate, Population)" />
                @error ('newAttributeName')
                    <p class="mt-0.5 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex items-center gap-2 sm:col-span-2">
                <input type="text" wire:model.defer="newAttributeValue" class="field-input text-xs" placeholder="Value (e.g. Subterranean permafrost, ~45,000 miners)" />
                <x-atoms.button type="button" wire:click="addSettingAttribute" variant="primary" size="sm" icon="fa-plus">Add</x-atoms.button>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
        @forelse ($selectedSetting->attributes as $attr)
            <div class="flex items-center justify-between rounded-lg border border-slate-200/80 p-2.5 text-xs dark:border-slate-800 dark:bg-slate-900/40">
                <div>
                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $attr->attribute_name }}:</span>
                    <span class="ml-1 text-slate-600 dark:text-slate-400">{{ $attr->attribute_value }}</span>
                </div>
                <button type="button" wire:click="deleteSettingAttribute({{ $attr->id }})" class="ml-2 text-slate-400 hover:text-rose-500">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
        @empty
            <p class="col-span-full text-[11px] text-slate-400 italic">No custom attributes recorded for this location yet.</p>
        @endforelse
    </div>
</div>
