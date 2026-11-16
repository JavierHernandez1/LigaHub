@props(['fixture'])

<a class="lh-fixture-row" href="{{ route('fixtures.show', $fixture) }}">
    <span class="lh-fixture-meta">
        <time datetime="{{ $fixture->scheduled_at->toIso8601String() }}">{{ $fixture->scheduled_at->format('d/m/Y · H:i') }}</time>
        <x-fixture-status :status="$fixture->status" />
    </span>
    <span class="lh-fixture-teams">
        <span class="lh-fixture-team"><x-team-mark :team="$fixture->homeTeam" /> <span>{{ $fixture->homeTeam->name }}</span></span>
        <span class="lh-score">{{ $fixture->home_score ?? '—' }} <span>:</span> {{ $fixture->away_score ?? '—' }}</span>
        <span class="lh-fixture-team"><x-team-mark :team="$fixture->awayTeam" /> <span>{{ $fixture->awayTeam->name }}</span></span>
    </span>
    <span class="lh-fixture-tail">
        <span>{{ $fixture->venue?->name }}</span>
        <i data-lucide="chevron-right" aria-hidden="true"></i>
    </span>
</a>
