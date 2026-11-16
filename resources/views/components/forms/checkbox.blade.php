@props(['name', 'id' => null, 'value' => '1', 'checked' => false])

@php($id ??= $name)

<div>
    <label class="inline-flex items-center gap-2 text-sm text-zinc-200">
        <input
            type="checkbox"
            name="{{ $name }}"
            id="{{ $id }}"
            value="{{ $value }}"
            @checked(session()->hasOldInput() ? old($name) == $value : $checked)
            {{ $attributes->merge([
                'class' => 'size-4 rounded accent-red-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-400'
            ]) }}
            @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
        >
        <span>{{ $slot }}</span>
    </label>

    @error($name)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-red-400">{{ $message }}</p>
    @enderror
</div>
