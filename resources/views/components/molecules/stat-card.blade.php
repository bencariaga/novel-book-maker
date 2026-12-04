@props (['label' => 'Metric', 'value' => '0', 'icon' => 'fa-pen-nib'])

<div {{ $attributes->merge(['class' => 'surface-card p-5']) }}>
    <div class="flex items-center justify-between text-sm text-slate-500 dark:text-slate-400">
        <span>{{ $label }}</span>
        <i class="fa-solid {{ $icon }} text-teal-700 dark:text-teal-300"></i>
    </div>

    <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">{{ $value }}</p>
</div>
