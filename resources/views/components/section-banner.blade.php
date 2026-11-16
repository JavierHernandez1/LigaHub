@props(['title', 'eyebrow', 'image' => 'municipal-pitch.webp'])

<header class="lh-banner">
    <img src="{{ asset('images/football/'.$image) }}" width="1100" height="550" alt="" decoding="async">
    <div class="lh-banner-content">
        <div class="min-w-0">
            <p class="lh-kicker">{{ $eyebrow }}</p>
            <h1>{{ $title }}</h1>
            {{ $slot }}
        </div>
        @isset($actions)
            <div class="flex flex-wrap gap-2">{{ $actions }}</div>
        @endisset
    </div>
</header>
