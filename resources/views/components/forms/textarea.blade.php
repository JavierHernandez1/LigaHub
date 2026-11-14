@props(['name', 'id' => null, 'value' => null, 'rows' => 4])

@php($id ??= $name)
@php($displayValue = old($name, $value))

<textarea
    name="{{ $name }}"
    id="{{ $id }}"
    rows="{{ $rows }}"
    {{ $attributes->merge([
        'class' => 'w-full rounded-lg border border-gray-700 bg-gray-900 px-4 py-3 text-white placeholder-gray-500 focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500'
    ]) }}
    @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
>{{ is_scalar($displayValue) ? $displayValue : '' }}</textarea>

@error($name)
    <p id="{{ $id }}-error" class="mt-1 text-sm text-red-400">{{ $message }}</p>
@enderror
