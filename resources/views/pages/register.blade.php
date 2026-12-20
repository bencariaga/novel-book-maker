@php
    $fields = [
        [
            'id' => 'name',
            'name' => 'name',
            'type' => 'text',
            'label' => 'Full name',
            'icon' => 'fa-user',
            'autocomplete' => 'name',
            'placeholder' => 'Arthur Conan Doyle',
            'required' => true,
            'value' => old('name'),
            'autofocus' => true,
        ],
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
        ],
        [
            'id' => 'password',
            'name' => 'password',
            'type' => 'password',
            'label' => 'Password',
            'icon' => 'fa-lock',
            'autocomplete' => 'new-password',
            'placeholder' => 'Choose a strong password',
            'required' => true,
        ],
        [
            'id' => 'password_confirmation',
            'name' => 'password_confirmation',
            'type' => 'password',
            'label' => 'Confirm password',
            'icon' => 'fa-lock',
            'autocomplete' => 'new-password',
            'placeholder' => 'Re-enter your password',
            'required' => true,
        ],
    ];
@endphp

<x-templates.auth-layout>
    <div class="surface-panel login-card mx-auto w-full p-5 sm:p-6 lg:p-7">
        <x-molecules.brand-header class="mb-3 justify-center" />

        <div class="text-center">
            <p class="page-kicker login-page-kicker">Create your account</p>
            <h2 class="login-title font-display mt-1.5 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl dark:text-white">Start your writing journey</h2>
            <p class="login-subtitle mt-1.5 text-sm text-slate-600 dark:text-slate-300">Join other writers and storytellers in our community.</p>
        </div>

        <form method="POST" action="{{ route('register.store') }}" class="mt-3 space-y-3">
            @csrf

            @foreach ($fields as $field)
                <x-molecules.input-group :id="$field['id']" :name="$field['name']" :type="$field['type']" :label="$field['label']" :icon="$field['icon']" :autocomplete="$field['autocomplete']" :placeholder="$field['placeholder']" :required="$field['required']" :value="$field['value'] ?? null" :autofocus="$field['autofocus'] ?? false" />
            @endforeach

            <div class="pt-1">
                <x-atoms.button type="submit" variant="primary" icon="fa-user-plus" :full="true">Create Account</x-atoms.button>
            </div>
        </form>

        <div class="mt-4 border-t border-slate-200/80 pt-3 text-center text-xs text-slate-600 dark:border-slate-800 dark:text-slate-400">
            Already have an account?
            <a href="{{ route('login') }}" wire:navigate class="font-semibold text-teal-700 transition hover:text-teal-800 hover:underline dark:text-teal-300 dark:hover:text-teal-200">Sign in</a>
        </div>
    </div>
</x-templates.auth-layout>
