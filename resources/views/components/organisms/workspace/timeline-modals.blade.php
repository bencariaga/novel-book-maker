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
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <h3 class="font-display text-xl font-bold">Create New Timeline</h3>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Timeline Name</x-atoms.label>
                <input type="text" wire:model.defer="newTimelineName" class="field-input" placeholder="e.g. Master Novel Chronology, Great Imperial Wars" />
                @error('newTimelineName')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Scope</x-atoms.label>
                <select wire:model.defer="newTimelineScope" class="field-input text-xs">
                    <option value="novel">Novel-Specific Timeline</option>
                    <option value="franchise">Franchise-Wide Historical Lore</option>
                </select>
            </div>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Description</x-atoms.label>
                <textarea wire:model.defer="newTimelineDescription" rows="3" class="field-input text-xs" placeholder="Chronological scope, in-universe eras covered..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showNewTimelineModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="createTimeline" variant="primary">Create Timeline</x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showEditTimelineModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <h3 class="font-display text-xl font-bold">Edit Timeline</h3>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Timeline Name</x-atoms.label>
                <input type="text" wire:model.defer="editTimelineName" class="field-input" />
                @error('editTimelineName')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Description</x-atoms.label>
                <textarea wire:model.defer="editTimelineDescription" rows="3" class="field-input text-xs"></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showEditTimelineModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="updateTimeline" variant="primary">Save Changes</x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showNewEventModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="surface-panel max-h-[90vh] w-full max-w-lg space-y-4 overflow-y-auto p-6">
            <h3 class="font-display text-xl font-bold">Add Event to Timeline</h3>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Event Title</x-atoms.label>
                    <input type="text" wire:model.defer="newEventTitle" class="field-input text-xs" placeholder="e.g. The Treaty of Ironspire, Discovery of the Sunken Glyph" />
                    @error('newEventTitle')
                        <p class="text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Date / Time Label</x-atoms.label>
                    <input type="text" wire:model.defer="newEventDateLabel" class="field-input text-xs" placeholder="e.g. 1042 A.D., Year of Ash, Solstice Eve" />
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Importance</x-atoms.label>
                    <select wire:model.defer="newEventImportance" class="field-input text-xs">
                        <option value="major">Major Milestone</option>
                        <option value="normal">Normal Beat</option>
                        <option value="minor">Minor Background Detail</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Description / Narrative Impact</x-atoms.label>
                    <textarea wire:model.defer="newEventDescription" rows="3" class="field-input text-xs" placeholder="What happened? Consequences, historical aftermath..."></textarea>
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Associated Scene (Optional)</x-atoms.label>
                    <select wire:model.defer="newEventSceneId" class="field-input text-xs">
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
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Associated Storyline (Optional)</x-atoms.label>
                    <select wire:model.defer="newEventStorylineId" class="field-input text-xs">
                        <option value="">None</option>
                        @foreach ($storylines as $sl)
                            <option value="{{ $sl->id }}">{{ $sl->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Location / Setting (Optional)</x-atoms.label>
                    <select wire:model.defer="newEventSettingId" class="field-input text-xs">
                        <option value="">None</option>
                        @foreach ($settings as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showNewEventModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="createTimelineEvent" variant="primary">Add to Chronology</x-atoms.button>
            </div>
        </div>
    </div>
@endif

@if ($showAttachEventModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="surface-panel w-full max-w-md space-y-4 p-6">
            <h3 class="font-display text-xl font-bold">Link Franchise Canon Event</h3>
            <p class="text-xs text-slate-500">Include an existing historical event from your franchise universe without duplicating records.</p>
            <div>
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Canon Event</x-atoms.label>
                <select wire:model="attachEventId" class="field-input text-xs">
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
                <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Date / Time Position</x-atoms.label>
                <input type="text" wire:model.defer="attachEventDateLabel" class="field-input text-xs" placeholder="e.g. 500 Before Fall, Age of Myth" />
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-atoms.button type="button" wire:click="$set('showAttachEventModal', false)" variant="secondary">Cancel</x-atoms.button>
                <x-atoms.button type="button" wire:click="attachExistingEvent" variant="primary">Link to Timeline</x-atoms.button>
            </div>
        </div>
    </div>
@endif
