<x-app-layout title="Partido | LigaHub">
    <a class="lh-link text-sm" href="{{ route('fixtures.index') }}">Partidos</a>
    <h1 class="my-4 text-2xl font-bold">{{ $fixture->homeTeam->name }} &ndash; {{ $fixture->awayTeam->name }}</h1>
    <p class="text-lg">{{ $fixture->home_score ?? '—' }} : {{ $fixture->away_score ?? '—' }}</p>
    <p class="mt-2 text-zinc-300">
        Jornada {{ $fixture->matchday }} · {{ $fixture->scheduled_at->format('d/m/Y H:i') }}
        · {{ ['scheduled' => 'Programado', 'completed' => 'Finalizado', 'postponed' => 'Aplazado', 'cancelled' => 'Cancelado'][$fixture->status] ?? $fixture->status }}
    </p>
    @if ($fixture->referee)
        <p class="mt-2 text-zinc-300">&Aacute;rbitro {{ $fixture->referee->name }}</p>
    @endif
    <div class="my-6 flex flex-wrap gap-3">
        @can('viewSquads', $fixture)
            <a class="lh-secondary" href="{{ route('fixtures.squads', $fixture) }}">Consultar plantillas</a>
        @endcan
        @can('update', $fixture)
            <a class="lh-primary" href="{{ route('fixtures.edit', $fixture) }}">Editar partido</a>
        @endcan
        @can('delete', $fixture)
            <form method="POST" action="{{ route('fixtures.destroy', $fixture) }}"
                onsubmit="return confirm('¿Retirar este partido del calendario?')">
                @csrf
                @method('DELETE')
                <button class="lh-secondary" type="submit">Retirar</button>
            </form>
        @endcan
    </div>
    @can('recordResult', $fixture)
        <form method="POST" action="{{ route('fixtures.result', $fixture) }}" class="my-6 max-w-lg space-y-4">
            @csrf
            @method('PATCH')
            <h2 class="text-xl font-semibold">Registrar resultado</h2>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-forms.label for="home_score" required>Goles locales</x-forms.label>
                    <x-forms.input name="home_score" type="number" min="0" max="255" :value="$fixture->home_score" required />
                </div>
                <div>
                    <x-forms.label for="away_score" required>Goles visitantes</x-forms.label>
                    <x-forms.input name="away_score" type="number" min="0" max="255" :value="$fixture->away_score" required />
                </div>
            </div>
            <button type="submit" class="lh-primary">Guardar resultado</button>
        </form>
    @endcan
    <h2 class="mb-3 text-xl font-semibold">Eventos del acta</h2>
    <ul class="divide-y divide-zinc-800">
        @forelse ($fixture->events->sortBy('minute') as $event)
            <li class="py-3">
                <span class="font-semibold">{{ $event->minute }}{{ $event->extra_minute ? '+'.$event->extra_minute : '' }}′</span>
                {{ ['goal' => 'Gol', 'assist' => 'Asistencia', 'yellow_card' => 'Amarilla', 'red_card' => 'Roja', 'substitution' => 'Sustitución'][$event->type] ?? $event->type }}
                · {{ $event->team->name }}
                @if ($event->player)
                    · {{ $event->player->first_name }} {{ $event->player->last_name }}
                @endif
                @if ($event->notes)
                    <p class="mt-1 text-sm text-zinc-300">{{ $event->notes }}</p>
                @endif
            </li>
        @empty
            <li class="py-3 text-zinc-300">Sin eventos registrados.</li>
        @endforelse
    </ul>
</x-app-layout>
