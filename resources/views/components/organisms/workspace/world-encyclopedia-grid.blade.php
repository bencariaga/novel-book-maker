@props ([
    'currentEntityList',
    'categoryTitle',
    'worldCategory',
])

<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h3 class="font-display text-xl font-bold text-slate-900 dark:text-slate-100">{{ $categoryTitle }} ({{ $currentEntityList->count() }})</h3>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($currentEntityList as $entry)
            <div class="surface-card flex flex-col justify-between space-y-3 p-5">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <h4 class="text-base font-bold text-slate-900 dark:text-slate-100">{{ $entry->name }}</h4>
                        <button type="button" wire:click="deleteWorldEntity('{{ rtrim($worldCategory, 's') }}', {{ $entry->id }})" wire:confirm="Delete {{ $entry->name }} from franchise lore?" class="p-1 text-slate-400 hover:text-rose-500">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </button>
                    </div>
                    @if ($entry->slug)
                        <span class="font-mono text-[10px] tracking-wider text-slate-400 uppercase">{{ $entry->slug }}</span>
                    @endif
                    <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ $entry->description ?: 'No detailed lore notes entered.' }}</p>
                </div>
                <div class="border-t border-slate-100 pt-2 text-[10px] text-slate-400 dark:border-slate-800">
                    <span>Franchise Canon Entity</span>
                </div>
            </div>
        @empty
            <div class="col-span-full">
                <x-molecules.empty-state title="No records found" description="Expand your fictional realm by adding new worldbuilding lore." icon="fa-book-bookmark" />
            </div>
        @endforelse
    </div>
</div>
