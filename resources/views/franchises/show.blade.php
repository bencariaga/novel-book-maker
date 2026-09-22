@extends('layouts.app', ['title' => $franchise->name])

@section('content')
<a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-teal-700 dark:text-teal-400"><i class="fa-solid fa-arrow-left"></i> Back to dashboard</a>
<div class="mt-8 border-b border-slate-200 pb-8 dark:border-slate-800"><p class="text-sm font-semibold uppercase tracking-[0.18em] text-teal-700 dark:text-teal-400">Franchise</p><h1 class="mt-2 font-display text-5xl font-semibold tracking-tight">{{ $franchise->name }}</h1><p class="mt-3 max-w-2xl text-slate-500 dark:text-slate-400">{{ $franchise->description }}</p>
    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('franchises.worldbuilding', $franchise) }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-teal-900/15 transition hover:bg-teal-800"><i class="fa-solid fa-earth-americas"></i> Worldbuilding</a>
        <a href="{{ route('franchises.story-planning', $franchise) }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"><i class="fa-solid fa-diagram-project"></i> Story planning</a>
    </div>
</div>
<section class="mt-10"><h2 class="font-display text-3xl font-semibold">Books in this world</h2><div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">@forelse ($franchise->novels as $novel)<a href="{{ route('novels.show', $novel) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 transition hover:-translate-y-0.5 hover:border-teal-300 hover:shadow-xl dark:border-slate-800 dark:bg-slate-900 dark:hover:border-teal-700"><span class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $novel->chapters_count }} chapters</span><h3 class="mt-5 font-display text-2xl font-semibold">{{ $novel->title }}</h3><p class="mt-2 text-sm text-slate-500">{{ $novel->subtitle }}</p><span class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-teal-700 dark:text-teal-400">Open novel <i class="fa-solid fa-arrow-right transition group-hover:translate-x-1"></i></span></a>@empty<p class="text-slate-500">This franchise has no novels yet.</p>@endforelse</div></section>
@endsection
