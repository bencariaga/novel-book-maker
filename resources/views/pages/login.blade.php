@php
    $fields = [
        ['id' => 'email', 'name' => 'email', 'type' => 'email', 'label' => 'Email Address', 'icon' => 'fa-envelope', 'autocomplete' => 'email', 'placeholder' => 'test@example.com', 'required' => true, 'value' => old('email')],
        ['id' => 'password', 'name' => 'password', 'type' => 'password', 'label' => 'Password', 'icon' => 'fa-lock', 'autocomplete' => 'current-password', 'placeholder' => 'Your password', 'required' => true, 'value' => null],
    ];
@endphp

<x-templates.auth-layout>
    <div class="mb-3 flex justify-end px-2">
        <x-atoms.button
            type="button"
            variant="ghost"
            icon="fa-circle-half-stroke"
            data-theme-toggle
            aria-label="Toggle dark mode"
            aria-pressed="false"
            class="login-appearance-button border border-slate-300 bg-slate-100/90 text-slate-900 hover:bg-slate-200 focus-visible:ring-2 focus-visible:ring-slate-500 focus-visible:ring-offset-2 dark:border-slate-700 dark:bg-slate-800/90 dark:text-slate-100 dark:hover:bg-slate-700"
        >
            Appearance
        </x-atoms.button>
    </div>

    <div class="surface-panel login-card mx-auto max-h-[90vh] overflow-hidden p-5 sm:p-7 lg:p-8">
        <x-molecules.brand-header class="mb-5 justify-center" />

        <div class="text-center">
            <p class="page-kicker login-page-kicker">Welcome back</p>
            <h2 class="login-title mt-3 font-display text-5xl font-semibold tracking-tight text-slate-950 dark:text-white sm:text-[4rem]">
                Continue your story
            </h2>
            <p class="login-subtitle mt-3 text-base text-slate-600 dark:text-slate-400">
                Your workspace for planning worlds, tracking characters, and finishing the next draft.
            </p>
        </div>

        <div class="login-pill-grid mt-5 grid gap-3 sm:grid-cols-3">
            <div class="login-pill">Planning</div>
            <div class="login-pill">Writing</div>
            <div class="login-pill">Research</div>
        </div>

        <x-organisms.login-form :fields="$fields" />
    </div>
</x-templates.auth-layout>
