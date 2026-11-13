<x-templates.auth-layout>
    <div class="mx-auto max-w-md rounded-[2rem] border border-white/30 bg-[rgba(241,239,234,0.78)] p-5 shadow-[0_24px_55px_rgba(15,23,42,0.18)] backdrop-blur-xl dark:border-slate-700/60 dark:bg-[rgba(12,20,30,0.76)] sm:p-6">
        <x-molecules.brand-header class="mb-5 justify-center" />

        <div class="text-center">
            <p class="page-kicker text-xs">Set a new password</p>
            <h1 class="mt-3 font-display text-3xl font-semibold tracking-tight text-slate-900 dark:text-white">Choose a fresh passphrase</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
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
                label="Email Address"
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
                label="Confirm password"
                icon="fa-lock"
                autocomplete="new-password"
                placeholder="Repeat your password"
                required
            />

            <x-atoms.button type="submit" variant="primary" icon="fa-key" class="w-full justify-center">
                Reset password
            </x-atoms.button>
        </form>

        <div class="mt-5 text-center text-sm text-slate-600 dark:text-slate-300">
            <a href="{{ route('login') }}" class="font-semibold text-teal-700 transition hover:text-teal-800 hover:underline dark:text-teal-300 dark:hover:text-teal-200">
                Back to sign in
            </a>
        </div>
    </div>
</x-templates.auth-layout>
