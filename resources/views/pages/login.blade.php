@php
    $fields = [
        [
            'id' => 'email',
            'name' => 'email',
            'type' => 'email',
            'label' => 'Email address',
            'icon' => 'fa-envelope',
            'autocomplete' => 'username',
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
    <div class="surface-panel login-card mx-auto w-full p-5 sm:p-6 lg:p-7">
        <x-molecules.brand-header class="mb-3 justify-center" />
        <x-organisms.login-form :fields="$fields" />

        <div class="mt-4 border-t border-slate-200/80 pt-3 text-center text-xs text-slate-600 dark:border-slate-800 dark:text-slate-400">
            Don't have an account yet?
            <a href="{{ route('register') }}" wire:navigate class="font-semibold text-teal-700 transition hover:text-teal-800 hover:underline dark:text-teal-300 dark:hover:text-teal-200">Create an account</a>
        </div>
    </div>
</x-templates.auth-layout>
