@php
    $fields = [
        ['id' => 'email', 'name' => 'email', 'type' => 'email', 'label' => 'Email Address', 'icon' => 'fa-envelope', 'autocomplete' => 'email', 'placeholder' => 'test@example.com', 'required' => true, 'value' => old('email')],
        ['id' => 'password', 'name' => 'password', 'type' => 'password', 'label' => 'Password', 'icon' => 'fa-lock', 'autocomplete' => 'current-password', 'placeholder' => 'Your password', 'required' => true, 'value' => null],
    ];
@endphp

<x-templates.auth-layout>
    <div class="mb-2 flex justify-end px-2">
        <button
            type="button"
            class="theme-toggle"
            data-theme-toggle
            aria-label="Toggle dark mode"
            aria-pressed="false"
        >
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

    <div class="surface-panel login-card mx-auto max-w-md max-h-[85vh] overflow-hidden p-4 sm:p-5 lg:p-6">
        <x-molecules.brand-header class="mb-3 justify-center" />

        <div class="text-center">
            <p class="page-kicker login-page-kicker text-xs">Welcome back</p>
            <h2 class="login-title mt-2 font-display text-3xl font-semibold tracking-tight text-slate-950 dark:text-white sm:text-4xl">
                Continue your story
            </h2>
            <p class="login-subtitle mt-2 text-sm text-slate-600 dark:text-slate-400">
                Your workspace for planning worlds, tracking characters, and finishing the next draft.
            </p>
        </div>

        <div class="login-pill-grid mt-4 grid gap-2 sm:grid-cols-3">
            <div class="login-pill text-xs py-1.5">Planning</div>
            <div class="login-pill text-xs py-1.5">Writing</div>
            <div class="login-pill text-xs py-1.5">Research</div>
        </div>

        <x-organisms.login-form :fields="$fields" />
    </div>
</x-templates.auth-layout>
