@php
    $fields = [
        ['id' => 'email', 'name' => 'email', 'type' => 'email', 'label' => 'Email Address', 'icon' => 'fa-envelope', 'autocomplete' => 'email', 'placeholder' => 'you@example.com', 'required' => true, 'value' => old('email'), 'autofocus' => true],
        ['id' => 'password', 'name' => 'password', 'type' => 'password', 'label' => 'Password', 'icon' => 'fa-lock', 'autocomplete' => 'current-password', 'placeholder' => 'Enter your password', 'required' => true, 'value' => null, 'autofocus' => false],
    ];
@endphp

<x-templates.auth-layout>
    <div class="mb-2 flex justify-end px-2">
        <button type="button" class="theme-toggle" data-theme-toggle aria-label="Toggle dark mode" aria-pressed="false">
            <span class="theme-toggle-track">
                <span class="theme-toggle-indicator"></span>
                <span class="theme-toggle-option sun is-active" data-theme-option="sun" aria-hidden="true">
                    <i class="fa-solid fa-sun"></i>
                </span>
                <span class="theme-toggle-option moon" data-theme-option="moon" aria-hidden="true">
                    <i class="fa-solid fa-moon"></i>
                </span>
            </span>
        </button>
    </div>

    <div class="surface-panel login-card mx-auto max-h-[85vh] max-w-md overflow-hidden p-4 sm:p-5 lg:p-6">
        <x-molecules.brand-header class="mb-3 justify-center" />

        <div class="text-center">
            <p class="page-kicker login-page-kicker text-xs">Welcome back</p>
            <h2 class="login-title font-display mt-2 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl dark:text-white">
                Continue your story
            </h2>
            <p class="login-subtitle mt-2 text-sm text-slate-600 dark:text-slate-400">
                Your workspace for planning worlds, tracking characters, and finishing the next draft.
            </p>
        </div>

        <div class="login-pill-grid mt-4 grid gap-2 sm:grid-cols-3">
            <div class="login-pill py-1.5 text-xs">Planning</div>
            <div class="login-pill py-1.5 text-xs">Writing</div>
            <div class="login-pill py-1.5 text-xs">Research</div>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700 dark:border-emerald-900/80 dark:bg-emerald-950/60 dark:text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        <x-organisms.login-form :fields="$fields" />
    </div>
</x-templates.auth-layout>
