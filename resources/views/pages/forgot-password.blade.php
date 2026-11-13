<x-templates.auth-layout>
    <div class="mx-auto max-w-md rounded-[2rem] border border-white/30 bg-[rgba(241,239,234,0.78)] p-5 shadow-[0_24px_55px_rgba(15,23,42,0.18)] backdrop-blur-xl dark:border-slate-700/60 dark:bg-[rgba(12,20,30,0.76)] sm:p-6">
        <x-molecules.brand-header class="mb-5 justify-center" />

        <div class="text-center">
            <p class="page-kicker text-xs">Password recovery</p>
            <h1 class="mt-3 font-display text-3xl font-semibold tracking-tight text-slate-900 dark:text-white">Reset your access</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                Enter the email address tied to your workspace and we will send a secure reset link.
            </p>
        </div>

        @if (session('status'))
            <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700 dark:border-emerald-900/80 dark:bg-emerald-950/60 dark:text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf

            <x-molecules.input-group
                id="email"
                name="email"
                type="email"
                label="Email Address"
                icon="fa-envelope"
                autocomplete="email"
                placeholder="you@example.com"
                required
                :value="old('email')"
                autofocus
            />

            <x-atoms.button type="submit" variant="primary" icon="fa-paper-plane" class="w-full justify-center">
                Send reset link
            </x-atoms.button>
        </form>

        <div class="mt-5 text-center text-sm text-slate-600 dark:text-slate-300">
            <a href="{{ route('login') }}" class="font-semibold text-teal-700 transition hover:text-teal-800 hover:underline dark:text-teal-300 dark:hover:text-teal-200">
                Return to sign in
            </a>
        </div>
    </div>
</x-templates.auth-layout>
