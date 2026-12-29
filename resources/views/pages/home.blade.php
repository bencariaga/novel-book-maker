@extends ('layouts.guest', ['title' => 'Write, Plan, and Build Fictional Worlds'])

@section ('content')
    <div class="min-h-screen bg-[var(--color-page)] text-[var(--color-text)]">
        {{-- Top Navigation --}}
        <header class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-5 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 sm:gap-3">
                <img src="{{ asset('images/novel-book-maker-logo.png') }}" alt="Novel Book Maker" class="h-9 w-9 shrink-0 rounded-xl border border-slate-200 bg-white p-1 shadow-xs sm:h-10 sm:w-10 dark:border-slate-800 dark:bg-slate-900" />
                <div class="min-w-0">
                    <span class="font-display block truncate text-base font-bold tracking-tight text-slate-900 sm:text-lg dark:text-slate-100">{{ config('app.name', 'Novel Book Maker') }}</span>
                    <span class="hidden text-[11px] font-medium text-slate-500 sm:block dark:text-slate-400">Author Studio &amp; Worldbuilding</span>
                </div>
            </a>

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <x-atoms.theme-toggle small />
                <a href="{{ route('login') }}" wire:navigate class="secondary-button whitespace-nowrap px-3 py-2 text-xs sm:px-4 sm:text-sm">Sign in</a>
                <a href="{{ route('register') }}" wire:navigate class="primary-button whitespace-nowrap px-3 py-2 text-xs sm:px-4 sm:text-sm">Start writing</a>
            </div>
        </header>

        {{-- Hero Section --}}
        <main class="mx-auto max-w-6xl px-4 pt-8 pb-16 sm:px-6 sm:pt-12 lg:px-8">
            <div class="grid items-center gap-10 lg:grid-cols-[1.15fr_0.85fr]">
                <div>
                    <p class="page-kicker">For Novelists &amp; Worldbuilders</p>
                    <h1 class="font-display mt-3 text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl lg:text-6xl dark:text-slate-100">
                        Your stories, characters, and worlds in one calm, focused studio.
                    </h1>
                    <p class="mt-5 max-w-2xl text-base leading-relaxed text-slate-600 sm:text-lg dark:text-slate-300">
                        Novel Book Maker brings together a distraction-conscious manuscript editor, structured story planning, a deep character bible, and a connected universe encyclopedia—whether you are drafting a standalone novel or managing a multi-book franchise.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="{{ route('register') }}" wire:navigate class="primary-button px-6 py-3 text-sm">
                            <i class="fa-solid fa-pen-nib text-xs" aria-hidden="true"></i>
                            <span>Create your studio</span>
                        </a>
                        <a href="{{ route('login') }}" wire:navigate class="secondary-button px-6 py-3 text-sm">
                            <span>Sign in to continue</span>
                        </a>
                    </div>
                </div>

                <div class="surface-panel overflow-hidden p-3">
                    <img src="{{ asset('images/book-shelves.png') }}" alt="Organized library of novels and fictional worlds" class="h-64 w-full rounded-xl object-cover sm:h-80" />
                </div>
            </div>

            {{-- Core Capabilities --}}
            <section class="mt-16 border-t border-slate-200/80 pt-12 dark:border-slate-800" aria-labelledby="capabilities-heading">
                <div class="max-w-2xl">
                    <p class="page-kicker">Everything You Need</p>
                    <h2 id="capabilities-heading" class="font-display mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100">
                        Designed for how writers actually work
                    </h2>
                </div>

                <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="surface-card p-5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-teal-700 dark:bg-teal-950/70 dark:text-teal-300">
                            <i class="fa-solid fa-pen-nib text-sm" aria-hidden="true"></i>
                        </div>
                        <h3 class="font-display mt-4 text-lg font-bold text-slate-900 dark:text-slate-100">Manuscript Editor</h3>
                        <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-400">Draft chapters and scenes in a clean, comfortable writing canvas with live word counts and reliable saving.</p>
                    </div>

                    <div class="surface-card p-5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-teal-700 dark:bg-teal-950/70 dark:text-teal-300">
                            <i class="fa-solid fa-diagram-project text-sm" aria-hidden="true"></i>
                        </div>
                        <h3 class="font-display mt-4 text-lg font-bold text-slate-900 dark:text-slate-100">Story Planning</h3>
                        <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-400">Shape your premise, outline, corkboard, storylines, story arcs, and chronology without losing sight of the big picture.</p>
                    </div>

                    <div class="surface-card p-5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-teal-700 dark:bg-teal-950/70 dark:text-teal-300">
                            <i class="fa-solid fa-user-group text-sm" aria-hidden="true"></i>
                        </div>
                        <h3 class="font-display mt-4 text-lg font-bold text-slate-900 dark:text-slate-100">Character Bible</h3>
                        <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-400">Track motivations, arcs, relationships, and scene appearances in structured profiles that grow with your story.</p>
                    </div>

                    <div class="surface-card p-5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-teal-700 dark:bg-teal-950/70 dark:text-teal-300">
                            <i class="fa-solid fa-earth-americas text-sm" aria-hidden="true"></i>
                        </div>
                        <h3 class="font-display mt-4 text-lg font-bold text-slate-900 dark:text-slate-100">Worldbuilding &amp; Franchises</h3>
                        <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-400">Organize locations, cultures, magic systems, and shared lore across standalone books or interconnected series.</p>
                    </div>
                </div>
            </section>
        </main>
    </div>
@endsection
