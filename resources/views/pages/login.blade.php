@php
    $fields = [
        ['id' => 'email', 'name' => 'email', 'type' => 'email', 'label' => 'Email Address', 'icon' => 'fa-envelope', 'autocomplete' => 'email', 'placeholder' => 'test@example.com', 'required' => true, 'value' => old('email')],
        ['id' => 'password', 'name' => 'password', 'type' => 'password', 'label' => 'Password', 'icon' => 'fa-lock', 'autocomplete' => 'current-password', 'placeholder' => 'Your password', 'required' => true, 'value' => null],
    ];
@endphp

<x-templates.auth-layout>
    <div class="mb-5 flex justify-end">
        <x-atoms.button type="button" variant="ghost" icon="fa-circle-half-stroke" data-theme-toggle aria-label="Toggle dark mode" aria-pressed="false">
            Appearance
        </x-atoms.button>
    </div>

    <div class="surface-panel p-6 sm:p-7">
        <x-molecules.brand-header class="mb-6 justify-center" />

        <div class="text-center">
            <p class="page-kicker">Welcome back</p>
            <h2 class="mt-3 font-display text-3xl font-semibold tracking-tight text-slate-950 dark:text-white">
                Continue your story
            </h2>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                Your workspace for planning worlds, tracking characters, and finishing the next draft.
            </p>
        </div>

        <div class="mt-6 grid gap-2 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-2.5 text-center text-[0.66rem] font-semibold uppercase tracking-[0.12em] text-slate-600 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-300">
                Planning
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-2.5 text-center text-[0.66rem] font-semibold uppercase tracking-[0.12em] text-slate-600 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-300">
                Writing
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-2.5 text-center text-[0.66rem] font-semibold uppercase tracking-[0.12em] text-slate-600 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-300">
                Research
            </div>
        </div>

        <x-organisms.login-form :fields="$fields" />
    </div>
</x-templates.auth-layout>
