@props(['fields' => []])

<form method="POST" action="{{ route('login.store') }}" class="space-y-4">
    @csrf

    @foreach ($fields as $field)
        <x-molecules.input-group
            :id="$field['id']"
            :name="$field['name']"
            :type="$field['type']"
            :label="$field['label']"
            :icon="$field['icon']"
            :autocomplete="$field['autocomplete']"
            :placeholder="$field['placeholder']"
            :required="$field['required']"
            :value="$field['value']"
            :autofocus="$field['autofocus'] ?? false"
        />
    @endforeach

    <div class="flex items-center justify-between gap-2 pt-1">
        <div class="flex items-center gap-2">
            <x-atoms.checkbox id="remember" name="remember" value="1" />
            <x-atoms.label for="remember" class="text-xs font-medium cursor-pointer">
                <span class="text-slate-600 dark:text-slate-300">Remember me</span>
            </x-atoms.label>
        </div>

        <a
            href="{{ route('password.request') }}"
            class="text-xs font-semibold text-teal-700 transition hover:text-teal-800 hover:underline dark:text-teal-300 dark:hover:text-teal-200"
        >
            Forgot password?
        </a>
    </div>

    <div class="pt-2">
        <x-atoms.button type="submit" variant="primary" icon="fa-right-to-bracket" :full="true">
            Sign In
        </x-atoms.button>
    </div>

    <div class="flex items-center justify-center gap-1.5 pt-2 text-[10px] font-semibold tracking-wider text-slate-400 uppercase dark:text-slate-500">
        <i class="fa-solid fa-shield-halved text-[11px]"></i>
        <span>Secure Literary Workspace</span>
    </div>
</form>
