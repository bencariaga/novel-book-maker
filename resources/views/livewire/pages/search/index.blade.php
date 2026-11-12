<div class="space-y-6">
    <header class="surface-panel p-5 sm:p-7">
        <div class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
            <div>
                <p class="page-kicker">Research & discovery</p>
                <h1 class="page-title mt-3">Search your story universe</h1>
                <p class="mt-3 max-w-2xl text-sm text-slate-600 dark:text-slate-300">
                    Jump quickly between novels, characters, settings, and worldbuilding references without leaving your
                    writing flow.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <span class="chip">Live index</span>
                <span class="chip">Quick lookup</span>
            </div>
        </div>
    </header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="surface-card p-4">
            <p class="text-xs font-semibold tracking-[0.18em] text-slate-500 uppercase">Franchises</p>
            <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">Browse</p>
        </div>
        <div class="surface-card p-4">
            <p class="text-xs font-semibold tracking-[0.18em] text-slate-500 uppercase">Novels</p>
            <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">Write</p>
        </div>
        <div class="surface-card p-4">
            <p class="text-xs font-semibold tracking-[0.18em] text-slate-500 uppercase">Characters</p>
            <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">Track</p>
        </div>
        <div class="surface-card p-4">
            <p class="text-xs font-semibold tracking-[0.18em] text-slate-500 uppercase">Settings</p>
            <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">Map</p>
        </div>
    </div>

    <div class="surface-card p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end">
            <div class="flex-1">
                <label for="search-query" class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300"
                    >Search your franchise universe</label>
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-slate-400"></i>
                    <input
                        id="search-query"
                        type="text"
                        wire:model.live.debounce.250ms="query"
                        placeholder="Search novels, characters, settings, and franchises..."
                        class="field-input pl-11 text-sm"
                    />
                </div>
            </div>

            <div class="lg:w-56">
                <label for="entity-filter" class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300"
                    >Filter</label>
                <select id="entity-filter" wire:model.live="entity" class="field-input text-sm">
                    <option value="all">All</option>
                    <option value="franchises">Franchises</option>
                    <option value="novels">Novels</option>
                    <option value="characters">Characters</option>
                    <option value="settings">Settings</option>
                </select>
            </div>

            <div class="lg:w-56">
                <label for="sort-filter" class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300"
                    >Sort</label>
                <select id="sort-filter" wire:model.live="sort" class="field-input text-sm">
                    <option value="relevance">Relevance</option>
                    <option value="name">Name</option>
                    <option value="latest">Latest</option>
                </select>
            </div>
        </div>
    </div>

    @if ($query === '')
        <div class="surface-card p-8 text-center text-slate-600 dark:text-slate-300">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-teal-50 text-xl text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">
                <i class="fa-solid fa-book-open"></i>
            </div>
            <h2 class="mt-4 text-xl font-semibold text-slate-900 dark:text-slate-100">
                Start exploring your creative universe
            </h2>
            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                Search for a character, a place, a story idea, or a franchise to jump back into the right context.
            </p>
        </div>
    @else
        @php
            $groups = $results instanceof \Illuminate\Pagination\LengthAwarePaginator
                ? ['results' => $results]
                : $results;
        @endphp

        @if ($results instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <div class="space-y-3">
                @forelse ($results as $result)
                    <div class="surface-card p-4 hover:border-teal-200 dark:hover:border-teal-900/60">
                        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                            <div>
                                <div class="mb-2 inline-flex rounded-full bg-teal-50 px-2.5 py-1 text-[11px] font-semibold tracking-[0.14em] text-teal-700 uppercase dark:bg-teal-950/60 dark:text-teal-300">
                                    {{ class_basename($result::class) }}
                                </div>
                                <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100">
                                    @if ($result instanceof \App\Models\Franchise)
                                        <a
                                            href="{{ '/franchises/' . $result->slug }}"
                                            class="text-slate-900 hover:text-teal-700 dark:text-slate-100 dark:hover:text-teal-300"
                                        >{{ $result->name }}</a>
                                    @elseif ($result instanceof \App\Models\Novel)
                                        <a
                                            href="{{ '/novels/' . $result->slug }}"
                                            class="text-slate-900 hover:text-teal-700 dark:text-slate-100 dark:hover:text-teal-300"
                                        >{{ $result->title }}</a>
                                    @elseif ($result instanceof \App\Models\Character)
                                        <a
                                            href="{{ '/characters/' . $result->id }}"
                                            class="text-slate-900 hover:text-teal-700 dark:text-slate-100 dark:hover:text-teal-300"
                                        >{{ $result->name }}</a>
                                    @elseif ($result instanceof \App\Models\Setting)
                                        <a
                                            href="{{ '/franchises/' . $result->franchise->slug . '/worldbuilding' }}"
                                            class="text-slate-900 hover:text-teal-700 dark:text-slate-100 dark:hover:text-teal-300"
                                        >{{ $result->name }}</a>
                                    @endif
                                </h3>
                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                    @if ($result instanceof \App\Models\Franchise)
                                        {{ $result->description ?? 'Franchise overview' }}
                                    @elseif ($result instanceof \App\Models\Novel)
                                        {{ $result->subtitle ?? $result->blurb ?? 'Novel entry' }}
                                    @elseif ($result instanceof \App\Models\Character)
                                        {{ $result->summary ?? 'Character profile' }}
                                    @elseif ($result instanceof \App\Models\Setting)
                                        {{ $result->summary ?? $result->description ?? 'Setting detail' }}
                                    @endif
                                </p>
                            </div>

                            <div class="text-sm text-slate-500 dark:text-slate-400">
                                @if ($result->franchise)
                                    {{ $result->franchise->name }}
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="surface-card p-8 text-center text-slate-600 dark:text-slate-300">
                        No matching entries were found for “{{ $query }}”. Try another title, character name, or
                        location.
                    </div>
                @endforelse
            </div>

            <div class="mt-6">{{ $results->links() }}</div>
        @else
            @foreach ($groups as $section => $items)
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-slate-900 capitalize dark:text-slate-100">
                            {{ $section }}
                        </h2>
                        @if ($items->isNotEmpty())
                            <a
                                href="{{ '/search?query=' . urlencode($query) . '&entity=' . urlencode($section) }}"
                                class="text-sm font-medium text-teal-700 hover:text-teal-800 dark:text-teal-300 dark:hover:text-teal-200"
                            >View all</a>
                        @endif
                    </div>

                    @forelse ($items as $item)
                        <div class="surface-card p-4">
                            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                                <div>
                                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">
                                        @if ($item instanceof \App\Models\Franchise)
                                            <a
                                                href="{{ '/franchises/' . $item->slug }}"
                                                class="text-slate-900 hover:text-teal-700 dark:text-slate-100 dark:hover:text-teal-300"
                                            >{{ $item->name }}</a>
                                        @elseif ($item instanceof \App\Models\Novel)
                                            <a
                                                href="{{ '/novels/' . $item->slug }}"
                                                class="text-slate-900 hover:text-teal-700 dark:text-slate-100 dark:hover:text-teal-300"
                                            >{{ $item->title }}</a>
                                        @elseif ($item instanceof \App\Models\Character)
                                            <a
                                                href="{{ '/characters/' . $item->id }}"
                                                class="text-slate-900 hover:text-teal-700 dark:text-slate-100 dark:hover:text-teal-300"
                                            >{{ $item->name }}</a>
                                        @elseif ($item instanceof \App\Models\Setting)
                                            <a
                                                href="{{ '/franchises/' . $item->franchise->slug . '/worldbuilding' }}"
                                                class="text-slate-900 hover:text-teal-700 dark:text-slate-100 dark:hover:text-teal-300"
                                            >{{ $item->name }}</a>
                                        @endif
                                    </h3>
                                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                        @if ($item instanceof \App\Models\Franchise)
                                            {{ $item->description ?? 'Franchise overview' }}
                                        @elseif ($item instanceof \App\Models\Novel)
                                            {{ $item->subtitle ?? $item->blurb ?? 'Novel entry' }}
                                        @elseif ($item instanceof \App\Models\Character)
                                            {{ $item->summary ?? 'Character profile' }}
                                        @elseif ($item instanceof \App\Models\Setting)
                                            {{ $item->summary ?? $item->description ?? 'Setting detail' }}
                                        @endif
                                    </p>
                                </div>
                                <span class="text-[11px] font-semibold tracking-[0.16em] text-slate-500 uppercase dark:text-slate-400">
                                    {{ class_basename($item::class) }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-5 text-sm text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                            No {{ $section }} matched your search.
                        </div>
                    @endforelse
                </div>
            @endforeach
        @endif
    @endif
</div>
