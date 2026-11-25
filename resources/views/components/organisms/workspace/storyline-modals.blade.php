@props([
    'showEditStorylineModal' => false,
    'showNewStorylineModal' => false,
])

@if ($showNewStorylineModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <h3 class="font-display text-xl font-bold">New Storyline / Plot Thread</h3>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Title</x-atoms.label>
                <input type="text" wire:model.defer="newStorylineTitle" placeholder="e.g. Main Plot: Finding the Relic" class="field-input" />
            </div>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Color Badge</x-atoms.label>
                <input type="color" wire:model.defer="newStorylineColor" class="h-10 w-full cursor-pointer rounded-lg" />
            </div>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Description / Goal</x-atoms.label>
                <textarea wire:model.defer="newStorylineDescription" rows="3" class="field-input text-xs" placeholder="What is the conflict or progression of this plot thread?"></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showNewStorylineModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="createStoryline" variant="primary">Create Storyline</x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showEditStorylineModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <h3 class="font-display text-xl font-bold">Edit Storyline</h3>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Title</x-atoms.label>
                <input type="text" wire:model.defer="editStorylineTitle" class="field-input" placeholder="Storyline Title" />
                @error('editStorylineTitle')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Color Code</x-atoms.label>
                <div class="flex items-center gap-3">
                    <input type="color" wire:model.defer="editStorylineColor" class="h-9 w-12 cursor-pointer rounded-lg border border-slate-200 bg-transparent p-0.5" />
                    <input type="text" wire:model.defer="editStorylineColor" class="field-input text-xs" placeholder="#0d9488" />
                </div>
            </div>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Description</x-atoms.label>
                <textarea wire:model.defer="editStorylineDescription" rows="3" class="field-input text-xs" placeholder="Plot thread summary, stakes..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showEditStorylineModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="updateStoryline" variant="primary">Update Storyline</x-atoms.button>
            </div>
        </div>
    </div>
@endif
