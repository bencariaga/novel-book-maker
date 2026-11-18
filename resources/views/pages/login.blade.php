@php
    $fields = [
        [
            'id' => 'email',
            'name' => 'email',
            'type' => 'email',
            'label' => 'Email address',
            'icon' => 'fa-envelope',
            'autocomplete' => 'email',
            'placeholder' => 'you@example.com',
            'required' => true,
            'value' => old('email'),
            'autofocus' => true,
        ],
        [
            'id' => 'password',
            'name' => 'password',
            'type' => 'password',
            'label' => 'Password',
            'icon' => 'fa-lock',
            'autocomplete' => 'current-password',
            'placeholder' => 'Enter your password',
            'required' => true,
            'value' => null,
            'autofocus' => false,
        ],
    ];
@endphp

<x-templates.auth-layout>
    <div class="surface-panel login-card mx-auto w-full p-6 sm:p-8 lg:p-10">
        <x-molecules.brand-header class="mb-5 justify-center" />

        <div class="text-center">
            <p class="page-kicker login-page-kicker">Welcome back</p>
            <h2 class="login-title font-display mt-2 text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl dark:text-white">
                Continue your story
            </h2>
            <p class="login-subtitle mt-2 text-sm text-slate-600 dark:text-slate-300">
                Your workspace for planning worlds, tracking characters, and finishing the next draft.
            </p>
        </div>

        <div class="login-pill-grid mt-5 grid grid-cols-3 gap-2">
            <div class="login-pill">Planning</div>
            <div class="login-pill">Writing</div>
            <div class="login-pill">Research</div>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50/90 px-3.5 py-2.5 text-xs font-semibold text-emerald-800 dark:border-emerald-900/80 dark:bg-emerald-950/70 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mr-1.5"></i>
                {{ session('status') }}
            </div>
        @endif

        <x-organisms.login-form :fields="$fields" />

        <div class="mt-6 border-t border-slate-200/80 pt-4 text-center text-xs text-slate-600 dark:border-slate-800 dark:text-slate-400">
            Don't have an account yet?
            <a href="{{ route('register') }}" class="font-semibold text-teal-700 transition hover:text-teal-800 hover:underline dark:text-teal-300 dark:hover:text-teal-200">
                Create an account
            </a>
        </div>
    </div>
</x-templates.auth-layout>
