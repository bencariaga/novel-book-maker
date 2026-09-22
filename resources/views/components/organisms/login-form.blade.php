@props(['fields' => []])

<div class="mt-8 rounded-3xl border border-slate-200/80 bg-white/90 p-7 shadow-2xl shadow-slate-900/10 backdrop-blur dark:border-slate-700 dark:bg-slate-900/90 sm:p-9">
    <form method="POST" action="{{ route('login.store') }}" class="space-y-6">
        @csrf

        @foreach ($fields as $field)
            <x-molecules.input-group :id="$field['id']" :name="$field['name']" :type="$field['type']" :label="$field['label']" :icon="$field['icon']" :autocomplete="$field['autocomplete']" :placeholder="$field['placeholder']" :required="$field['required']" :value="$field['value']" />
        @endforeach

        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center">
                <x-atoms.checkbox id="remember" name="remember" value="1" />

                <x-atoms.label for="remember" class="ml-2.5 font-normal">
                    <span class="text-slate-600 dark:text-slate-300">Remember me</span>
                </x-atoms.label>
            </div>

            <div class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">
                Secure workspace
            </div>
        </div>

        <div>
            <x-atoms.button type="submit" variant="primary" icon="fa-right-to-bracket">
                Sign in
            </x-atoms.button>
        </div>
    </form>
</div>
