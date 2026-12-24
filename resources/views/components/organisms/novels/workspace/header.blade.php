@props ([
    'novel',
    'activeTab' => 'editor',
    'progressPercent' => 0,
    'totalWords' => 0,
    'saveStatus' => 'saved',
    'saveNotification' => '',
])

<header {{ $attributes->class(['surface-panel flex flex-col gap-4 p-4 sm:p-5 md:flex-row md:items-center md:justify-between']) }}>
    <div class="flex min-w-0 items-center gap-3 sm:gap-4">
        <a href="{{ route('dashboard') }}" wire:navigate class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 hover:bg-teal-50 hover:text-teal-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-teal-950 dark:hover:text-teal-400" title="Return to Dashboard">
            <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
            <span class="sr-only">Return to Dashboard</span>
        </a>

        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[10px] font-bold tracking-wider text-teal-700 uppercase sm:text-xs dark:text-teal-400">{{ $novel->franchise?->name ?? 'Standalone Project' }}</span>
                @if ($novel->genre)
                    <span class="text-xs text-slate-500 dark:text-slate-400">· {{ $novel->genre }}</span>
                @endif
            </div>
            <h1 class="font-display truncate text-xl font-bold tracking-tight text-slate-900 sm:text-2xl lg:text-3xl dark:text-slate-100">{{ $novel->title }}</h1>
        </div>
    </div>

    <div class="grid w-full grid-cols-2 gap-2 md:flex md:w-auto md:flex-wrap md:items-center md:justify-end md:gap-3">
        <div class="col-span-2 flex items-center gap-3 justify-self-start rounded-2xl border border-slate-200/80 bg-white/80 px-3.5 py-1.5 shadow-xs md:col-span-1 md:justify-self-auto dark:border-slate-800 dark:bg-slate-900/80">
            <div class="relative flex h-8 w-8 items-center justify-center">
                <svg class="h-8 w-8 -rotate-90" viewBox="0 0 36 36" aria-hidden="true">
                    <path class="text-slate-200 dark:text-slate-800" stroke-width="3.2" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                    <path class="text-teal-600 dark:text-teal-400" stroke-dasharray="{{ $progressPercent }}, 100" stroke-width="3.2" stroke-linecap="round" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                </svg>
                <span class="absolute text-[9px] font-bold">{{ $progressPercent }}%</span>
            </div>
            <div>
                <div class="text-[10px] font-bold tracking-wider text-slate-500 uppercase dark:text-slate-400">Total Words</div>
                <div class="text-xs font-bold text-slate-900 dark:text-slate-100">
                    {{ number_format($totalWords) }}
                    <span class="text-[10px] font-normal text-slate-500 dark:text-slate-400">/ {{ number_format($novel->target_words) }}</span>
                </div>
            </div>
        </div>

        <div
            role="status"
            aria-live="polite"
            aria-atomic="true"
            class="flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-semibold {{
                match ($saveStatus) {
                    'saving' => 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
                    'error' => 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300',
                    'unsaved' => 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
                    default => 'border-teal-200 bg-teal-50 text-teal-700 dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300',
                }
            }}"
        >
            @if ($saveStatus === 'saving')
                <i class="fa-solid fa-floppy-disk text-[10px]" aria-hidden="true"></i>
                <span>Saving...</span>
            @elseif ($saveStatus === 'error')
                <i class="fa-solid fa-triangle-exclamation text-[10px]" aria-hidden="true"></i>
                <span>Save Error</span>
            @elseif ($saveStatus === 'unsaved')
                <i class="fa-regular fa-circle text-[10px]" aria-hidden="true"></i>
                <span>{{ $saveNotification ?: 'Unsaved changes' }}</span>
            @else
                <i class="fa-solid fa-check text-[10px]" aria-hidden="true"></i>
                <span>{{ $saveNotification ?: 'All changes saved' }}</span>
            @endif
        </div>

        @if ($activeTab === 'editor')
            <x-atoms.button
                type="button"
                id="writing-focus-toggle"
                @click="
                    distractionFree = true;
                    $nextTick(() => document.getElementById('writing-focus-exit')?.focus());
                "
                x-bind:aria-pressed="distractionFree"
                variant="secondary"
                icon="fa-expand"
            >
                Focus
            </x-atoms.button>
        @endif

        <x-atoms.button type="button" wire:click="analyzeManuscriptFrequency" variant="secondary" icon="fa-chart-bar">Word Frequency</x-atoms.button>

        <a href="{{ route('novels.show', $novel) }}" wire:navigate class="secondary-button px-3 py-2 text-xs">
            <i class="fa-solid fa-eye text-xs" aria-hidden="true"></i>
            Overview
        </a>
    </div>
</header>
