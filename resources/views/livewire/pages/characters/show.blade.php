<div class="min-h-screen bg-[#f6f3ee] dark:bg-[#121518]">
    <div class="mx-auto max-w-7xl px-4 py-8 lg:px-6">
        <header class="mb-8 rounded-3xl border border-slate-200 bg-white/80 p-5 shadow-sm shadow-slate-200/40 backdrop-blur dark:border-slate-800 dark:bg-slate-900/80 dark:shadow-none">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-center gap-4">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-teal-50 text-2xl font-semibold text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">
                        {{ Str::limit($character->name, 1, '') ?: 'C' }}
                    </span>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-teal-700 dark:text-teal-400">
                            {{ $character->franchise?->name ?? 'Franchise' }}
                        </p>
                        <h1 class="mt-2 font-display text-4xl font-semibold tracking-tight text-slate-900 dark:text-white">
                            {{ $character->name }}
                        </h1>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('characters.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <i class="fa-solid fa-arrow-left mr-2"></i>
                        All characters
                    </a>

                    <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-teal-900/20 transition hover:bg-teal-800">
                        <i class="fa-solid fa-pen"></i>
                        Edit
                    </button>
                </div>
            </div>
        </header>

        <div class="grid gap-6 xl:grid-cols-[1.4fr_0.9fr]">
            <main class="space-y-6">
                <section class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <x-atoms.eyebrow>Overview</x-atoms.eyebrow>
                    <p class="mt-4 text-base leading-7 text-slate-700 dark:text-slate-300">
                        {{ $character->summary ?: 'This character does not yet have a written overview.' }}
                    </p>
                </section>

                <section class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <x-atoms.eyebrow>Core profile</x-atoms.eyebrow>

                    <div class="mt-5 grid gap-4 md:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Status</p>
                            <p class="mt-2 text-lg font-semibold text-slate-900 dark:text-white">{{ $character->status?->value ?? 'unknown' }}</p>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Alias</p>
                            <p class="mt-2 text-lg font-semibold text-slate-900 dark:text-white">{{ $character->alias ?? 'No alias recorded' }}</p>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Full name</p>
                            <p class="mt-2 text-lg font-semibold text-slate-900 dark:text-white">{{ $character->full_name ?? 'Not provided' }}</p>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Novel appearances</p>
                            <p class="mt-2 text-lg font-semibold text-slate-900 dark:text-white">{{ $character->novels->count() }}</p>
                        </div>
                    </div>
                </section>

                @if ($character->traits->isNotEmpty())
                    <section class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <x-atoms.eyebrow>Traits</x-atoms.eyebrow>
                        <div class="mt-5 flex flex-wrap gap-2">
                            @foreach ($character->traits as $trait)
                                <span class="rounded-full bg-teal-50 px-3 py-1.5 text-sm font-medium text-teal-800 dark:bg-teal-950/60 dark:text-teal-300">
                                    {{ $trait->name }}
                                </span>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($character->relationships->isNotEmpty())
                    <section class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <x-atoms.eyebrow>Relationships</x-atoms.eyebrow>

                        <div class="mt-5 space-y-3">
                            @foreach ($character->relationships as $relationship)
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                                    <p class="font-semibold text-slate-900 dark:text-white">
                                        {{ $relationship->relatedCharacter?->name ?? 'Unknown character' }}
                                    </p>
                                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                        {{ $relationship->relationship_type }} · {{ $relationship->relationship_status }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($character->organizations->isNotEmpty())
                    <section class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <x-atoms.eyebrow>Organizations</x-atoms.eyebrow>
                        <div class="mt-5 flex flex-wrap gap-2">
                            @foreach ($character->organizations as $link)
                                <span class="rounded-full bg-sky-50 px-3 py-1.5 text-sm font-medium text-sky-800 dark:bg-sky-950/60 dark:text-sky-300">
                                    {{ $link->organization?->name ?? 'Organization' }}
                                </span>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($character->histories->isNotEmpty())
                    <section class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <x-atoms.eyebrow>History</x-atoms.eyebrow>
                        <div class="mt-5 space-y-3">
                            @foreach ($character->histories as $history)
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                                    <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $history->title ?? 'Timeline note' }}</p>
                                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $history->description }}</p>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($character->trivia->isNotEmpty())
                    <section class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <x-atoms.eyebrow>Trivia</x-atoms.eyebrow>
                        <div class="mt-5 space-y-3">
                            @foreach ($character->trivia as $fact)
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                                    @if ($fact->title)
                                        <p class="font-semibold text-slate-900 dark:text-white">{{ $fact->title }}</p>
                                    @endif
                                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $fact->description }}</p>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($character->inspirationLinks->isNotEmpty())
                    <section class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <x-atoms.eyebrow>Inspirations</x-atoms.eyebrow>
                        <div class="mt-5 space-y-3">
                            @foreach ($character->inspirationLinks as $link)
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                                    <p class="font-semibold text-slate-900 dark:text-white">{{ $link->inspiration?->title ?? 'Referenced inspiration' }}</p>
                                    @if ($link->description)
                                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $link->description }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            </main>

            <aside class="space-y-6">
                <div class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <x-atoms.eyebrow>Quick facts</x-atoms.eyebrow>

                    <div class="mt-5 space-y-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Goals</p>
                            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $character->goals->isNotEmpty() ? $character->goals->first()->description : 'No goals recorded yet.' }}</p>
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Fears</p>
                            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $character->fears->isNotEmpty() ? $character->fears->first()->description : 'No fears recorded yet.' }}</p>
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Desires</p>
                            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $character->desires->isNotEmpty() ? $character->desires->first()->description : 'No desires recorded yet.' }}</p>
                        </div>
                    </div>
                </div>

                @if ($character->items->isNotEmpty())
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <x-atoms.eyebrow>Items</x-atoms.eyebrow>
                        <ul class="mt-5 space-y-3">
                            @foreach ($character->items as $item)
                                <li class="rounded-2xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-200">
                                    {{ $item->item?->name ?? 'Item' }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($character->tags->isNotEmpty())
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <x-atoms.eyebrow>Tags</x-atoms.eyebrow>
                        <div class="mt-5 flex flex-wrap gap-2">
                            @foreach ($character->tags as $tag)
                                <span class="rounded-full bg-violet-50 px-3 py-1.5 text-sm font-medium text-violet-800 dark:bg-violet-950/60 dark:text-violet-300">
                                    {{ $tag->name }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($character->novels->isNotEmpty())
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <x-atoms.eyebrow>Novel appearances</x-atoms.eyebrow>

                        <ul class="mt-5 space-y-3">
                            @foreach ($character->novels as $novel)
                                <li class="rounded-2xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-200">
                                    {{ $novel->title }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</div>
