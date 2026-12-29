@extends ('layouts.app', ['title' => 'Dashboard'])

@section ('content')
    <div class="space-y-6">
        {{-- Welcome & Quick Actions --}}
        <header class="surface-panel p-4 mb-4">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-display mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100">Welcome back, {{ auth()->user()->name }}!</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('novels.index') }}" wire:navigate class="primary-button text-xs sm:text-sm">
                        <i class="fa-solid fa-book" aria-hidden="true"></i>
                        <span>Manage novels</span>
                    </a>
                    <a href="{{ route('franchises.index') }}" wire:navigate class="secondary-button text-xs sm:text-sm">
                        <i class="fa-solid fa-earth-americas" aria-hidden="true"></i>
                        <span>Manage franchises</span>
                    </a>
                </div>
            </div>
        </header>

        {{-- Statistics Metrics --}}
        <div class="grid gap-4 sm:grid-cols-3">
            @php
                $statCards = [
                    [
                        'label' => 'Words written',
                        'value' => number_format($stats['words']),
                        'icon' => 'fa-pen-nib',
                    ],
                    [
                        'label' => 'Chapters',
                        'value' => number_format($stats['chapters']),
                        'icon' => 'fa-file-lines',
                    ],
                    [
                        'label' => 'Active novels',
                        'value' => number_format($stats['active']),
                        'icon' => 'fa-book-open',
                    ],
                ];
            @endphp

            @foreach ($statCards as $stat)
                <div class="surface-card flex flex-col justify-between p-5">
                    <div class="flex items-center justify-between text-xs font-semibold tracking-wide text-slate-500 uppercase dark:text-slate-400">
                        <span>{{ $stat['label'] }}</span>
                        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-teal-50 text-teal-700 dark:bg-teal-950/70 dark:text-teal-300">
                            <i class="fa-solid {{ $stat['icon'] }} text-xs"></i>
                        </div>
                    </div>
                    <p class="mt-4 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl dark:text-slate-100">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Novels and Franchises Grid --}}
        <div id="novels" class="grid gap-8 xl:grid-cols-[1fr_320px]">
            {{-- Novel Library --}}
            <section class="space-y-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="page-kicker">Library</p>
                        <h2 class="font-display mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100">Your Novels</h2>
                    </div>
                    <span class="rounded-full border border-slate-200/80 bg-white/70 px-3 py-1 text-xs font-medium text-slate-500 shadow-2xs dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-400">{{ $novels->count() }} {{ \Illuminate\Support\Str::plural('novel', $novels->count()) }}</span>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @forelse ($novels as $novel)
                        <div class="group surface-card flex flex-col justify-between p-5 transition-transform duration-200 hover:-translate-y-0.5 hover:border-teal-400/80 hover:shadow-lg dark:hover:border-teal-600/80">
                            <div>
                                <div class="flex items-start justify-between gap-3">
                                    <span class="chip text-[10px] tracking-wider">{{ $novel->franchise?->name ?? 'Standalone' }}</span>
                                    <a href="{{ route('novels.show', $novel) }}" wire:navigate class="text-slate-400 hover:text-teal-700 dark:hover:text-teal-400" title="View novel overview">
                                        <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                                    </a>
                                </div>

                                <a href="{{ route('novels.show', $novel) }}" wire:navigate class="block">
                                    <h3 class="font-display mt-5 text-xl font-bold text-slate-900 group-hover:text-teal-800 sm:text-2xl dark:text-slate-100 dark:group-hover:text-teal-300">{{ $novel->title }}</h3>
                                </a>

                                <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-slate-600 dark:text-slate-400">{{ $novel->blurb ?: ($novel->premise_one_sentence ?: 'A story waiting for its next chapter.') }}</p>
                            </div>

                            <div class="mt-6 border-t border-slate-100 pt-4 dark:border-slate-800/80">
                                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                                    <span class="inline-flex items-center gap-1.5 font-medium">
                                        <i class="fa-solid fa-book-open text-[11px] text-teal-700 dark:text-teal-400"></i>
                                        <span>{{ $novel->chapters_count }} {{ \Illuminate\Support\Str::plural('chapter', $novel->chapters_count) }}</span>
                                    </span>
                                    <span class="text-[11px] text-slate-400">Updated {{ $novel->updated_at->diffForHumans() }}</span>
                                </div>

                                <div class="mt-3.5 flex items-center gap-2">
                                    <a href="{{ route('novels.write', $novel) }}" wire:navigate class="primary-button w-full text-xs">
                                        <i class="fa-solid fa-pen-nib text-xs"></i>
                                        <span>Continue writing</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="surface-card flex flex-col items-center justify-center p-8 text-center sm:col-span-2">
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-teal-700 dark:bg-teal-950 dark:text-teal-300">
                                <i class="fa-solid fa-book-open text-xl" aria-hidden="true"></i>
                            </div>
                            <h3 class="font-display mt-4 text-lg font-bold text-slate-900 dark:text-slate-100">No novels created yet</h3>
                            <p class="mt-1.5 max-w-xs text-xs leading-relaxed text-slate-500 dark:text-slate-400">Create your first novel to start drafting chapters, outlining scenes, and building characters.</p>
                            <a href="{{ route('novels.index') }}" wire:navigate class="primary-button mt-4 text-xs">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                <span>Create your first novel</span>
                            </a>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Franchises Aside --}}
            <aside class="space-y-5">
                <div>
                    <p class="page-kicker">Worlds</p>
                    <h2 class="font-display mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100">Your Franchises</h2>
                </div>

                <div class="space-y-2.5">
                    @forelse ($franchises as $franchise)
                        <a href="{{ route('franchises.show', $franchise) }}" wire:navigate class="group flex items-center justify-between rounded-xl border border-slate-200/90 bg-white/70 px-4 py-3.5 shadow-2xs transition-transform duration-200 hover:-translate-y-0.5 hover:border-teal-400/80 hover:bg-white dark:border-slate-800 dark:bg-slate-900/70 dark:hover:border-teal-600/80 dark:hover:bg-slate-900">
                            <div class="min-w-0 pr-3">
                                <span class="block truncate text-sm font-semibold text-slate-800 group-hover:text-teal-800 dark:text-slate-200 dark:group-hover:text-teal-300">{{ $franchise->name }}</span>
                                <span class="text-[11px] text-slate-400">{{ $franchise->novels_count }} {{ \Illuminate\Support\Str::plural('novel', $franchise->novels_count) }}</span>
                            </div>
                            <i class="fa-solid fa-chevron-right text-xs text-slate-400 transition-transform group-hover:translate-x-0.5 group-hover:text-teal-700 dark:group-hover:text-teal-400"></i>
                        </a>
                    @empty
                        <div class="surface-card flex flex-col items-center justify-center p-8 text-center">
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-teal-700 dark:bg-teal-950 dark:text-teal-300">
                                <i class="fa-solid fa-earth-americas text-xl" aria-hidden="true"></i>
                            </div>
                            <h3 class="font-display mt-4 text-lg font-bold text-slate-900 dark:text-slate-100">No franchises created yet</h3>
                            <p class="mt-1.5 max-w-[16rem] text-xs leading-relaxed text-slate-500 dark:text-slate-400">A franchise groups interconnected novels and shared worldbuilding lore in one universe.</p>
                            <a href="{{ route('franchises.index') }}" wire:navigate class="secondary-button mt-4 text-xs">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                <span>Create a franchise</span>
                            </a>
                        </div>
                    @endforelse
                </div>
            </aside>
        </div>
    </div>
@endsection
