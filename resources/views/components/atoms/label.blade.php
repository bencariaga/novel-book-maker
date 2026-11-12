@props(['for' => null])

<label
    for="{{ $for }}"
    {{ $attributes->merge(['class' => 'block text-sm font-semibold leading-6 text-slate-700 dark:text-slate-200']) }}
>
    {{ $slot }}
</label>
