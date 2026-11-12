@props(['disabled' => false, 'hasIcon' => false])

<input
    {{ $disabled ? 'disabled' : '' }}
    {{ $attributes->merge(['class' => 'field-input' . ($hasIcon ? ' pl-10' : '')]) }}
/>
