@props (['small' => false])

@php
    $isDark = request()->cookie('novel-theme') === 'dark';
    $themeOptions = [
        [
            'option' => 'sun',
            'icon' => 'fa-solid fa-sun',
            'active' => ! $isDark,
        ],
        [
            'option' => 'moon',
            'icon' => 'fa-solid fa-moon',
            'active' => $isDark,
        ],
    ];
@endphp

<button
    type="button"
    class="theme-toggle !h-11 !w-20 !border-slate-300 !transition-none active:!transform-none dark:!border-slate-600/80 {{ $isDark ? 'is-dark' : '' }}"
    data-theme-toggle
    aria-label="{{ $isDark ? 'Switch to light mode' : 'Switch to dark mode' }}"
    aria-pressed="{{ $isDark ? 'true' : 'false' }}"
    {{ $attributes }}
>
    <span class="theme-toggle-track !transition-none">
        <span class="theme-toggle-indicator !h-8 !w-8 !transition-none [.theme-toggle.is-dark_&]:!left-auto [.theme-toggle.is-dark_&]:!right-0 [.theme-toggle.is-dark_&]:!transform-[translateY(-50%)] [:root.dark_.theme-toggle_&]:!left-auto [:root.dark_.theme-toggle_&]:!right-0 [:root.dark_.theme-toggle_&]:!transform-[translateY(-50%)]"></span>

        @foreach ($themeOptions as $theme)
            <span
                class="theme-toggle-option {{ $theme['option'] }} !h-8 !w-8 !transform-none !text-[#000000] !transition-none dark:!text-[#ffffff] {{ $theme['active'] ? 'is-active' : '' }}"
                data-theme-option="{{ $theme['option'] }}"
                aria-hidden="true"
            >
                <i class="{{ $theme['icon'] }} text-sm !transition-none" aria-hidden="true"></i>
            </span>
        @endforeach
    </span>
</button>
