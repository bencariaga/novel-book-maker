@extends ('layouts.app', ['title' => 'Novels'])

@section ('content')
    <div class="space-y-6 sm:space-y-8">
        {{-- Header --}}
        <header class="surface-panel relative z-20 p-5 sm:p-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="page-kicker">Manuscripts & Books</p>
                    <h1 class="font-display mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl dark:text-slate-100">Novel Library</h1>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Your complete collection of standalone projects and franchise manuscripts.</p>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('dashboard') }}" wire:navigate class="secondary-button">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>Dashboard</span>
                    </a>
                    <details class="relative">
                        <summary class="primary-button cursor-pointer list-none">
                            <i class="fa-solid fa-plus"></i>
                            <span>New novel</span>
                        </summary>
                        <form method="POST" action="{{ route('novels.store') }}" class="absolute left-0 z-20 mt-2 w-[min(20rem,calc(100vw-3rem))] rounded-2xl border border-slate-200 bg-white p-4 shadow-xl sm:right-0 sm:left-auto dark:border-slate-700 dark:bg-slate-900">
                            @csrf
                            <label class="text-xs font-bold text-slate-500" for="new-novel-title">Title</label>
                            <input id="new-novel-title" name="title" required maxlength="255" class="field-input mt-1.5" value="{{ old('title') }}" />
                            <label class="mt-3 block text-xs font-bold text-slate-500" for="new-novel-franchise">Franchise</label>
                            <select id="new-novel-franchise" name="franchise_id" class="field-input mt-1.5">
                                <option value="">Standalone novel</option>
                                @foreach (auth()->user()->franchises()->orderBy('name')->get(['id','name']) as $franchise)
                                    <option value="{{ $franchise->id }}">{{ $franchise->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="primary-button mt-3 w-full">Create and open workspace</button>
                        </form>
                    </details>
                </div>
            </div>
        </header>

        {{-- Novels Grid --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($novels as $novel)
                <div class="group surface-card flex flex-col justify-between p-5 transition-all duration-200 hover:-translate-y-0.5 hover:border-teal-400/80 hover:shadow-lg dark:hover:border-teal-600/80">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="chip text-[10px] tracking-wider">{{ $novel->franchise?->name ?? 'Standalone' }}</span>
                            <a href="{{ route('novels.show', $novel) }}" wire:navigate class="text-slate-400 transition hover:text-teal-700 dark:hover:text-teal-400" title="View novel overview">
                                <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                            </a>
                        </div>

                        <a href="{{ route('novels.show', $novel) }}" wire:navigate class="block">
                            <h2 class="font-display mt-5 text-xl font-bold text-slate-900 transition group-hover:text-teal-800 sm:text-2xl dark:text-slate-100 dark:group-hover:text-teal-300">{{ $novel->title }}</h2>
                        </a>

                        <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-slate-600 dark:text-slate-400">{{ $novel->blurb ?: ($novel->premise_one_sentence ?: 'A story waiting for its next chapter.') }}</p>
                    </div>

                    <div class="mt-6 border-t border-slate-100 pt-4 dark:border-slate-800/80">
                        <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                            <span class="inline-flex items-center gap-1.5 font-medium">
                                <i class="fa-solid fa-book-open text-[11px] text-teal-700 dark:text-teal-400"></i>
                                <span>{{ $novel->chapters->count() }} {{ \Illuminate\Support\Str::plural('chapter', $novel->chapters->count()) }}</span>
                            </span>
                            <span class="text-[11px] text-slate-400">Updated {{ $novel->updated_at->diffForHumans() }}</span>
                        </div>

                        <div class="mt-3.5 flex items-center gap-2">
                            <a href="{{ route('novels.write', $novel) }}" wire:navigate class="primary-button flex-1 text-xs">
                                <i class="fa-solid fa-pen-nib text-xs"></i>
                                <span>Continue writing</span>
                            </a>
                            <form method="POST" action="{{ route('novels.destroy', $novel) }}" onsubmit="return confirm('Are you sure you want to delete the novel {{ addslashes($novel->title) }}? You will no longer be able to access it from your active library once deleted.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex min-h-9 items-center justify-center rounded-xl border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400 dark:hover:bg-rose-950/40" title="Delete novel" aria-label="Delete novel {{ $novel->title }}">
                                    <i class="fa-solid fa-trash text-xs"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="surface-card flex flex-col items-center justify-center p-12 text-center sm:col-span-2 lg:col-span-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-teal-700 dark:bg-teal-950 dark:text-teal-300">
                        <i class="fa-solid fa-book-open text-xl"></i>
                    </div>
                    <h2 class="font-display mt-4 text-xl font-bold text-slate-900 dark:text-slate-100">No novels in your library</h2>
                    <p class="mt-1.5 max-w-sm text-xs text-slate-500 dark:text-slate-400">Your library is empty. Create your first novel project or franchise to start writing.</p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
