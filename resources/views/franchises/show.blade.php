@extends ('layouts.app', ['title' => $franchise->name])

@section ('content')
    <div class="space-y-6">
        <header class="surface-panel p-5 sm:p-7">
            <div class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
                <div>
                    <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex items-center gap-2 text-sm font-semibold text-teal-700 dark:text-teal-300">
                        <i class="fa-solid fa-arrow-left"></i>
                        Back to dashboard
                    </a>

                    <p class="page-kicker mt-4">Franchise</p>
                    <h1 class="page-title mt-3">{{ $franchise->name }}</h1>
                    <p class="mt-3 max-w-2xl text-sm text-slate-600 dark:text-slate-300">{{ $franchise->description }}</p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('franchises.worldbuilding', $franchise) }}" wire:navigate class="primary-button">
                        <i class="fa-solid fa-earth-americas"></i>
                        Worldbuilding
                    </a>
                    <a href="{{ route('franchises.story-planning', $franchise) }}" wire:navigate class="secondary-button">
                        <i class="fa-solid fa-diagram-project"></i>
                        Story planning
                    </a>
                    <form method="POST" action="{{ route('franchises.destroy', $franchise) }}" onsubmit="return confirm('Are you sure you want to delete the franchise {{ addslashes($franchise->name) }}? You will no longer be able to access it from your active library once deleted.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400 dark:hover:bg-rose-950/40">
                            <i class="fa-solid fa-trash text-xs"></i>
                            Delete franchise
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <section>
            <div class="mb-4 flex items-center justify-between gap-3">
                <p class="page-kicker">Books in this world</p>
                <span class="chip">{{ $franchise->novels->count() }} titles</span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($franchise->novels as $novel)
                    <a href="{{ route('novels.show', $novel) }}" wire:navigate class="surface-card group block p-5 transition hover:-translate-y-0.5 hover:border-teal-200 dark:hover:border-teal-900/60">
                        <span class="text-[11px] font-semibold tracking-[0.16em] text-slate-400 uppercase">{{ $novel->chapters_count }} chapters</span>
                        <h3 class="font-display mt-5 text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">{{ $novel->title }}</h3>
                        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ $novel->subtitle }}</p>
                        <span class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-teal-700 dark:text-teal-300">
                            Open novel
                            <i class="fa-solid fa-arrow-right transition group-hover:translate-x-1"></i>
                        </span>
                    </a>
                @empty
                    <div class="surface-card p-6 text-sm text-slate-500 dark:text-slate-400">This franchise has no novels yet. Start a new book to begin building this world.</div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
