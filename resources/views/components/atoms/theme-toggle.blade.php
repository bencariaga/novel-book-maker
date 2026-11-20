@props([
    'small' => false,
])

@php
    $isDark = request()->cookie('novel-theme') === 'dark';
@endphp

<button
    type="button"
    class="theme-toggle {{ $small ? 'theme-toggle-small' : '' }} {{ $isDark ? 'is-dark' : '' }}"
    data-theme-toggle
    aria-label="{{ $isDark ? 'Switch to light mode' : 'Switch to dark mode' }}"
    aria-pressed="{{ $isDark ? 'true' : 'false' }}"
    {{ $attributes }}
>
    <span class="theme-toggle-track">
        <span class="theme-toggle-indicator"></span>
        <span class="theme-toggle-option sun {{ $isDark ? '' : 'is-active' }}" data-theme-option="sun" aria-hidden="true">
            <i class="fa-solid fa-sun"></i>
        </span>
        <span class="theme-toggle-option moon {{ $isDark ? 'is-active' : '' }}" data-theme-option="moon" aria-hidden="true">
            <i class="fa-solid fa-moon"></i>
        </span>
    </span>
</button>
