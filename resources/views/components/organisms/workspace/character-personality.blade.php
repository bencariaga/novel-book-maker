@props ([
    'selectedCharacter',
])

<div class="space-y-4">
    <div class="rounded-lg bg-teal-50/70 p-3 text-xs text-teal-900 dark:bg-teal-950/30 dark:text-teal-200">
        <i class="fa-solid fa-brain mr-1.5"></i>
        Capture how {{ $selectedCharacter->name }} thinks, acts under pressure, and presents to the world.
    </div>

    <div class="space-y-1">
        <x-atoms.label>Personality Overview</x-atoms.label>
        <textarea wire:model.defer="charPersonalityOverview" rows="3" class="field-input text-sm" placeholder="General temperament, behavioral tendencies, social posture..."></textarea>
    </div>

    <div class="space-y-1">
        <x-atoms.label>Temperament & Emotional Patterns</x-atoms.label>
        <textarea wire:model.defer="charPersonalityTemperament" rows="3" class="field-input text-sm" placeholder="How do they react to fear, anger, betrayal, or victory?"></textarea>
    </div>

    <div class="space-y-1">
        <x-atoms.label>Mannerisms & Speech Habits</x-atoms.label>
        <textarea wire:model.defer="charPersonalityMannerisms" rows="3" class="field-input text-sm" placeholder="Physical ticks, cadence of speech, recurring phrases, gestures..."></textarea>
    </div>

    <div class="flex justify-end pt-2">
        <x-atoms.button type="button" wire:click="saveCharacterPersonality" variant="primary" icon="fa-floppy-disk">Save Personality Details</x-atoms.button>
    </div>
</div>
