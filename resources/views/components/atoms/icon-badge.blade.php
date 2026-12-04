@props (['icon' => 'fa-feather-pointed', 'tone' => 'primary'])

@php
    $tones = [
        'primary' => 'bg-teal-700 text-white shadow-lg shadow-teal-900/20',
        'slate' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
        'soft' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
    ];

    $classes = $tones[$tone] ?? $tones['primary'];
@endphp

<span {{ $attributes->merge(['class' => 'flex h-10 w-10 items-center justify-center rounded-2xl text-base ' . $classes]) }}>
    <i class="fa-solid {{ $icon }}"></i>
</span>
