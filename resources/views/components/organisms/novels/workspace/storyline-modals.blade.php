@props([
    'showEditStorylineModal' => false,
    'showNewStorylineModal' => false,
])

@if ($showNewStorylineModal)
    <div
        id="new-storyline-dialog"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-labelledby="new-storyline-title"
        x-data
        x-trap.inert.noscroll="true"
        @keydown.escape.window="$wire.set('showNewStorylineModal', false)"
    >
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                <h3 id="new-storyline-title" class="font-display text-xl font-bold">New Storyline / Plot Thread</h3>
                <button
                    type="button"
                    wire:click="$set('showNewStorylineModal', false)"
                    aria-label="Close new storyline modal"
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                >
                    <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                </button>
            </div>
            <div>
                <x-atoms.label for="new-storyline-title-input" class="mb-1 text-xs font-bold text-slate-500 uppercase">Title</x-atoms.label>
                <input id="new-storyline-title-input" type="text" wire:model.defer="newStorylineTitle" placeholder="e.g. Main Plot: Finding the Relic" class="field-input" autofocus />
            </div>
            <div>
                <x-atoms.label for="new-storyline-color-input" class="mb-1 text-xs font-bold text-slate-500 uppercase">Color Badge</x-atoms.label>
                <input id="new-storyline-color-input" type="color" wire:model.defer="newStorylineColor" class="h-10 w-full cursor-pointer rounded-lg" />
                @error('newStorylineColor')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <x-atoms.label for="new-storyline-description-input" class="mb-1 text-xs font-bold text-slate-500 uppercase">Description / Goal</x-atoms.label>
                <textarea id="new-storyline-description-input" wire:model.defer="newStorylineDescription" rows="3" class="field-input text-xs" placeholder="What is the conflict or progression of this plot thread?"></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showNewStorylineModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="createStoryline" variant="primary">Create Storyline</x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showEditStorylineModal)
    <div
        id="edit-storyline-dialog"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-labelledby="edit-storyline-title"
        x-data
        x-trap.inert.noscroll="true"
        @keydown.escape.window="$wire.set('showEditStorylineModal', false)"
    >
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                <h3 id="edit-storyline-title" class="font-display text-xl font-bold">Edit Storyline</h3>
                <button
                    type="button"
                    wire:click="$set('showEditStorylineModal', false)"
                    aria-label="Close edit storyline modal"
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                >
                    <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                </button>
            </div>
            <div>
                <x-atoms.label for="edit-storyline-title-input" class="mb-1 text-xs font-bold text-slate-500 uppercase">Title</x-atoms.label>
                <input id="edit-storyline-title-input" type="text" wire:model.defer="editStorylineTitle" class="field-input" placeholder="Storyline Title" autofocus />
                @error('editStorylineTitle')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <x-atoms.label for="edit-storyline-color-input" class="mb-1 text-xs font-bold text-slate-500 uppercase">Color Code</x-atoms.label>
                <div class="flex items-center gap-3">
                    <input id="edit-storyline-color-input" type="color" wire:model.defer="editStorylineColor" class="h-9 w-12 cursor-pointer rounded-lg border border-slate-200 bg-transparent p-0.5" />
                    <input type="text" wire:model.defer="editStorylineColor" aria-label="Color hex code" class="field-input text-xs" placeholder="#0d9488" />
                </div>
                @error('editStorylineColor')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <x-atoms.label for="edit-storyline-description-input" class="mb-1 text-xs font-bold text-slate-500 uppercase">Description</x-atoms.label>
                <textarea id="edit-storyline-description-input" wire:model.defer="editStorylineDescription" rows="3" class="field-input text-xs" placeholder="Plot thread summary, stakes..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showEditStorylineModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="updateStoryline" variant="primary">Update Storyline</x-atoms.button>
            </div>
        </div>
    </div>
@endif
