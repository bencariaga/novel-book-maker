@props ([
    'selectedCharacter',
])

<div class="space-y-6">
    {{-- Motivation Addition Form --}}
    <div class="space-y-3 rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/60">
        <h4 class="text-xs font-bold tracking-wider text-slate-500 uppercase">
            <i class="fa-solid fa-plus-circle mr-1 text-teal-600"></i>
            Add Motivational Factor
        </h4>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="space-y-1">
                <x-atoms.label>Category</x-atoms.label>
                <select wire:model="newMotivationType" class="field-input text-xs">
                    <option value="goal">Goal (Concrete Objective)</option>
                    <option value="desire">Desire (Core Want)</option>
                    <option value="fear">Fear (Core Dread / Ghost)</option>
                    <option value="value">Value (Moral Principle)</option>
                    <option value="strength">Strength (Advantage)</option>
                    <option value="flaw">Flaw (Internal Blindspot)</option>
                </select>
            </div>
            <div class="space-y-1 sm:col-span-2">
                <x-atoms.label>Title / Key Idea</x-atoms.label>
                <input type="text" wire:model.defer="newMotivationTitle" class="field-input text-xs" placeholder="e.g. Find proof of the conspiracy" />
                @error ('newMotivationTitle')
                    <p class="text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <div class="space-y-1">
            <x-atoms.label>Description & Context (Optional)</x-atoms.label>
            <textarea wire:model.defer="newMotivationDescription" rows="2" class="field-input text-xs" placeholder="Why does this matter? How does it affect choices in the story?"></textarea>
        </div>
        <div class="flex justify-end">
            <x-atoms.button type="button" wire:click="addCharacterMotivation" variant="primary" size="sm" icon="fa-plus">Add Factor</x-atoms.button>
        </div>
    </div>

    {{-- Grouped Motivation Lists --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        {{-- Goals --}}
        <div class="surface-card space-y-2 p-4">
            <h5 class="flex items-center justify-between text-xs font-bold text-teal-700 dark:text-teal-400">
                <span>
                    <i class="fa-solid fa-flag-checkered mr-1.5"></i>
                    Goals ({{ $selectedCharacter->goals->count() }})
                </span>
            </h5>
            @forelse ($selectedCharacter->goals as $item)
                <div class="flex items-start justify-between rounded-lg border border-slate-200/80 p-2 text-xs dark:border-slate-800">
                    <div>
                        <p class="font-bold text-slate-800 dark:text-slate-200">{{ $item->title }}</p>
                        @if ($item->description)
                            <p class="mt-0.5 text-[11px] text-slate-500">{{ $item->description }}</p>
                        @endif
                    </div>
                    <button type="button" wire:click="deleteCharacterMotivation('goal', {{ $item->id }})" class="ml-2 text-slate-400 hover:text-rose-500">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>
            @empty
                <p class="text-[11px] text-slate-400 italic">No concrete goals recorded.</p>
            @endforelse
        </div>

        {{-- Desires --}}
        <div class="surface-card space-y-2 p-4">
            <h5 class="flex items-center justify-between text-xs font-bold text-indigo-700 dark:text-indigo-400">
                <span>
                    <i class="fa-solid fa-heart mr-1.5"></i>
                    Desires ({{ $selectedCharacter->desires->count() }})
                </span>
            </h5>
            @forelse ($selectedCharacter->desires as $item)
                <div class="flex items-start justify-between rounded-lg border border-slate-200/80 p-2 text-xs dark:border-slate-800">
                    <div>
                        <p class="font-bold text-slate-800 dark:text-slate-200">{{ $item->title }}</p>
                        @if ($item->description)
                            <p class="mt-0.5 text-[11px] text-slate-500">{{ $item->description }}</p>
                        @endif
                    </div>
                    <button type="button" wire:click="deleteCharacterMotivation('desire', {{ $item->id }})" class="ml-2 text-slate-400 hover:text-rose-500">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>
            @empty
                <p class="text-[11px] text-slate-400 italic">No desires recorded.</p>
            @endforelse
        </div>

        {{-- Fears --}}
        <div class="surface-card space-y-2 p-4">
            <h5 class="flex items-center justify-between text-xs font-bold text-rose-700 dark:text-rose-400">
                <span>
                    <i class="fa-solid fa-skull mr-1.5"></i>
                    Fears & Wounds ({{ $selectedCharacter->fears->count() }})
                </span>
            </h5>
            @forelse ($selectedCharacter->fears as $item)
                <div class="flex items-start justify-between rounded-lg border border-slate-200/80 p-2 text-xs dark:border-slate-800">
                    <div>
                        <p class="font-bold text-slate-800 dark:text-slate-200">{{ $item->title }}</p>
                        @if ($item->description)
                            <p class="mt-0.5 text-[11px] text-slate-500">{{ $item->description }}</p>
                        @endif
                    </div>
                    <button type="button" wire:click="deleteCharacterMotivation('fear', {{ $item->id }})" class="ml-2 text-slate-400 hover:text-rose-500">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>
            @empty
                <p class="text-[11px] text-slate-400 italic">No fears recorded.</p>
            @endforelse
        </div>

        {{-- Strengths & Flaws --}}
        <div class="surface-card space-y-2 p-4">
            <h5 class="flex items-center justify-between text-xs font-bold text-amber-700 dark:text-amber-400">
                <span>
                    <i class="fa-solid fa-scale-balanced mr-1.5"></i>
                    Strengths & Flaws
                </span>
            </h5>
            @foreach ($selectedCharacter->strengths as $item)
                <div class="flex items-start justify-between rounded-lg border border-emerald-200/80 bg-emerald-50/30 p-2 text-xs dark:border-emerald-900 dark:bg-emerald-950/20">
                    <div>
                        <span class="text-[10px] font-bold text-emerald-700 uppercase dark:text-emerald-400">Strength:</span>
                        <p class="font-bold text-slate-800 dark:text-slate-200">{{ $item->title }}</p>
                    </div>
                    <button type="button" wire:click="deleteCharacterMotivation('strength', {{ $item->id }})" class="ml-2 text-slate-400 hover:text-rose-500">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>
            @endforeach
            @foreach ($selectedCharacter->flaws as $item)
                <div class="flex items-start justify-between rounded-lg border border-rose-200/80 bg-rose-50/30 p-2 text-xs dark:border-rose-900 dark:bg-rose-950/20">
                    <div>
                        <span class="text-[10px] font-bold text-rose-700 uppercase dark:text-rose-400">Flaw:</span>
                        <p class="font-bold text-slate-800 dark:text-slate-200">{{ $item->title }}</p>
                    </div>
                    <button type="button" wire:click="deleteCharacterMotivation('flaw', {{ $item->id }})" class="ml-2 text-slate-400 hover:text-rose-500">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>
            @endforeach
            @if ($selectedCharacter->strengths->isEmpty() && $selectedCharacter->flaws->isEmpty())
                <p class="text-[11px] text-slate-400 italic">No strengths or flaws recorded.</p>
            @endif
        </div>
    </div>
</div>
