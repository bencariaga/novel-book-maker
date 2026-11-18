<x-templates.auth-layout>
    <div class="surface-panel login-card mx-auto w-full p-6 sm:p-8 lg:p-10">
        <x-molecules.brand-header class="mb-5 justify-center" />

        <div class="text-center">
            <p class="page-kicker login-page-kicker">Create your account</p>
            <h2 class="login-title font-display mt-2 text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl dark:text-white">
                Begin your chronicle
            </h2>
            <p class="login-subtitle mt-2 text-sm text-slate-600 dark:text-slate-300">
                Join Novel Book Maker to organize lore, build deep worlds, and craft your stories.
            </p>
        </div>

        <div class="login-pill-grid mt-5 grid grid-cols-3 gap-2">
            <div class="login-pill">Planning</div>
            <div class="login-pill">Writing</div>
            <div class="login-pill">Research</div>
        </div>

        <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
            @csrf

            <x-molecules.input-group
                id="name"
                name="name"
                type="text"
                label="Full name"
                icon="fa-user"
                autocomplete="name"
                placeholder="Arthur Conan Doyle"
                required
                :value="old('name')"
                autofocus
            />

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
            />

            <x-molecules.input-group
                id="password"
                name="password"
                type="password"
                label="Password"
                icon="fa-lock"
                autocomplete="new-password"
                placeholder="Choose a strong password"
                required
            />

            <x-molecules.input-group
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                label="Confirm password"
                icon="fa-lock"
                autocomplete="new-password"
                placeholder="Re-enter your password"
                required
            />

            <div class="pt-2">
                <x-atoms.button type="submit" variant="primary" icon="fa-user-plus" :full="true">
                    Create Account
                </x-atoms.button>
            </div>
        </form>

        <div class="mt-6 border-t border-slate-200/80 pt-4 text-center text-xs text-slate-600 dark:border-slate-800 dark:text-slate-400">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-teal-700 transition hover:text-teal-800 hover:underline dark:text-teal-300 dark:hover:text-teal-200">
                Sign in
            </a>
        </div>
    </div>
</x-templates.auth-layout>
