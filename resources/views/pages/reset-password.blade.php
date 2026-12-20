@php
    $fields = [
        [
            'id' => 'email',
            'name' => 'email',
            'type' => 'email',
            'label' => 'Email Address',
            'icon' => 'fa-envelope',
            'autocomplete' => 'email',
            'placeholder' => 'you@example.com',
            'required' => true,
            'value' => old('email', $email),
        ],
        [
            'id' => 'password',
            'name' => 'password',
            'type' => 'password',
            'label' => 'New Password',
            'icon' => 'fa-lock',
            'autocomplete' => 'new-password',
            'placeholder' => 'At least 8 characters',
            'required' => true,
        ],
        [
            'id' => 'password_confirmation',
            'name' => 'password_confirmation',
            'type' => 'password',
            'label' => 'Confirm New Password',
            'icon' => 'fa-lock',
            'autocomplete' => 'new-password',
            'placeholder' => 'Repeat your password',
            'required' => true,
        ],
    ];
@endphp

<x-templates.auth-layout>
    <div class="surface-panel login-card mx-auto w-full p-5 sm:p-6 lg:p-7">
        <x-molecules.brand-header class="mb-3 justify-center" />

        <div class="text-center">
            <p class="page-kicker login-page-kicker">Set a new password</p>
            <h2 class="login-title font-display mt-1.5 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl dark:text-white">Choose a fresh passphrase</h2>
            <p class="login-subtitle mt-1.5 text-sm text-slate-600 dark:text-slate-300">Enter your email and a new password to regain access to your workspace.</p>
        </div>

        <form method="POST" action="{{ route('password.update') }}" class="mt-4 space-y-3">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}" />

            @foreach ($fields as $field)
                <x-molecules.input-group :id="$field['id']" :name="$field['name']" :type="$field['type']" :label="$field['label']" :icon="$field['icon']" :autocomplete="$field['autocomplete']" :placeholder="$field['placeholder']" :required="$field['required']" :value="$field['value'] ?? null" />
            @endforeach

            <div class="pt-1">
                <x-atoms.button type="submit" variant="primary" icon="fa-key" :full="true">Change Password</x-atoms.button>
            </div>
        </form>

        <div class="mt-4 border-t border-slate-200/80 pt-3 text-center text-xs text-slate-600 dark:border-slate-800 dark:text-slate-400">
            <a href="{{ route('login') }}" wire:navigate class="font-semibold text-teal-700 transition hover:text-teal-800 hover:underline dark:text-teal-300 dark:hover:text-teal-200">
                <i class="fa-solid fa-arrow-left mr-1"></i>
                Back to sign in
            </a>
        </div>
    </div>
</x-templates.auth-layout>
