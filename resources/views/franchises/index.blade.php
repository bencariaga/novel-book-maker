@extends ('layouts.app', ['title' => 'Franchises'])

@section ('content')
    <div class="space-y-6 sm:space-y-8">
        {{-- Header --}}
        <header class="surface-panel relative z-20 p-5 sm:p-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="page-kicker">Universes & Series</p>
                    <h1 class="font-display mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl dark:text-slate-100">Franchise Library</h1>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Explore story universes, worldbuilding canons, and connected series lore.</p>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('dashboard') }}" wire:navigate class="secondary-button">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>Dashboard</span>
                    </a>
                    <details class="relative">
                        <summary class="primary-button cursor-pointer list-none">
                            <i class="fa-solid fa-plus"></i>
                            <span>New franchise</span>
                        </summary>
                        <form method="POST" action="{{ route('franchises.store') }}" class="absolute left-0 z-20 mt-2 w-[min(20rem,calc(100vw-3rem))] rounded-2xl border border-slate-200 bg-white p-4 shadow-xl sm:right-0 sm:left-auto dark:border-slate-700 dark:bg-slate-900">
                            @csrf
                            <label class="text-xs font-bold text-slate-500" for="new-franchise-name">Name</label>
                            <input id="new-franchise-name" name="name" required maxlength="255" class="field-input mt-1.5" value="{{ old('name') }}" />
                            <label class="mt-3 block text-xs font-bold text-slate-500" for="new-franchise-description">Description</label>
                            <textarea id="new-franchise-description" name="description" rows="3" maxlength="4000" class="field-input mt-1.5"></textarea>
                            <button type="submit" class="primary-button mt-3 w-full">Create franchise</button>
                        </form>
                    </details>
                </div>
            </div>
        </header>

        {{-- Franchises Grid --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($franchises as $franchise)
                <div class="group surface-card flex flex-col justify-between p-5 transition-all duration-200 hover:-translate-y-0.5 hover:border-teal-400/80 hover:shadow-lg dark:hover:border-teal-600/80">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="chip text-[10px] tracking-wider">{{ $franchise->novels_count }} {{ \Illuminate\Support\Str::plural('novel', $franchise->novels_count) }}</span>
                            <a href="{{ route('franchises.show', $franchise) }}" wire:navigate class="text-slate-400 transition hover:text-teal-700 dark:hover:text-teal-400" title="View franchise overview">
                                <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                            </a>
                        </div>

                        <a href="{{ route('franchises.show', $franchise) }}" wire:navigate class="block">
                            <h2 class="font-display mt-5 text-xl font-bold text-slate-900 transition group-hover:text-teal-800 sm:text-2xl dark:text-slate-100 dark:group-hover:text-teal-300">{{ $franchise->name }}</h2>
                        </a>

                        <p class="mt-2 line-clamp-3 text-xs leading-relaxed text-slate-600 dark:text-slate-400">{{ $franchise->description ?: 'An overarching universe with interconnected novels, lore, and characters.' }}</p>
                    </div>

                    <div class="mt-6 border-t border-slate-100 pt-4 dark:border-slate-800/80">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('franchises.show', $franchise) }}" wire:navigate class="primary-button flex-1 text-xs">
                                <i class="fa-solid fa-eye text-xs"></i>
                                <span>Overview</span>
                            </a>
                            <a href="{{ route('franchises.worldbuilding', $franchise) }}" wire:navigate class="secondary-button text-xs" title="Worldbuilding lore">
                                <i class="fa-solid fa-earth-americas text-xs"></i>
                            </a>
                            <a href="{{ route('franchises.story-planning', $franchise) }}" wire:navigate class="secondary-button text-xs" title="Story planning">
                                <i class="fa-solid fa-diagram-project text-xs"></i>
                            </a>
                            <form method="POST" action="{{ route('franchises.destroy', $franchise) }}" onsubmit="return confirm('Are you sure you want to delete the franchise {{ addslashes($franchise->name) }}? You will no longer be able to access it from your active library once deleted.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex min-h-9 items-center justify-center rounded-xl border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400 dark:hover:bg-rose-950/40" title="Delete franchise" aria-label="Delete franchise {{ $franchise->name }}">
                                    <i class="fa-solid fa-trash text-xs"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="surface-card flex flex-col items-center justify-center p-12 text-center sm:col-span-2 lg:col-span-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-teal-700 dark:bg-teal-950 dark:text-teal-300">
                        <i class="fa-solid fa-earth-americas text-xl" aria-hidden="true"></i>
                    </div>
                    <h2 class="font-display mt-4 text-xl font-bold text-slate-900 dark:text-slate-100">No franchises yet</h2>
                    <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-slate-500 dark:text-slate-400">Franchises group interconnected novels, shared character rosters, and worldbuilding lore in one universe. Use <strong>New franchise</strong> above to create your first universe.</p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
