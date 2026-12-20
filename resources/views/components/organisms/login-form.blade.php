@props (['fields' => []])

<div class="text-center">
    <p class="page-kicker login-page-kicker">Welcome back</p>
    <h2 class="login-title font-display mt-1.5 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl dark:text-white">Lay your story on a workspace</h2>
    <p class="login-subtitle mt-1.5 text-sm text-slate-600 dark:text-slate-300">Planning novels, laying down research, and writing drafts.</p>
</div>

<form method="POST" action="{{ route('login.store') }}" class="space-y-3 mt-3">
    @csrf

    @foreach ($fields as $field)
        <x-molecules.input-group :id="$field['id']" :name="$field['name']" :type="$field['type']" :label="$field['label']" :icon="$field['icon']" :autocomplete="$field['autocomplete']" :placeholder="$field['placeholder']" :required="$field['required']" :value="$field['value']" :autofocus="$field['autofocus'] ?? false" />
    @endforeach

    <div class="flex items-center justify-between gap-2 pt-1">
        <div class="flex items-center gap-2">
            <x-atoms.checkbox id="remember" name="remember" value="1" />

            <x-atoms.label for="remember" class="cursor-pointer text-xs font-medium">
                <span class="text-slate-600 dark:text-slate-300">Remember me</span>
            </x-atoms.label>
        </div>

        <a href="{{ route('password.request') }}" wire:navigate class="text-xs font-semibold text-teal-700 transition hover:text-teal-800 hover:underline dark:text-teal-300 dark:hover:text-teal-200">Forgot password?</a>
    </div>

    <div class="pt-2">
        <x-atoms.button type="submit" variant="primary" icon="fa-right-to-bracket" :full="true">Sign In</x-atoms.button>
    </div>
</form>
