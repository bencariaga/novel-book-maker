@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
    <div class="space-y-8">
        <section class="surface-panel dashboard-hero p-5 sm:p-7">
            <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <p class="page-kicker dashboard-kicker">{{ now()->format('l, F j') }}</p>
                    <h1 class="mt-3 max-w-2xl text-4xl font-semibold tracking-[-0.06em] sm:text-5xl">
                        Good to see you, {{ auth()->user()->name }}.
                    </h1>
                    <p class="mt-3 max-w-xl text-sm text-slate-500 dark:text-slate-400">
                        Your stories, ideas, and next chapters in one quiet place.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <a href="#novels" class="primary-button"><i class="fa-solid fa-plus"></i> New novel</a>
                    <a href="{{ route('search.index') }}" class="secondary-button"
                        ><i class="fa-solid fa-magnifying-glass"></i> Search</a>
                </div>
            </div>
        </section>

        <div class="dashboard-metrics grid gap-4 sm:grid-cols-3">
            @foreach ([['label' => 'Words written', 'value' => number_format($stats['words']), 'icon' => 'fa-pen-nib'], ['label' => 'Chapters', 'value' => number_format($stats['chapters']), 'icon' => 'fa-book-open'], ['label' => 'Active novels', 'value' => number_format($stats['active']), 'icon' => 'fa-sparkles']] as $stat)
                <div class="metric-card surface-card p-5">
                    <div class="flex items-center justify-between text-sm text-slate-500 dark:text-slate-400">
                        <span>{{ $stat['label'] }}</span>
                        <i class="fa-solid {{ $stat['icon'] }} text-teal-700 dark:text-teal-400"></i>
                    </div>
                    <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                        {{ $stat['value'] }}
                    </p>
                </div>
            @endforeach
        </div>

        <div id="novels" class="grid gap-8 xl:grid-cols-[1fr_300px]">
            <section class="space-y-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="page-kicker">Library</p>
                        <h2 class="font-display mt-2 text-3xl font-semibold">Your novels</h2>
                    </div>
                    <span class="text-sm text-slate-400">{{ $novels->count() }} total</span>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @forelse ($novels as $novel)
                        <a
                            href="{{ route('novels.show', $novel) }}"
                            class="group surface-card p-5 transition hover:-translate-y-0.5 hover:border-teal-300 hover:shadow-xl hover:shadow-slate-900/5 dark:hover:border-teal-700"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <span class="chip">{{ $novel->franchise?->name ?? 'Standalone' }}</span>
                                <i class="fa-solid fa-arrow-up-right-from-square text-slate-300 transition group-hover:text-teal-700"></i>
                            </div>

                            <h3 class="font-display mt-7 text-2xl font-semibold text-slate-900 dark:text-slate-100">
                                {{ $novel->title }}
                            </h3>
                            <p class="mt-2 line-clamp-2 text-sm text-slate-500 dark:text-slate-400">
                                {{ $novel->blurb ?: 'A new story waiting for its next page.' }}
                            </p>

                            <div class="mt-6 flex items-center justify-between gap-4 border-t border-slate-100 pt-4 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                <span
                                    ><i class="fa-solid fa-book-open mr-1"></i
                                    >{{ $novel->chapters->count() }} chapters</span>
                                <span>Updated {{ $novel->updated_at->diffForHumans() }}</span>
                            </div>
                        </a>
                    @empty
                        <div class="surface-card p-10 text-center text-slate-500 sm:col-span-2 dark:text-slate-400">
                            Your first novel starts here.
                        </div>
                    @endforelse
                </div>
            </section>

            <aside class="space-y-5">
                <div>
                    <p class="page-kicker">Worlds</p>
                    <h2 class="font-display mt-2 text-2xl font-semibold">Franchises</h2>
                </div>

                <div class="space-y-2">
                    @forelse ($franchises as $franchise)
                        <a
                            href="{{ route('franchises.show', $franchise) }}"
                            class="flex items-center justify-between rounded-xl border border-slate-200 bg-white/70 px-4 py-3 transition hover:border-teal-300 hover:bg-white dark:border-slate-800 dark:bg-slate-900/80 dark:hover:border-teal-700"
                        >
                            <span class="font-medium text-slate-700 dark:text-slate-200">{{ $franchise->name }}</span>
                            <span class="text-sm text-slate-400">{{ $franchise->novels_count }}</span>
                        </a>
                    @empty
                        <p class="text-sm text-slate-500 dark:text-slate-400">No franchises yet.</p>
                    @endforelse
                </div>
            </aside>
        </div>
    </div>
@endsection
