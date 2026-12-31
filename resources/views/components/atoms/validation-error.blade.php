@props (['field'])

@error ($field)
    <p role="alert" {{ $attributes->merge(['class' => 'mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400']) }}>
        <i class="fa-solid fa-circle-exclamation text-[11px] shrink-0" aria-hidden="true"></i>
        <span>{{ $message }}</span>
    </p>
@enderror
