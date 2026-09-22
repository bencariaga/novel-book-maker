@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
    <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
        <div><p class="text-sm font-semibold uppercase tracking-[0.18em] text-teal-700 dark:text-teal-400">{{ now()->format('l, F j') }}</p><h1 class="mt-2 font-display text-4xl font-semibold tracking-tight sm:text-5xl">Good to see you, {{ auth()->user()->name }}.</h1><p class="mt-3 max-w-xl text-slate-500 dark:text-slate-400">Your stories, ideas, and next chapters in one quiet place.</p></div>
        <div class="flex items-center gap-3">
            <a href="#novels" class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-teal-900/15 transition hover:bg-teal-800"><i class="fa-solid fa-plus"></i> New novel</a>
            <a href="{{ route('search.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"><i class="fa-solid fa-magnifying-glass"></i> Search</a>
        </div>
    </div>

    <div class="mt-10 grid gap-4 sm:grid-cols-3">
        @foreach ([['label' => 'Words written', 'value' => number_format($stats['words']), 'icon' => 'fa-pen-nib'], ['label' => 'Chapters', 'value' => number_format($stats['chapters']), 'icon' => 'fa-book-open'], ['label' => 'Active novels', 'value' => number_format($stats['active']), 'icon' => 'fa-sparkles']] as $stat)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"><div class="flex items-center justify-between text-sm text-slate-500 dark:text-slate-400"><span>{{ $stat['label'] }}</span><i class="fa-solid {{ $stat['icon'] }} text-teal-700 dark:text-teal-400"></i></div><p class="mt-4 text-3xl font-semibold tracking-tight">{{ $stat['value'] }}</p></div>
        @endforeach
    </div>

    <div id="novels" class="mt-12 grid gap-8 xl:grid-cols-[1fr_300px]">
        <section><div class="flex items-center justify-between"><div><h2 class="font-display text-3xl font-semibold">Your novels</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Pick up where the story is still warm.</p></div><span class="text-sm text-slate-400">{{ $novels->count() }} total</span></div>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">@forelse ($novels as $novel)<a href="{{ route('novels.show', $novel) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 transition hover:-translate-y-0.5 hover:border-teal-300 hover:shadow-xl hover:shadow-slate-900/5 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-teal-700"><div class="flex items-start justify-between"><span class="rounded-lg bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">{{ $novel->franchise?->name ?? 'Standalone' }}</span><i class="fa-solid fa-arrow-up-right-from-square text-slate-300 transition group-hover:text-teal-700"></i></div><h3 class="mt-7 font-display text-2xl font-semibold">{{ $novel->title }}</h3><p class="mt-1 line-clamp-2 text-sm text-slate-500 dark:text-slate-400">{{ $novel->blurb ?: 'A new story waiting for its next page.' }}</p><div class="mt-6 flex items-center gap-4 border-t border-slate-100 pt-4 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400"><span><i class="fa-solid fa-book-open mr-1"></i>{{ $novel->chapters->count() }} chapters</span><span>Updated {{ $novel->updated_at->diffForHumans() }}</span></div></a>@empty<div class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-slate-500 dark:border-slate-700">Your first novel starts here.</div>@endforelse</div>
        </section>

        <aside><h2 class="font-display text-2xl font-semibold">Franchises</h2><div class="mt-4 space-y-2">@forelse ($franchises as $franchise)<a href="{{ route('franchises.show', $franchise) }}" class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 transition hover:border-teal-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-teal-700"><span class="font-medium">{{ $franchise->name }}</span><span class="text-sm text-slate-400">{{ $franchise->novels_count }}</span></a>@empty<p class="text-sm text-slate-500">No franchises yet.</p>@endforelse</div></aside>
    </div>
@endsection
