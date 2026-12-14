@props(['name', 'id' => null, 'options' => [], 'selected' => null, 'placeholder' => 'Selecciona una opción', 'translateOptions' => false])

@php($id ??= $name)
@php($displayValue = old($name, $selected))

<select
    name="{{ $name }}"
    id="{{ $id }}"
    {{ $attributes->merge([
        'class' => 'w-full rounded-md border border-zinc-700 bg-zinc-950 px-4 py-3 text-white focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500'
    ]) }}
    @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
>
    @if ($placeholder !== null)
        <option value="">{{ __($placeholder) }}</option>
    @endif

    @foreach ($options as $value => $label)
        <option
            value="{{ $value }}"
            @selected(is_scalar($displayValue) && (string) $displayValue === (string) $value)
        >
            {{ $translateOptions ? __($label) : $label }}
        </option>
    @endforeach
    {{ $slot }}
</select>

@error($name)
    <p id="{{ $id }}-error" class="mt-1 text-sm text-red-400">{{ $message }}</p>
@enderror
