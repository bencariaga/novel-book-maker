@props([
    'variant' => 'neutral',
    'size' => 'md',
])

@php
    $variantClasses = match ($variant) {
        'primary', 'teal' => 'bg-teal-50 text-teal-800 border-teal-200 dark:bg-teal-950/70 dark:text-teal-300 dark:border-teal-850',
        'success', 'finished' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/70 dark:text-emerald-300 dark:border-emerald-850',
        'warning', 'draft' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/70 dark:text-amber-300 dark:border-amber-850',
        'info', 'revised' => 'bg-sky-50 text-sky-800 border-sky-200 dark:bg-sky-950/70 dark:text-sky-300 dark:border-sky-850',
        'danger' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/70 dark:text-rose-300 dark:border-rose-850',
        default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800/80 dark:text-slate-300 dark:border-slate-700',
    };

    $sizeClasses = match ($size) {
        'sm' => 'text-[10px] px-2 py-0.5 font-bold uppercase tracking-wider',
        'lg' => 'text-sm px-3 py-1 font-semibold',
        default => 'text-xs px-2.5 py-1 font-medium',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border {$variantClasses} {$sizeClasses} transition"]) }}>
    {{ $slot }}
</span>
