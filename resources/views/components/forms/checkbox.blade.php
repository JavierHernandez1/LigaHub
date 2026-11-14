@props(['name', 'id' => null, 'value' => '1', 'checked' => false])

@php($id ??= $name)

<div>
    <label class="inline-flex items-center gap-2 text-sm text-gray-200">
        <input
            type="checkbox"
            name="{{ $name }}"
            id="{{ $id }}"
            value="{{ $value }}"
            @checked(session()->hasOldInput() ? old($name) == $value : $checked)
            {{ $attributes->merge([
                'class' => 'rounded border-gray-600 bg-gray-900 text-red-600 focus:ring-red-500'
            ]) }}
            @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
        >
        <span>{{ $slot }}</span>
    </label>

    @error($name)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-red-400">{{ $message }}</p>
    @enderror
</div>
