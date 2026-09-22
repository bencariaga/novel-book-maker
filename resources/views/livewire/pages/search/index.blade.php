<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end">
            <div class="flex-1">
                <label for="search-query" class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Search your franchise universe</label>
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input
                        id="search-query"
                        type="text"
                        wire:model.live.debounce.250ms="query"
                        placeholder="Search novels, characters, settings, and franchises..."
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-11 pr-4 text-sm text-slate-900 shadow-sm outline-none transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                </div>
            </div>

            <div class="lg:w-56">
                <label for="entity-filter" class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Filter</label>
                <select id="entity-filter" wire:model.live="entity" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-900 outline-none transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="all">All</option>
                    <option value="franchises">Franchises</option>
                    <option value="novels">Novels</option>
                    <option value="characters">Characters</option>
                    <option value="settings">Settings</option>
                </select>
            </div>

            <div class="lg:w-56">
                <label for="sort-filter" class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Sort</label>
                <select id="sort-filter" wire:model.live="sort" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-900 outline-none transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="relevance">Relevance</option>
                    <option value="name">Name</option>
                    <option value="latest">Latest</option>
                </select>
            </div>
        </div>
    </div>

    @if ($query === '')
        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">
            Type a term to begin exploring your story universe.
        </div>
    @else

    @php
        $groups = $results instanceof \Illuminate\Pagination\LengthAwarePaginator
            ? [
                'results' => $results,
            ]
            : $results;
    @endphp

    @if ($results instanceof \Illuminate\Pagination\LengthAwarePaginator)
        <div class="space-y-3">
            @forelse ($results as $result)
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-cyan-200 hover:shadow-md dark:border-slate-700 dark:bg-slate-900">
                    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                        <div>
                            <div class="mb-2 inline-flex rounded-full bg-cyan-100 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-cyan-700 dark:bg-cyan-900/40 dark:text-cyan-200">
                                {{ class_basename($result::class) }}
                            </div>
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100">
                                @if ($result instanceof \App\Models\Franchise)
                                    <a href="{{ '/franchises/' . $result->slug }}" class="hover:text-cyan-600">{{ $result->name }}</a>
                                @elseif ($result instanceof \App\Models\Novel)
                                    <a href="{{ '/novels/' . $result->slug }}" class="hover:text-cyan-600">{{ $result->title }}</a>
                                @elseif ($result instanceof \App\Models\Character)
                                    <a href="{{ '/characters/' . $result->id }}" class="hover:text-cyan-600">{{ $result->name }}</a>
                                @elseif ($result instanceof \App\Models\Setting)
                                    <a href="{{ '/franchises/' . $result->franchise->slug . '/worldbuilding' }}" class="hover:text-cyan-600">{{ $result->name }}</a>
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
                <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                    No matching entries were found for “{{ $query }}”.
                </div>
            @endforelse
        </div>

        <div class="mt-6">
            {{ $results->links() }}
        </div>
    @else
        @foreach ($groups as $section => $items)
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold capitalize text-slate-900 dark:text-slate-100">{{ $section }}</h2>
                    @if ($items->isNotEmpty())
                        <a href="{{ '/search?query=' . urlencode($query) . '&entity=' . urlencode($section) }}" class="text-sm font-medium text-cyan-600 hover:text-cyan-700">View all</a>
                    @endif
                </div>

                @forelse ($items as $item)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                            <div>
                                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">
                                    @if ($item instanceof \App\Models\Franchise)
                                        <a href="{{ '/franchises/' . $item->slug }}" class="hover:text-cyan-600">{{ $item->name }}</a>
                                    @elseif ($item instanceof \App\Models\Novel)
                                        <a href="{{ '/novels/' . $item->slug }}" class="hover:text-cyan-600">{{ $item->title }}</a>
                                    @elseif ($item instanceof \App\Models\Character)
                                        <a href="{{ '/characters/' . $item->id }}" class="hover:text-cyan-600">{{ $item->name }}</a>
                                    @elseif ($item instanceof \App\Models\Setting)
                                        <a href="{{ '/franchises/' . $item->franchise->slug . '/worldbuilding' }}" class="hover:text-cyan-600">{{ $item->name }}</a>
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
                            <span class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                {{ class_basename($item::class) }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-5 text-sm text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                        No {{ $section }} matched your search.
                    </div>
                @endforelse
            </div>
        @endforeach
    @endif
</div>
