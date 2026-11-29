@props([
    'eventSceneChapters',
    'franchiseEvents',
    'settings',
    'showAttachEventModal' => false,
    'showEditTimelineModal' => false,
    'showNewEventModal' => false,
    'showNewTimelineModal' => false,
    'storylines',
])

@if ($showNewTimelineModal)
    <div id="new-timeline-dialog"
        class="backdrop-blur-xs fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4" role="dialog"
        aria-modal="true" aria-labelledby="new-timeline-title" x-data x-trap.inert.noscroll="true"
        @keydown.escape.window="$wire.set('showNewTimelineModal', false)">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                <h3 id="new-timeline-title" class="font-display text-xl font-bold">Create New Timeline</h3>
                <button type="button" wire:click="$set('showNewTimelineModal', false)"
                    aria-label="Close new timeline modal"
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                    <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                </button>
            </div>
            <div>
                <x-atoms.label for="new-timeline-name-input"
                    class="mb-1 text-xs font-bold uppercase text-slate-500">Timeline Name</x-atoms.label>
                <input id="new-timeline-name-input" type="text" wire:model.defer="newTimelineName"
                    class="field-input" placeholder="e.g. Master Novel Chronology, Great Imperial Wars" autofocus />
                @error('newTimelineName')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <x-atoms.label for="new-timeline-scope-select"
                    class="mb-1 text-xs font-bold uppercase text-slate-500">Scope</x-atoms.label>
                <select id="new-timeline-scope-select" wire:model.defer="newTimelineScope" class="field-input text-xs">
                    <option value="novel">Novel-Specific Timeline</option>
                    <option value="franchise">Franchise-Wide Historical Lore</option>
                </select>
            </div>
            <div>
                <x-atoms.label for="new-timeline-description-input"
                    class="mb-1 text-xs font-bold uppercase text-slate-500">Description</x-atoms.label>
                <textarea id="new-timeline-description-input" wire:model.defer="newTimelineDescription" rows="3"
                    class="field-input text-xs" placeholder="Chronological scope, in-universe eras covered..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showNewTimelineModal', false)"
                    variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="createTimeline" variant="primary">Create
                    Timeline</x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showEditTimelineModal)
    <div id="edit-timeline-dialog"
        class="backdrop-blur-xs fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4" role="dialog"
        aria-modal="true" aria-labelledby="edit-timeline-title" x-data x-trap.inert.noscroll="true"
        @keydown.escape.window="$wire.set('showEditTimelineModal', false)">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                <h3 id="edit-timeline-title" class="font-display text-xl font-bold">Edit Timeline</h3>
                <button type="button" wire:click="$set('showEditTimelineModal', false)"
                    aria-label="Close edit timeline modal"
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                    <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                </button>
            </div>
            <div>
                <x-atoms.label for="edit-timeline-name-input"
                    class="mb-1 text-xs font-bold uppercase text-slate-500">Timeline Name</x-atoms.label>
                <input id="edit-timeline-name-input" type="text" wire:model.defer="editTimelineName"
                    class="field-input" autofocus />
                @error('editTimelineName')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <x-atoms.label for="edit-timeline-description-input"
                    class="mb-1 text-xs font-bold uppercase text-slate-500">Description</x-atoms.label>
                <textarea id="edit-timeline-description-input" wire:model.defer="editTimelineDescription" rows="3"
                    class="field-input text-xs"></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showEditTimelineModal', false)"
                    variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="updateTimeline" variant="primary">Save
                    Changes</x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showNewEventModal)
    <div id="new-event-dialog"
        class="backdrop-blur-xs fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4" role="dialog"
        aria-modal="true" aria-labelledby="new-event-title" x-data x-trap.inert.noscroll="true"
        @keydown.escape.window="$wire.set('showNewEventModal', false)">
        <div class="surface-panel max-h-[90vh] w-full max-w-lg space-y-4 overflow-y-auto p-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                <h3 id="new-event-title" class="font-display text-xl font-bold">Add Event to Timeline</h3>
                <button type="button" wire:click="$set('showNewEventModal', false)" aria-label="Close add event modal"
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                    <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                </button>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-atoms.label for="new-event-title-input"
                        class="mb-1 text-xs font-bold uppercase text-slate-500">Event Title</x-atoms.label>
                    <input id="new-event-title-input" type="text" wire:model.defer="newEventTitle"
                        class="field-input text-xs"
                        placeholder="e.g. The Treaty of Ironspire, Discovery of the Sunken Glyph" autofocus />
                    @error('newEventTitle')
                        <p class="text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-atoms.label for="new-event-date-input"
                        class="mb-1 text-xs font-bold uppercase text-slate-500">Date / Time Label</x-atoms.label>
                    <input id="new-event-date-input" type="text" wire:model.defer="newEventDateLabel"
                        class="field-input text-xs" placeholder="e.g. 1042 A.D., Year of Ash, Solstice Eve" />
                </div>
                <div>
                    <x-atoms.label for="new-event-importance-select"
                        class="mb-1 text-xs font-bold uppercase text-slate-500">Importance</x-atoms.label>
                    <select id="new-event-importance-select" wire:model.defer="newEventImportance"
                        class="field-input text-xs">
                        <option value="major">Major Milestone</option>
                        <option value="normal">Normal Beat</option>
                        <option value="minor">Minor Background Detail</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <x-atoms.label for="new-event-description-input"
                        class="mb-1 text-xs font-bold uppercase text-slate-500">Description / Narrative
                        Impact</x-atoms.label>
                    <textarea id="new-event-description-input" wire:model.defer="newEventDescription" rows="3"
                        class="field-input text-xs" placeholder="What happened? Consequences, historical aftermath..."></textarea>
                </div>
                <div>
                    <x-atoms.label for="new-event-scene-select"
                        class="mb-1 text-xs font-bold uppercase text-slate-500">Associated Scene
                        (Optional)</x-atoms.label>
                    <select id="new-event-scene-select" wire:model.defer="newEventSceneId"
                        class="field-input text-xs">
                        <option value="">None (Historical / Lore only)</option>
                        @foreach ($eventSceneChapters as $ch)
                            <optgroup label="{{ $ch->title }}">
                                @foreach ($ch->scenes as $sc)
                                    <option value="{{ $sc->id }}">{{ $sc->title ?: 'Untitled Scene' }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-atoms.label for="new-event-storyline-select"
                        class="mb-1 text-xs font-bold uppercase text-slate-500">Associated Storyline
                        (Optional)</x-atoms.label>
                    <select id="new-event-storyline-select" wire:model.defer="newEventStorylineId"
                        class="field-input text-xs">
                        <option value="">None</option>
                        @foreach ($storylines as $sl)
                            <option value="{{ $sl->id }}">{{ $sl->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <x-atoms.label for="new-event-setting-select"
                        class="mb-1 text-xs font-bold uppercase text-slate-500">Location / Setting
                        (Optional)</x-atoms.label>
                    <select id="new-event-setting-select" wire:model.defer="newEventSettingId"
                        class="field-input text-xs">
                        <option value="">None</option>
                        @foreach ($settings as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showNewEventModal', false)"
                    variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="createTimelineEvent" variant="primary">Add to
                    Chronology</x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showAttachEventModal)
    <div id="attach-event-dialog"
        class="backdrop-blur-xs fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
        role="dialog" aria-modal="true" aria-labelledby="attach-event-title" x-data x-trap.inert.noscroll="true"
        @keydown.escape.window="$wire.set('showAttachEventModal', false)">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                <h3 id="attach-event-title" class="font-display text-xl font-bold">Link Franchise Canon Event</h3>
                <button type="button" wire:click="$set('showAttachEventModal', false)"
                    aria-label="Close link canon event modal"
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                    <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                </button>
            </div>
            <p class="text-xs text-slate-500">Include an existing historical event from your franchise universe without
                duplicating records.</p>
            <div>
                <x-atoms.label for="attach-event-select" class="mb-1 text-xs font-bold uppercase text-slate-500">Canon
                    Event</x-atoms.label>
                <select id="attach-event-select" wire:model="attachEventId" class="field-input text-xs" autofocus>
                    <option value="">Select an event...</option>
                    @foreach ($franchiseEvents as $fe)
                        <option value="{{ $fe->id }}">{{ $fe->name }}</option>
                    @endforeach
                </select>
                @error('attachEventId')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <x-atoms.label for="attach-event-date-input"
                    class="mb-1 text-xs font-bold uppercase text-slate-500">Date / Time Position</x-atoms.label>
                <input id="attach-event-date-input" type="text" wire:model.defer="attachEventDateLabel"
                    class="field-input text-xs" placeholder="e.g. 500 Before Fall, Age of Myth" />
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showAttachEventModal', false)"
                    variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="attachExistingEvent" variant="primary">Link to
                    Timeline</x-atoms.button>
            </div>
        </div>
    </div>
@endif
