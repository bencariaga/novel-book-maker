    @php
        $activeCharacters = $characters->filter(fn ($character) => $character->status?->value === 'active')->count();
        $featuredCharacters = $characters->filter(fn ($character) => $character->novels->isNotEmpty())->count();
    @endphp

    <div class="space-y-6">
        <header class="surface-panel p-5 sm:p-7">
            <div class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
                <div>
                    <p class="page-kicker">Character bible</p>
                    <h1 class="page-title mt-3">Characters</h1>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('dashboard') }}" class="secondary-button"
                        ><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
                    <button type="button" wire:click="$set('showCreateForm', true)" class="primary-button">
                        <i class="fa-solid fa-plus"></i> New character
                    </button>
                </div>
            </div>
        </header>

        @if ($showCreateForm)
            <section class="surface-card p-5 sm:p-6">
                <div class="grid gap-4 md:grid-cols-[1fr_1fr_1fr_auto] md:items-end">
                    <div>
                        <label for="character-name" class="text-xs font-bold text-slate-500 dark:text-slate-400">Name</label>
                        <input id="character-name" type="text" wire:model="name" class="field-input mt-1.5" placeholder="Character name" />
                        @error('name') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="character-franchise" class="text-xs font-bold text-slate-500 dark:text-slate-400">Franchise</label>
                        <select id="character-franchise" wire:model="franchiseId" class="field-input mt-1.5">
                            <option value="">Select franchise</option>
                            @foreach (auth()->user()->franchises()->orderBy('name')->get(['id', 'name']) as $franchise)
                                <option value="{{ $franchise->id }}">{{ $franchise->name }}</option>
                            @endforeach
                        </select>
                        @error('franchiseId') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="character-summary" class="text-xs font-bold text-slate-500 dark:text-slate-400">Summary</label>
                        <input id="character-summary" type="text" wire:model="summary" class="field-input mt-1.5" placeholder="Optional summary" />
                    </div>
                    <div class="flex gap-2">
                        <button
                            type="button"
                            wire:click="createCharacter"
                            wire:loading.attr="disabled"
                            wire:target="createCharacter"
                            class="primary-button"
                        >
                            <span wire:loading.remove wire:target="createCharacter">Create</span>
                            <span wire:loading wire:target="createCharacter">Creating...</span>
                        </button>
                        <button type="button" wire:click="$set('showCreateForm', false)" class="secondary-button">Cancel</button>
                    </div>
                </div>
            </section>
        @endif

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="surface-card p-5">
                <div class="flex items-center justify-between text-sm text-slate-500 dark:text-slate-400">
                    <span>Total</span>
                    <i class="fa-solid fa-user-group text-teal-700 dark:text-teal-400"></i>
                </div>
                <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                    {{ $characters->count() }}
                </p>
            </div>

            <div class="surface-card p-5">
                <div class="flex items-center justify-between text-sm text-slate-500 dark:text-slate-400">
                    <span>Active</span>
                    <i class="fa-solid fa-circle-dot text-teal-700 dark:text-teal-400"></i>
                </div>
                <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                    {{ $activeCharacters }}
                </p>
            </div>

            <div class="surface-card p-5">
                <div class="flex items-center justify-between text-sm text-slate-500 dark:text-slate-400">
                    <span>Featured</span>
                    <i class="fa-solid fa-star text-teal-700 dark:text-teal-400"></i>
                </div>
                <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                    {{ $featuredCharacters }}
                </p>
            </div>

            <div class="surface-card p-5">
                <div class="flex items-center justify-between text-sm text-slate-500 dark:text-slate-400">
                    <span>Franchises</span>
                    <i class="fa-solid fa-bookmark text-teal-700 dark:text-teal-400"></i>
                </div>
                <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                    {{ $characters->pluck('franchise_id')->filter()->unique()->count() }}
                </p>
            </div>
        </div>

        <section class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="page-kicker">Cast</p>
                    <h2 class="font-display mt-2 text-3xl font-semibold text-slate-900 dark:text-slate-100">
                        Living characters
                    </h2>
                </div>
                <span class="text-sm text-slate-400">{{ $characters->count() }} entries</span>
            </div>

            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                @forelse ($characters as $character)
                    <a
                        href="{{ route('characters.show', $character) }}"
                        class="group surface-card p-5 hover:-translate-y-0.5 hover:border-teal-200 dark:hover:border-teal-700"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-teal-50 text-lg font-semibold text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">
                                    {{ Str::limit($character->name, 1, '') ?: 'C' }}
                                </span>

                                <div class="min-w-0">
                                    <h3 class="font-display text-2xl font-semibold text-slate-900 dark:text-slate-100">
                                        {{ $character->name }}
                                    </h3>
                                    <p class="text-sm text-slate-500 dark:text-slate-400">
                                        {{ $character->franchise?->name ?? 'Standalone' }}
                                    </p>
                                </div>
                            </div>

                            <i class="fa-solid fa-arrow-up-right-from-square text-slate-300 transition group-hover:text-teal-700 dark:text-slate-500"></i>
                        </div>

                        <p class="mt-5 line-clamp-3 text-sm leading-6 text-slate-600 dark:text-slate-300">
                            {{ $character->summary ?: 'No summary yet.' }}
                        </p>

                        <div class="mt-5 flex items-center justify-between gap-3 border-t border-slate-200 pt-4 dark:border-slate-700">
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                <i class="fa-solid fa-book mr-1.5"></i>{{ $character->novels->count() }} appearances
                            </span>
                            <span class="chip">{{ $character->status?->value ?? 'unknown' }}</span>
                        </div>
                    </a>
                @empty
                    <div class="md:col-span-2 xl:col-span-3">
                        <x-molecules.empty-state
                            title="No characters yet"
                            description="Start with a cast member, then build their profile, traits, and relationships."
                            icon="fa-user-pen"
                        />
                    </div>
                @endforelse
            </div>
        </section>
    </div>
