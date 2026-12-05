@props ([
    'id',
    'name',
    'type' => 'text',
    'label' => null,
    'icon' => null,
    'placeholder' => null,
    'required' => false,
    'value' => null,
    'autocomplete' => null,
    'autofocus' => false,
])

@php
    $isPassword = ($type === 'password');
    $hasError = $errors->has($name);
@endphp

<div @if ($isPassword) x-data="{ showPassword: false }" @endif class="space-y-1.5">
    @if ($label)
        <x-atoms.label :for="$id">{{ $label }}</x-atoms.label>
    @endif

    <div class="relative rounded-xl shadow-xs">
        @if ($icon)
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400" aria-hidden="true">
                <i class="fa-solid {{ $icon }} text-xs"></i>
            </div>
        @endif

        @if ($isPassword)
            <x-atoms.input :id="$id" :name="$name" :type="$type" :value="$value" :autocomplete="$autocomplete" :required="$required" :placeholder="$placeholder" :autofocus="$autofocus" :has-icon="filled($icon)" aria-invalid="{{ $hasError ? 'true' : 'false' }}" :aria-describedby="$hasError ? $id . '-error' : null" class="pr-10" x-bind:type="showPassword ? 'text' : 'password'" />

            <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 focus:outline-none dark:hover:text-slate-200" :aria-label="showPassword ? 'Hide password' : 'Show password'" :aria-pressed="showPassword ? 'true' : 'false'">
                <i class="fa-solid text-xs" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
            </button>
        @else
            <x-atoms.input :id="$id" :name="$name" :type="$type" :value="$value" :autocomplete="$autocomplete" :required="$required" :placeholder="$placeholder" :autofocus="$autofocus" :has-icon="filled($icon)" aria-invalid="{{ $hasError ? 'true' : 'false' }}" :aria-describedby="$hasError ? $id . '-error' : null" />
        @endif
    </div>

    @error ($name)
        <p id="{{ $id }}-error" class="flex items-center gap-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>
