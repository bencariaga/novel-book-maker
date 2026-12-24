@props ([])

<div class="surface-card mx-auto max-w-3xl space-y-6 p-5 sm:p-7">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="font-display text-2xl font-bold">Book Metadata & Goals</h2>
            <p class="text-xs text-slate-500">Configure book details, series sequence, and word count targets.</p>
        </div>
        <x-atoms.button type="button" wire:click="saveBookInfo" variant="primary" icon="fa-floppy-disk">Save Info</x-atoms.button>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <x-atoms.label for="novel-title" class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">Book Title</x-atoms.label>
            <input id="novel-title" type="text" wire:model.defer="novelTitle" class="field-input" />
        </div>

        <div>
            <x-atoms.label for="novel-subtitle" class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">Subtitle</x-atoms.label>
            <input id="novel-subtitle" type="text" wire:model.defer="novelSubtitle" class="field-input" />
        </div>

        <div>
            <x-atoms.label for="novel-author" class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">Author Name</x-atoms.label>
            <input id="novel-author" type="text" wire:model.defer="novelAuthor" class="field-input" />
        </div>

        <div>
            <x-atoms.label for="novel-series" class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">Series Name</x-atoms.label>
            <input id="novel-series" type="text" wire:model.defer="novelSeries" class="field-input" />
        </div>

        <div>
            <x-atoms.label for="novel-volume" class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">Volume #</x-atoms.label>
            <input id="novel-volume" type="number" wire:model.defer="novelVolume" class="field-input" />
        </div>

        <div>
            <x-atoms.label for="novel-genre" class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">Genre</x-atoms.label>
            <input id="novel-genre" type="text" wire:model.defer="novelGenre" class="field-input" />
        </div>

        <div>
            <x-atoms.label for="novel-target-words" class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">Target Word Count</x-atoms.label>
            <input id="novel-target-words" type="number" min="1000" max="10000000" step="1000" wire:model.defer="novelTargetWords" class="field-input" />
        </div>

        <div class="sm:col-span-2">
            <x-atoms.label for="novel-blurb" class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">Backcover Blurb</x-atoms.label>
            <textarea id="novel-blurb" wire:model.defer="novelBlurb" rows="4" class="field-input"></textarea>
        </div>
    </div>
</div>
