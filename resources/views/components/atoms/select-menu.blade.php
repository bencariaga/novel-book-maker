@props ([
    'label',
    'model',
    'options' => [],
    'selected' => null,
    'placeholder' => 'Select an option',
])

@php
    $selectId = 'editor-' . str_replace(['.', ' '], '-', $model);
    $selectedValue = $selected === null ? null : (string) $selected;
    $selectedOption = collect($options)->first(
        fn (array $option) => ($option['value'] === null ? null : (string) $option['value']) === $selectedValue
    );
@endphp

<div
    x-data="{
        open: false,
        focusSelected() {
            const selected = this.$refs.optionList.querySelector('[aria-selected=true]');
            (selected || this.$refs.optionList.querySelector('[role=option]'))?.focus();
        },
        focusOption(current, direction) {
            const options = [...this.$refs.optionList.querySelectorAll('[role=option]')];
            const currentIndex = options.indexOf(current);
            const nextIndex = currentIndex < 0 ? (direction < 0 ? options.length - 1 : 0) : (currentIndex + direction + options.length) % options.length;
            options[nextIndex]?.focus();
        },
    }"
    @click.outside="open = false"
    @keydown.escape.window="
        if (open) {
            open = false;
            $refs.trigger.focus();
        }
    "
    class="relative min-w-0"
>
    <span id="{{ $selectId }}-label" class="vertical-line mb-1 block h-6 pt-1 align-middle text-[11px] font-bold tracking-wider text-slate-600 uppercase dark:text-slate-400">{{ $label }}</span>

    <button
        x-ref="trigger"
        id="{{ $selectId }}-trigger"
        type="button"
        role="combobox"
        aria-haspopup="listbox"
        aria-labelledby="{{ $selectId }}-label {{ $selectId }}-trigger"
        aria-controls="{{ $selectId }}-options"
        :aria-expanded="open.toString()"
        @click="
            open = !open;
            if (open) $nextTick(() => focusSelected());
        "
        @keydown.arrow-down.prevent="
            if (!open) {
                open = true;
                $nextTick(() => focusSelected());
            } else {
                focusOption($refs.trigger, 1);
            }
        "
        @keydown.arrow-up.prevent="
            if (!open) {
                open = true;
                $nextTick(() => focusOption($refs.optionList.querySelector('[role=option]'), -1));
            } else {
                focusOption($refs.trigger, -1);
            }
        "
        @keydown.home.prevent="if (open) $refs.optionList.querySelector('[role=option]')?.focus();"
        @keydown.end.prevent="if (open) [...$refs.optionList.querySelectorAll('[role=option]')].at(-1)?.focus();"
        @keydown.tab="open = false"
        aria-invalid="{{ $errors->has($model) ? 'true' : 'false' }}"
        class="field-input flex h-11 min-h-11 w-full items-center justify-between gap-1 px-3.5 py-2.5 text-left text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 {{ $errors->has($model) ? 'ring-rose-500' : '' }}"
    >
        <span class="min-w-0 flex-1 truncate text-left leading-tight">{{ $selectedOption['label'] ?? $placeholder }}</span>
        <span class="select-menu-indicator shrink-0" :class="{ 'is-open': open }" aria-hidden="true"></span>
    </button>

    <div x-ref="optionList" x-cloak x-show="open" id="{{ $selectId }}-options" role="listbox" aria-labelledby="{{ $selectId }}-label" class="absolute z-40 mt-1 max-h-56 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl dark:border-slate-700 dark:bg-slate-900">
        @foreach ($options as $option)
            @php
                $optionValue = $option['value'] === null ? null : (string) $option['value'];
                $isSelected = $optionValue === $selectedValue;
                $wireValue = $optionValue === null ? 'null' : "'" . e($optionValue) . "'";
            @endphp
            <button
                type="button"
                role="option"
                aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                wire:click="$set('{{ $model }}', {{ $wireValue }})"
                @click="
                    open = false;
                    $refs.trigger.focus();
                "
                @keydown.arrow-down.prevent="focusOption($event.target, 1)"
                @keydown.arrow-up.prevent="focusOption($event.target, -1)"
                @keydown.home.prevent="$refs.optionList.querySelector('[role=option]')?.focus()"
                @keydown.end.prevent="[...$refs.optionList.querySelectorAll('[role=option]')].at(-1)?.focus()"
                @keydown.escape.prevent="
                    open = false;
                    $refs.trigger.focus();
                "
                @keydown.tab="open = false"
                class="block w-full rounded-lg px-3 py-2 text-left text-xs focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-teal-600 {{ $isSelected ? 'bg-teal-50 font-semibold text-teal-800 dark:bg-teal-950 dark:text-teal-200' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800' }}"
            >
                {{ $option['label'] }}
            </button>
        @endforeach
    </div>

    @error ($model)
        <p class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
    @enderror
</div>
