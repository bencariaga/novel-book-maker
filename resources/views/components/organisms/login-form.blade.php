@props(['fields' => []])

<div class="mx-auto mt-4 max-w-sm rounded-2xl border border-slate-200/80 bg-white/90 p-4 shadow-xl shadow-slate-900/10 backdrop-blur sm:p-4 dark:border-slate-700 dark:bg-slate-900/90">
    <form method="POST" action="{{ route('login.store') }}" class="space-y-2.5">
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

        <div class="flex items-center justify-between gap-2 pt-0.5">
            <div class="flex items-center">
                <x-atoms.checkbox id="remember" name="remember" value="1" />

                <x-atoms.label for="remember" class="ml-2 text-xs font-normal">
                    <span class="text-slate-600 dark:text-slate-300">Remember me</span>
                </x-atoms.label>
            </div>

            <a
                href="{{ route('password.request') }}"
                class="text-[11px] font-semibold text-teal-700 transition hover:text-teal-800 hover:underline dark:text-teal-300 dark:hover:text-teal-200"
            >
                Forgot password?
            </a>
        </div>

        <div class="flex items-center justify-between gap-2 pt-2">
            <div class="inline-flex items-center gap-1.5 text-[9px] font-semibold tracking-[0.15em] text-slate-500 uppercase dark:text-slate-400">
                <i class="fa-solid fa-shield-halved text-[10px]"></i>
                <span>Secure Workspace</span>
            </div>
        </div>

        <div class="pt-1">
            <x-atoms.button type="submit" variant="primary" icon="fa-right-to-bracket"> Sign in </x-atoms.button>
        </div>
    </form>
</div>
