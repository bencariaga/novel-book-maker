<x-templates.auth-layout>
    <div class="surface-panel login-card mx-auto w-full p-6 sm:p-8 lg:p-10">
        <x-molecules.brand-header class="mb-5 justify-center" />

        <div class="text-center">
            <p class="page-kicker login-page-kicker">Set a new password</p>
            <h2 class="login-title font-display mt-2 text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl dark:text-white">
                Choose a fresh passphrase
            </h2>
            <p class="login-subtitle mt-2 text-sm text-slate-600 dark:text-slate-300">
                Enter your email and a new password to regain access to your workspace.
            </p>
        </div>

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}" />

            <x-molecules.input-group
                id="email"
                name="email"
                type="email"
                label="Email address"
                icon="fa-envelope"
                autocomplete="email"
                placeholder="you@example.com"
                required
                :value="old('email', $email)"
            />

            <x-molecules.input-group
                id="password"
                name="password"
                type="password"
                label="New password"
                icon="fa-lock"
                autocomplete="new-password"
                placeholder="At least 8 characters"
                required
            />

            <x-molecules.input-group
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                label="Confirm new password"
                icon="fa-lock"
                autocomplete="new-password"
                placeholder="Repeat your password"
                required
            />

            <div class="pt-2">
                <x-atoms.button type="submit" variant="primary" icon="fa-key" :full="true">
                    Reset password
                </x-atoms.button>
            </div>
        </form>

        <div class="mt-6 border-t border-slate-200/80 pt-4 text-center text-xs text-slate-600 dark:border-slate-800 dark:text-slate-400">
            <a href="{{ route('login') }}" class="font-semibold text-teal-700 transition hover:text-teal-800 hover:underline dark:text-teal-300 dark:hover:text-teal-200">
                <i class="fa-solid fa-arrow-left mr-1"></i> Back to sign in
            </a>
        </div>
    </div>
</x-templates.auth-layout>
