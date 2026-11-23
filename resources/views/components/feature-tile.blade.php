@props(['href', 'image', 'title', 'icon', 'subtitle', 'number' => null, 'tone' => 'lime'])

<a href="{{ $href }}" class="lh-feature" data-tone="{{ $tone }}" data-reveal>
    <img src="{{ asset('images/football/'.$image) }}" width="1100" height="550" alt="" loading="lazy" decoding="async">
    @if ($number)
        <span class="lh-feature-number" aria-hidden="true">{{ $number }}</span>
    @endif
    <span class="lh-feature-content">
        <i class="lh-feature-icon" data-lucide="{{ $icon }}" aria-hidden="true"></i>
        <span class="min-w-0">
            <span class="block text-lg font-semibold">{{ $title }}</span>
            <span class="block text-sm text-zinc-200">{{ $subtitle }}</span>
        </span>
        <i class="ml-auto shrink-0" data-lucide="arrow-up-right" aria-hidden="true"></i>
    </span>
</a>
