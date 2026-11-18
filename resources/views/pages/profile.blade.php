@extends('layouts.app', ['title' => 'Profile'])

@section('content')
    <div class="mx-auto max-w-4xl space-y-6 sm:space-y-8">
        {{-- Profile Header --}}
        <header class="surface-panel p-5 sm:p-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="page-kicker">Account settings</p>
                    <h1 class="font-display mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl dark:text-slate-100">
                        Author Profile
                    </h1>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                        Manage your account information, public display name, and security credentials.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('dashboard') }}" wire:navigate class="secondary-button">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
            </div>
        </header>

        <div class="grid gap-6 md:grid-cols-2">
            {{-- Personal Information Card --}}
            <section class="surface-card flex flex-col justify-between p-6">
                <div>
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-teal-700 dark:bg-teal-950/70 dark:text-teal-300">
                            <i class="fa-solid fa-user-pen text-sm"></i>
                        </div>
                        <div>
                            <h2 class="font-display text-lg font-bold text-slate-900 dark:text-slate-100">Profile Details</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Update your account name and email address.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('profile.update') }}" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')

                        <x-molecules.input-group
                            id="profile_name"
                            name="name"
                            type="text"
                            label="Display name"
                            icon="fa-user"
                            autocomplete="name"
                            required
                            :value="old('name', $user->name)"
                        />

                        <x-molecules.input-group
                            id="profile_email"
                            name="email"
                            type="email"
                            label="Email address"
                            icon="fa-envelope"
                            autocomplete="email"
                            required
                            :value="old('email', $user->email)"
                        />

                        <div class="pt-2">
                            <x-atoms.button type="submit" variant="primary" icon="fa-check">
                                Save Profile
                            </x-atoms.button>
                        </div>
                    </form>
                </div>
            </section>

            {{-- Update Password Card --}}
            <section class="surface-card flex flex-col justify-between p-6">
                <div>
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-teal-700 dark:bg-teal-950/70 dark:text-teal-300">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </div>
                        <div>
                            <h2 class="font-display text-lg font-bold text-slate-900 dark:text-slate-100">Change Password</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Ensure your workspace stays protected with a strong password.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('profile.password') }}" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')

                        <x-molecules.input-group
                            id="current_password"
                            name="current_password"
                            type="password"
                            label="Current password"
                            icon="fa-key"
                            autocomplete="current-password"
                            required
                        />

                        <x-molecules.input-group
                            id="new_password"
                            name="password"
                            type="password"
                            label="New password"
                            icon="fa-lock"
                            autocomplete="new-password"
                            placeholder="At least 8 characters"
                            required
                        />

                        <x-molecules.input-group
                            id="new_password_confirmation"
                            name="password_confirmation"
                            type="password"
                            label="Confirm new password"
                            icon="fa-lock"
                            autocomplete="new-password"
                            placeholder="Re-enter your new password"
                            required
                        />

                        <div class="pt-2">
                            <x-atoms.button type="submit" variant="primary" icon="fa-shield-halved">
                                Update Password
                            </x-atoms.button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
