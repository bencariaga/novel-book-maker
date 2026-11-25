@props([
    'allChapters',
    'editorRevision' => 0,
    'quickEditStatus' => 'idea',
    'quickEditSceneId' => null,
    'showEditChapterModal' => false,
    'showNewChapterModal' => false,
    'showQuickEditCardModal' => false,
])

@if ($showQuickEditCardModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="surface-panel w-full max-w-lg space-y-4 p-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                <h3 class="font-display text-xl font-bold">Edit Index Card</h3>
                <x-atoms.badge :variant="$quickEditStatus" size="sm">{{ $quickEditStatus }}</x-atoms.badge>
            </div>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Scene Title</x-atoms.label>
                <input type="text" wire:model.defer="quickEditTitle" class="field-input" placeholder="Title..." />
                @error('quickEditTitle')
                    <span class="text-xs font-bold text-rose-600">{{ $message }}</span>
                @enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Status</x-atoms.label>
                    <select wire:model.defer="quickEditStatus" class="field-input py-2 text-xs">
                        <option value="idea">Idea</option>
                        <option value="outline">Outline</option>
                        <option value="draft">Draft</option>
                        <option value="revised">Revised</option>
                        <option value="finished">Finished</option>
                    </select>
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Chapter Assignment</x-atoms.label>
                    <select wire:model.defer="quickEditChapterId" class="field-input py-2 text-xs">
                        @foreach ($allChapters as $ch)
                            <option value="{{ $ch->id }}">{{ $ch->title }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                    Scene Summary / Index Card Notes
                </x-atoms.label>
                <textarea wire:model.defer="quickEditSummary" rows="4" class="field-input text-xs" placeholder="What happens in this scene..."></textarea>
            </div>
            <div class="flex items-center justify-between border-t border-slate-200 pt-3 dark:border-slate-800">
                <button
                    type="button"
                    wire:click="deleteSelectedScene({{ $quickEditSceneId }})"
                    wire:confirm="Are you sure you want to delete this scene?"
                    class="text-xs font-semibold text-rose-600 hover:text-rose-800 dark:text-rose-400"
                >
                    <i class="fa-regular fa-trash-can mr-1"></i> Delete Scene
                </button>
                <div class="flex items-center gap-3">
                    <x-atoms.button type="button" wire:click="$set('showQuickEditCardModal', false)" variant="secondary">Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="saveQuickEditCard" variant="primary">Save Changes</x-atoms.button>
                </div>
            </div>
        </div>
    </div>
@endif

@if ($showNewChapterModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <h3 class="font-display text-xl font-bold">Create New Chapter</h3>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Chapter Title</x-atoms.label>
                <input
                    type="text"
                    wire:model.defer="newChapterTitle"
                    wire:keydown.enter="createChapter"
                    placeholder="e.g. Chapter 1: The First Step"
                    class="field-input"
                    autofocus
                />
                @error('newChapterTitle')
                    <span class="text-xs text-rose-600">{{ $message }}</span>
                @enderror
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showNewChapterModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="createChapter({{ $editorRevision }})" variant="primary">Add Chapter</x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showEditChapterModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <h3 class="font-display text-xl font-bold">Rename Chapter</h3>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Chapter Title</x-atoms.label>
                <input type="text" wire:model.defer="editingChapterTitle" wire:keydown.enter="updateChapter" class="field-input" autofocus />
                @error('editingChapterTitle')
                    <span class="text-xs text-rose-600">{{ $message }}</span>
                @enderror
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showEditChapterModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="updateChapter" variant="primary">Save Changes</x-atoms.button>
            </div>
        </div>
    </div>
@endif
