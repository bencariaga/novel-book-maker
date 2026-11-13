@props(['id', 'name', 'type' => 'text', 'label' => null, 'icon' => null, 'placeholder' => null, 'required' => false, 'value' => null, 'autocomplete' => null, 'autofocus' => false])

<div>
    @if ($label)
        <x-atoms.label :for="$id">{{ $label }}</x-atoms.label>
    @endif

    <div class="relative mt-2 rounded-xl shadow-sm">
        @if ($icon)
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                <i class="fa-solid {{ $icon }} text-slate-400"></i>
            </div>
        @endif

        <x-atoms.input
            :id="$id"
            :name="$name"
            :type="$type"
            :value="$value"
            :autocomplete="$autocomplete"
            :required="$required"
            :placeholder="$placeholder"
            :autofocus="$autofocus"
            :has-icon="filled($icon)"
        />
    </div>

    @error($name)
        <p class="mt-2 flex items-center gap-1.5 text-sm text-rose-600">
            <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
        </p>
    @enderror
</div>
