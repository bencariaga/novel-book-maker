<div class="space-y-6">
    <header class="surface-panel p-5 sm:p-6">
        <div class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
            <div class="flex items-center gap-4">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-teal-50 text-2xl font-semibold text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">{{ Str::limit($character->name, 1, '') ?: 'C' }}</span>

                <div>
                    <p class="page-kicker">{{ $character->franchise?->name ?? 'Franchise' }}</p>
                    <h1 class="page-title mt-3">{{ $character->name }}</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('characters.index') }}" wire:navigate class="secondary-button">
                    <i class="fa-solid fa-arrow-left"></i>
                    All characters
                </a>
                @if ($editing)
                    <button type="button" wire:click="cancelEditing" aria-expanded="true" class="secondary-button">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        Cancel edit
                    </button>
                @else
                    <button type="button" wire:click="startEditing" aria-expanded="false" aria-label="Edit character details" class="primary-button">
                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                        Edit
                    </button>
                    <button type="button" wire:click="deleteCharacter" wire:confirm="Archive {{ $character->name }}? They will be removed from character listings." class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400 dark:hover:bg-rose-950/40">
                        <i class="fa-solid fa-trash text-xs" aria-hidden="true"></i>
                        Archive
                    </button>
                @endif
            </div>
        </div>
    </header>

    @if ($editing)
        <section id="character-edit-form" aria-labelledby="character-edit-heading" class="surface-panel space-y-5 p-5 sm:p-6">
            <div>
                <p class="page-kicker">Character dossier</p>
                <h2 id="character-edit-heading" class="font-display mt-1 text-xl font-bold text-slate-900 dark:text-slate-100">Edit {{ $character->name }}</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Update this character's shared identity and biography. Novel-specific roles and relationships are left unchanged.</p>
            </div>

            <form wire:submit="saveCharacterIdentity">
                <x-organisms.novels.workspace.character-identity-bio :show-novel-context="false" :form-submit="true" save-label="Save character profile" />
            </form>
        </section>
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.5fr)_360px]">
        <div class="space-y-6">
            <section class="surface-card p-6">
                <p class="page-kicker">Overview</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">A brief summary of who this character is and their role in your story.</p>
                <p class="mt-4 text-base leading-7 text-slate-700 dark:text-slate-300">{{ $character->summary ?: 'This character does not yet have a written overview.' }}</p>
            </section>

            <section class="surface-card p-6">
                <p class="page-kicker">Core profile</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Essential identity details shared across your franchise.</p>

                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                        <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Status</p>
                        <p class="mt-2 text-lg font-semibold text-slate-900 dark:text-slate-100">{{ $character->status?->value ?? 'unknown' }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                        <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Alias</p>
                        <p class="mt-2 text-lg font-semibold text-slate-900 dark:text-slate-100">{{ $character->alias ?? 'No alias recorded' }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                        <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Full name</p>
                        <p class="mt-2 text-lg font-semibold text-slate-900 dark:text-slate-100">{{ $character->full_name ?? 'Not provided' }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                        <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Novel appearances</p>
                        <p class="mt-2 text-lg font-semibold text-slate-900 dark:text-slate-100">{{ $character->novels->count() }}</p>
                    </div>
                </div>
            </section>

            @if ($character->traits->isNotEmpty())
                <section class="surface-card p-6">
                    <p class="page-kicker">Traits</p>
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach ($character->traits as $trait)
                            <span class="chip">{{ $trait->name }}</span>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($character->relationships->isNotEmpty())
                <section class="surface-card p-6">
                    <p class="page-kicker">Relationships</p>

                    <div class="mt-5 space-y-3">
                        @foreach ($character->relationships as $relationship)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $relationship->relatedCharacter?->name ?? 'Unknown character' }}</p>
                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $relationship->relationship_type ?? 'Connection' }} · {{ $relationship->relationship_status ?? 'unclear' }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($character->organizations->isNotEmpty())
                <section class="surface-card p-6">
                    <p class="page-kicker">Organizations</p>
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach ($character->organizations as $link)
                            <span class="rounded-full bg-sky-50 px-3 py-1.5 text-sm font-medium text-sky-800 dark:bg-sky-950/60 dark:text-sky-300">{{ $link->organization?->name ?? 'Organization' }}</span>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($character->histories->isNotEmpty())
                <section class="surface-card p-6">
                    <p class="page-kicker">History</p>
                    <div class="mt-5 space-y-3">
                        @foreach ($character->histories as $history)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                                <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $history->title ?? 'Timeline note' }}</p>
                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $history->description }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($character->trivia->isNotEmpty())
                <section class="surface-card p-6">
                    <p class="page-kicker">Trivia</p>
                    <div class="mt-5 space-y-3">
                        @foreach ($character->trivia as $fact)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                                @if ($fact->title)
                                    <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $fact->title }}</p>
                                @endif
                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $fact->description }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($character->inspirationLinks->isNotEmpty())
                <section class="surface-card p-6">
                    <p class="page-kicker">Inspirations</p>
                    <div class="mt-5 space-y-3">
                        @foreach ($character->inspirationLinks as $link)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $link->inspiration?->title ?? 'Referenced inspiration' }}</p>
                                @if ($link->description)
                                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $link->description }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <aside class="space-y-6">
            <div class="surface-card p-5">
                <p class="page-kicker">Quick facts</p>

                <div class="mt-5 space-y-4">
                    <div>
                        <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Goals</p>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $character->goals->isNotEmpty() ? $character->goals->first()->description : 'No goals recorded yet.' }}</p>
                    </div>

                    <div>
                        <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Fears</p>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $character->fears->isNotEmpty() ? $character->fears->first()->description : 'No fears recorded yet.' }}</p>
                    </div>

                    <div>
                        <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Desires</p>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $character->desires->isNotEmpty() ? $character->desires->first()->description : 'No desires recorded yet.' }}</p>
                    </div>
                </div>
            </div>

            @if ($character->roles->isNotEmpty())
                <div class="surface-card p-5">
                    <p class="page-kicker">Roles</p>
                    <ul class="mt-4 space-y-2">
                        @foreach ($character->roles as $role)
                            <li class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-200">{{ $role->name }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($character->items->isNotEmpty())
                <div class="surface-card p-5">
                    <p class="page-kicker">Items</p>
                    <ul class="mt-4 space-y-2">
                        @foreach ($character->items as $item)
                            <li class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-200">{{ $item->item?->name ?? 'Item' }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($character->tags->isNotEmpty())
                <div class="surface-card p-5">
                    <p class="page-kicker">Tags</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($character->tags as $tag)
                            <span class="rounded-full bg-violet-50 px-3 py-1.5 text-sm font-medium text-violet-800 dark:bg-violet-950/60 dark:text-violet-300">{{ $tag->name }}</span>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($character->novels->isNotEmpty())
                <div class="surface-card p-5">
                    <p class="page-kicker">Novel appearances</p>

                    <ul class="mt-4 space-y-2">
                        @foreach ($character->novels as $novel)
                            <li class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-200">{{ $novel->title }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </aside>
    </div>
</div>
