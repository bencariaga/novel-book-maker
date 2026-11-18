@props([
    'currentNav' => 'dashboard',
    'navItems' => [],
])

<aside {{ $attributes->merge(['class' => 'workspace-sidebar flex flex-col justify-between p-4 sm:p-5 h-full']) }}>
    <div class="space-y-5">
        {{-- User Profile Card & Signout (Top of sidebar) --}}
        @auth
            <div class="rounded-2xl border border-slate-200/80 bg-white/70 p-3.5 shadow-xs dark:border-slate-800 dark:bg-slate-900/60">
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('profile.edit') }}" wire:navigate class="group min-w-0 flex-1 hover:opacity-85">
                        <p class="truncate text-xs font-bold text-slate-900 group-hover:text-teal-700 dark:text-slate-100 dark:group-hover:text-teal-400">
                            {{ auth()->user()->name }}
                        </p>
                        <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ auth()->user()->email }}</p>
                    </a>
                    <div class="flex items-center gap-1 shrink-0">
                        <a
                            href="{{ route('profile.edit') }}"
                            wire:navigate
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200 {{ request()->routeIs('profile.*') ? 'bg-teal-50 text-teal-700 dark:bg-teal-950 dark:text-teal-300' : '' }}"
                            title="Profile Settings"
                            aria-label="Profile settings"
                        >
                            <i class="fa-solid fa-gear text-xs"></i>
                        </a>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/60 dark:hover:text-rose-400"
                                title="Logout"
                                aria-label="Log out"
                            >
                                <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endauth

        {{-- Brand / Workspace Identity --}}
        <a href="{{ route('dashboard') }}" wire:navigate class="group flex items-center gap-3">
            <img
                src="{{ asset('images/novel-book-maker-logo.png') }}"
                alt="Novel Book Maker"
                class="h-10 w-10 rounded-xl border border-slate-200 bg-white p-1 shadow-xs transition group-hover:scale-105 dark:border-slate-800 dark:bg-slate-900"
            />
            <div class="min-w-0">
                <span class="text-[10px] font-bold tracking-wider text-teal-700 uppercase dark:text-teal-400">Studio</span>
                <h2 class="font-display truncate text-base font-bold text-slate-900 dark:text-slate-100">
                    {{ config('app.name', 'Novel Book Maker') }}
                </h2>
            </div>
        </a>

        {{-- Primary Navigation --}}
        <div>
            <p class="px-3 text-[10px] font-bold tracking-widest text-slate-400 uppercase">Core Library</p>
            <x-molecules.sidebar-nav :items="$navItems" :active="$currentNav" class="mt-2" />
        </div>

        {{-- Writing Shortcuts & Franchise Quick Access --}}
        @php
            $recentNovels = \App\Models\Novel::query()
                ->where(fn ($query) => $query
                    ->whereNull('franchise_id')
                    ->orWhereHas('franchise', fn ($franchiseQuery) => $franchiseQuery->where('user_id', auth()->id())))
                ->latest()
                ->take(3)
                ->get();
        @endphp
        @if ($recentNovels->isNotEmpty())
            <div class="border-t border-slate-200/80 pt-3 dark:border-slate-800">
                <p class="px-3 text-[10px] font-bold tracking-widest text-slate-400 uppercase">Recent Manuscripts</p>
                <div class="mt-2 space-y-1">
                    @foreach ($recentNovels as $recent)
                        <a
                            href="{{ route('novels.write', $recent) }}"
                            wire:navigate
                            class="group flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-xs transition hover:bg-slate-100/70 dark:hover:bg-slate-800/60 {{ request()->is('novels/' . $recent->slug . '*') ? 'text-teal-700 dark:text-teal-400 font-bold' : 'text-slate-600 dark:text-slate-400' }}"
                        >
                            <span class="flex items-center gap-2 truncate">
                                <i class="fa-solid fa-feather-pointed text-[10px] opacity-70 group-hover:text-teal-600"></i>
                                {{ $recent->title }}
                            </span>
                            <span class="text-[10px] font-semibold text-teal-700 opacity-80 dark:text-teal-400">Write</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</aside>
