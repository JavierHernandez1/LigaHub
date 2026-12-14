<x-app-layout :title="__('Partido | LigaHub')">
    <a class="lh-link mb-4 inline-flex items-center gap-2 text-sm" href="{{ route('fixtures.index') }}">
        <i data-lucide="arrow-left" aria-hidden="true"></i> {{ __('Partidos') }}
    </a>
    <header class="lh-banner lh-match">
        <img src="{{ asset('images/football/municipal-pitch.webp') }}" width="1100" height="550" alt="">
        <div class="lh-match-content">
            <div class="flex flex-wrap items-center justify-center gap-3">
                <p class="lh-kicker">{{ __('Jornada') }} {{ $fixture->matchday }}</p>
                <x-fixture-status :status="$fixture->status" />
            </div>
            <h1 class="lh-match-score">
                <span><x-team-mark :team="$fixture->homeTeam" class="lh-team-mark-lg" />{{ $fixture->homeTeam->name }}</span>
                <strong class="lh-score">{{ $fixture->home_score ?? '—' }} <span>:</span> {{ $fixture->away_score ?? '—' }}</strong>
                <span><x-team-mark :team="$fixture->awayTeam" class="lh-team-mark-lg" />{{ $fixture->awayTeam->name }}</span>
            </h1>
            <div class="lh-match-info">
                <span><i data-lucide="calendar-days" aria-hidden="true"></i> {{ $fixture->scheduled_at->format('d/m/Y · H:i') }}</span>
                @if ($fixture->venue)
                    <span><i data-lucide="map-pin" aria-hidden="true"></i> {{ $fixture->venue->name }}</span>
                @endif
                @if ($fixture->referee)
                    <span>{{ __('Árbitro:') }} {{ $fixture->referee->name }}</span>
                @endif
            </div>
        </div>
    </header>
    <div class="my-6 flex flex-wrap gap-3">
        @can('viewSquads', $fixture)
            <a class="lh-secondary" href="{{ route('fixtures.squads', $fixture) }}">{{ __('Consultar plantillas') }}</a>
        @endcan
        @can('update', $fixture)
            <a class="lh-primary" href="{{ route('fixtures.edit', $fixture) }}">{{ __('Editar partido') }}</a>
        @endcan
        @can('delete', $fixture)
            <form method="POST" action="{{ route('fixtures.destroy', $fixture) }}"
                onsubmit="return confirm({{ Js::from(__('¿Retirar este partido del calendario?')) }})">
                @csrf
                @method('DELETE')
                <button class="lh-secondary" type="submit">{{ __('Retirar') }}</button>
            </form>
        @endcan
    </div>
    @can('recordResult', $fixture)
        <form method="POST" action="{{ route('fixtures.result', $fixture) }}" class="lh-filter max-w-lg">
            @csrf
            @method('PATCH')
            <h2 class="text-xl font-semibold">{{ __('Registrar resultado') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-forms.label for="home_score" required>{{ __('Goles locales') }}</x-forms.label>
                    <x-forms.input name="home_score" type="number" min="0" max="255" :value="$fixture->home_score" required />
                </div>
                <div>
                    <x-forms.label for="away_score" required>{{ __('Goles visitantes') }}</x-forms.label>
                    <x-forms.input name="away_score" type="number" min="0" max="255" :value="$fixture->away_score" required />
                </div>
            </div>
            <button type="submit" class="lh-primary">{{ __('Guardar resultado') }}</button>
        </form>
    @endcan
    <h2 class="mb-3 text-xl font-semibold">{{ __('Eventos del acta') }}</h2>
    <ul class="lh-list">
        @forelse ($fixture->events->sortBy('minute') as $event)
            <li class="lh-event">
                <span class="lh-event-minute">{{ $event->minute }}{{ $event->extra_minute ? '+'.$event->extra_minute : '' }}′</span>
                <div class="min-w-0">
                    <p>
                        <strong>{{ __(['goal' => 'Gol', 'assist' => 'Asistencia', 'yellow_card' => 'Amarilla', 'red_card' => 'Roja', 'substitution' => 'Sustitución'][$event->type] ?? $event->type) }}</strong>
                        · {{ $event->team->name }}
                        @if ($event->player)
                            · {{ $event->player->first_name }} {{ $event->player->last_name }}
                        @endif
                    </p>
                    @if ($event->notes)
                        <p class="mt-1 text-sm text-zinc-300">{{ $event->notes }}</p>
                    @endif
                </div>
            </li>
        @empty
            <li class="lh-empty">{{ __('Sin eventos registrados.') }}</li>
        @endforelse
    </ul>
</x-app-layout>
