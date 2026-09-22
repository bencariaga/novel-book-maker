@props(['fields' => []])

<div class="mt-6 max-h-[85vh] overflow-hidden rounded-[28px] border border-slate-200/80 bg-white/90 p-4 shadow-2xl shadow-slate-900/10 backdrop-blur dark:border-slate-700 dark:bg-slate-900/90 sm:p-5">
    <form method="POST" action="{{ route('login.store') }}" class="space-y-3">
        @csrf

        @foreach ($fields as $field)
            <x-molecules.input-group :id="$field['id']" :name="$field['name']" :type="$field['type']" :label="$field['label']" :icon="$field['icon']" :autocomplete="$field['autocomplete']" :placeholder="$field['placeholder']" :required="$field['required']" :value="$field['value']" />
        @endforeach

        <div class="flex items-center justify-between gap-3 pt-1">
            <div class="flex items-center">
                <x-atoms.checkbox id="remember" name="remember" value="1" />

                <x-atoms.label for="remember" class="ml-2.5 font-normal">
                    <span class="text-slate-600 dark:text-slate-300">Remember me</span>
                </x-atoms.label>
            </div>

            <div class="text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-400">
                Secure workspace
            </div>
        </div>

        <div class="pt-1">
            <x-atoms.button type="submit" variant="primary" icon="fa-right-to-bracket">
                Sign in
            </x-atoms.button>
        </div>
    </form>
</div>
