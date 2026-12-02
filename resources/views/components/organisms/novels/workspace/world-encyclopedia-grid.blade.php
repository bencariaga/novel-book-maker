@props(['currentEntityList', 'categoryTitle', 'worldCategory', 'worldSearch' => ''])

<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h3 class="font-display text-xl font-bold text-slate-900 dark:text-slate-100">{{ $categoryTitle }}
            ({{ $currentEntityList->count() }})</h3>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($currentEntityList as $entry)
            <div class="surface-card flex flex-col justify-between space-y-3 p-5">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <h4 class="text-base font-bold text-slate-900 dark:text-slate-100">{{ $entry->name }}</h4>
                        <button type="button"
                            wire:click="deleteWorldEntity('{{ rtrim($worldCategory, 's') }}', {{ $entry->id }})"
                            wire:confirm="Delete {{ $entry->name }} from franchise lore?"
                            class="p-1 text-slate-400 hover:text-rose-500">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </button>
                    </div>
                    @if ($entry->slug)
                        <span
                            class="font-mono text-[10px] uppercase tracking-wider text-slate-400">{{ $entry->slug }}</span>
                    @endif
                    <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                        {{ $entry->description ?: 'No detailed lore notes entered.' }}</p>
                </div>
                <div class="border-t border-slate-100 pt-2 text-[10px] text-slate-400 dark:border-slate-800">
                    <span>Franchise Canon Entity</span>
                </div>
            </div>
        @empty
            <div class="col-span-full">
                @if ($worldSearch !== '')
                    <div class="surface-card p-10 text-center text-slate-500">
                        <i class="fa-solid fa-magnifying-glass mb-3 text-3xl text-slate-300 dark:text-slate-600"></i>
                        <h4 class="font-display text-lg font-bold text-slate-700 dark:text-slate-300">No
                            {{ strtolower($categoryTitle) }} match your search</h4>
                        <p class="mx-auto mt-1 max-w-sm text-xs text-slate-400">No lore entries match the search term
                            "{{ $worldSearch }}".</p>
                        <div class="mt-4">
                            <button type="button" wire:click="resetWorldSearch"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white/80 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                                <i class="fa-solid fa-xmark text-[11px]" aria-hidden="true"></i>
                                Clear search
                            </button>
                        </div>
                    </div>
                @else
                    <div class="surface-card p-10 text-center text-slate-500">
                        <i class="fa-solid fa-book-bookmark mb-3 text-3xl text-slate-300 dark:text-slate-600"></i>
                        <h4 class="font-display text-lg font-bold text-slate-700 dark:text-slate-300">No records found
                        </h4>
                        <p class="mx-auto mt-1 max-w-sm text-xs text-slate-400">Expand your fictional realm by adding
                            new worldbuilding lore.</p>
                        <div class="mt-4">
                            <x-atoms.button type="button" wire:click="$set('showNewWorldEntityModal', true)"
                                variant="primary" icon="fa-plus">
                                Add First Record
                            </x-atoms.button>
                        </div>
                    </div>
                @endif
            </div>
        @endforelse
    </div>
</div>
