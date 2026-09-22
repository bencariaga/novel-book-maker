@props(['label' => 'Metric', 'value' => '0', 'icon' => 'fa-pen-nib'])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/30 dark:border-slate-800 dark:bg-slate-900 dark:shadow-none']) }}>
    <div class="flex items-center justify-between text-sm text-slate-500 dark:text-slate-400">
        <span>{{ $label }}</span>
        <i class="fa-solid {{ $icon }} text-teal-700 dark:text-teal-400"></i>
    </div>

    <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ $value }}</p>
</div>
