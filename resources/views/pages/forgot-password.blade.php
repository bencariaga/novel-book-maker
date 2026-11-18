<x-templates.auth-layout>
    <div class="surface-panel login-card mx-auto w-full p-5 sm:p-7 lg:p-8">
        <x-molecules.brand-header class="mb-4 justify-center" />

        <div class="text-center">
            <p class="page-kicker login-page-kicker">Password recovery</p>
            <h2 class="login-title font-display mt-2 text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl dark:text-white">
                Reset your access
            </h2>
            <p class="login-subtitle mt-2 text-sm text-slate-600 dark:text-slate-300">
                Enter your account email and choose a new password for your workspace.
            </p>
        </div>

        @if (session('status'))
            <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50/90 px-3.5 py-2.5 text-xs font-semibold text-emerald-800 dark:border-emerald-900/80 dark:bg-emerald-950/70 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mr-1.5"></i>
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf

            <x-molecules.input-group
                id="email"
                name="email"
                type="email"
                label="Email address"
                icon="fa-envelope"
                autocomplete="email"
                placeholder="you@example.com"
                required
                :value="old('email')"
                autofocus
            />

            <x-molecules.input-group
                id="password"
                name="password"
                type="password"
                label="New password"
                icon="fa-lock"
                autocomplete="new-password"
                placeholder="Enter new password"
                required
            />

            <x-molecules.input-group
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                label="Confirm new password"
                icon="fa-lock"
                autocomplete="new-password"
                placeholder="Repeat new password"
                required
            />

            <div class="pt-2">
                <x-atoms.button type="submit" variant="primary" icon="fa-key" :full="true">
                    Update Password
                </x-atoms.button>
            </div>
        </form>

        <div class="mt-6 border-t border-slate-200/80 pt-4 text-center text-xs text-slate-600 dark:border-slate-800 dark:text-slate-400">
            <a href="{{ route('login') }}" class="font-semibold text-teal-700 transition hover:text-teal-800 hover:underline dark:text-teal-300 dark:hover:text-teal-200">
                <i class="fa-solid fa-arrow-left mr-1"></i> Return to sign in
            </a>
        </div>
    </div>
</x-templates.auth-layout>
