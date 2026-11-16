@props(['team'])

<span {{ $attributes->class(['lh-team-mark']) }} data-color="{{ $team->getKey() % 4 }}" aria-hidden="true">
    {{ collect(preg_split('/\s+/u', trim($team->name), -1, PREG_SPLIT_NO_EMPTY))->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('') }}
</span>
