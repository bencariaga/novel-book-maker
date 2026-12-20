<x-templates.auth-layout>
    <div class="surface-panel login-card mx-auto w-full p-5 sm:p-6 lg:p-7">
        <x-molecules.brand-header class="mb-3 justify-center" />

        <div class="text-center">
            <p class="page-kicker login-page-kicker">Password recovery</p>
            <h2 class="login-title font-display mt-1.5 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl dark:text-white">Reset your access</h2>
            <p class="login-subtitle mt-1.5 text-sm text-slate-600 dark:text-slate-300">Enter your account email to receive a secure password-reset link.</p>
        </div>

        <form method="POST" action="{{ route('password.email') }}" class="mt-4 space-y-3">
            @csrf

            <x-molecules.input-group id="email" name="email" type="email" label="Email Address" icon="fa-envelope" autocomplete="email" placeholder="you@example.com" required :value="old('email')" autofocus />

            <div class="pt-1">
                <x-atoms.button type="submit" variant="primary" icon="fa-key" :full="true">Send Reset Link</x-atoms.button>
            </div>
        </form>

        <div class="mt-4 border-t border-slate-200/80 pt-3 text-center text-xs text-slate-600 dark:border-slate-800 dark:text-slate-400">
            <a href="{{ route('login') }}" wire:navigate class="font-semibold text-teal-700 transition hover:text-teal-800 hover:underline dark:text-teal-300 dark:hover:text-teal-200">
                <i class="fa-solid fa-arrow-left mr-1"></i>
                Return to sign in
            </a>
        </div>
    </div>
</x-templates.auth-layout>
