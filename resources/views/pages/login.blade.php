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

    <x-molecules.brand-header class="mb-8" />

    <h2 class="text-center font-display text-2xl font-semibold text-slate-950 dark:text-white">
        Sign in to your account
    </h2>

    <p class="mt-2 text-center text-sm text-slate-600 dark:text-slate-400">
        A calm workspace for building worlds and finishing books.
    </p>

    <x-organisms.login-form :fields="$fields" />
</x-templates.auth-layout>
