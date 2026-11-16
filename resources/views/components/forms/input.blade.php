@props(['name', 'id' => null, 'type' => 'text', 'value' => null])

@php($id ??= $name)
@php($displayValue = old($name, $value))

<input
    name="{{ $name }}"
    id="{{ $id }}"
    type="{{ $type }}"
    @if($type !== 'password') value="{{ is_scalar($displayValue) ? $displayValue : '' }}" @endif
    {{ $attributes->merge([
        'class' => 'w-full rounded-md border border-zinc-700 bg-zinc-950 px-4 py-3 text-white placeholder-zinc-400 focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500'
    ]) }}
    @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
>

@error($name)
    <p id="{{ $id }}-error" class="mt-1 text-sm text-red-400">{{ $message }}</p>
@enderror
