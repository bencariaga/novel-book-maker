@props([
    'small' => false,
])

<button
    type="button"
    class="theme-toggle {{ $small ? 'theme-toggle-small' : '' }}"
    data-theme-toggle
    aria-label="Switch theme mode"
    aria-pressed="{{ request()->cookie('novel-theme') === 'dark' ? 'true' : 'false' }}"
    {{ $attributes }}
>
    <span class="theme-toggle-track">
        <span class="theme-toggle-indicator"></span>
        <span class="theme-toggle-option sun is-active" data-theme-option="sun" aria-hidden="true">
            <i class="fa-solid fa-sun"></i>
        </span>
        <span class="theme-toggle-option moon" data-theme-option="moon" aria-hidden="true">
            <i class="fa-solid fa-moon"></i>
        </span>
    </span>
</button>
