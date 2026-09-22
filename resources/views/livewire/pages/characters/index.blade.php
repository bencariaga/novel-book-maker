<div class="min-h-screen bg-[#f6f3ee] dark:bg-[#121518]">
    <div class="mx-auto max-w-7xl px-4 py-8 lg:px-6">
        <header class="mb-8 flex flex-col gap-4 rounded-3xl border border-slate-200 bg-white/80 p-5 shadow-sm shadow-slate-200/40 backdrop-blur dark:border-slate-800 dark:bg-slate-900/80 dark:shadow-none lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-teal-700 dark:text-teal-400">Character Bible</p>
                <h1 class="mt-2 font-display text-4xl font-semibold tracking-tight text-slate-900 dark:text-white">Characters</h1>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <i class="fa-solid fa-arrow-left mr-2"></i>
                    Dashboard
                </a>

                <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-teal-900/20 transition hover:bg-teal-800">
                    <i class="fa-solid fa-plus"></i>
                    New character
                </button>
            </div>
        </header>

        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($characters as $character)
                <a href="{{ route('characters.show', $character) }}" class="group rounded-3xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/40 transition hover:-translate-y-0.5 hover:border-teal-300 hover:shadow-xl dark:border-slate-800 dark:bg-slate-900 dark:shadow-none dark:hover:border-teal-700">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-teal-50 text-lg font-semibold text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">
                                {{ Str::limit($character->name, 1, '') ?: 'C' }}
                            </span>

                            <div>
                                <h2 class="font-display text-2xl font-semibold text-slate-900 dark:text-white">{{ $character->name }}</h2>
                                <p class="text-sm text-slate-500 dark:text-slate-400">{{ $character->franchise?->name }}</p>
                            </div>
                        </div>

                        <i class="fa-solid fa-arrow-up-right-from-square text-slate-300 transition group-hover:text-teal-700 dark:text-slate-500"></i>
                    </div>

                    <p class="mt-5 line-clamp-3 text-sm leading-6 text-slate-600 dark:text-slate-300">
                        {{ $character->summary ?: 'No summary yet.' }}
                    </p>

                    <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                        <span><i class="fa-solid fa-book mr-1.5"></i>{{ $character->novels_count ?? $character->novels->count() }} appearances</span>
                        <span>{{ $character->status?->value ?? 'unknown' }}</span>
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
    </div>
</div>
