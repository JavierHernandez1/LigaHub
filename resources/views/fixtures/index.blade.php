<x-app-layout title="Partidos | LigaHub">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Partidos</h1>
        @can('create', App\Models\Fixture::class)
            <a class="lh-primary" href="{{ route('fixtures.create') }}">Nuevo partido</a>
        @endcan
    </div>
    <form method="GET" action="{{ route('fixtures.index') }}" class="mb-6 space-y-4">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <x-forms.label for="team">Equipo</x-forms.label>
                <x-forms.select name="team" :options="$teams" :selected="$filters['team'] ?? null" placeholder="Todos" />
            </div>
            <div>
                <x-forms.label for="status">Estado</x-forms.label>
                <x-forms.select name="status"
                    :options="['scheduled' => 'Programado', 'completed' => 'Finalizado', 'postponed' => 'Aplazado', 'cancelled' => 'Cancelado']"
                    :selected="$filters['status'] ?? null" placeholder="Todos" />
            </div>
            <div>
                <x-forms.label for="from">Desde</x-forms.label>
                <x-forms.date name="from" :value="$filters['from'] ?? null" />
            </div>
            <div>
                <x-forms.label for="until">Hasta</x-forms.label>
                <x-forms.date name="until" :value="$filters['until'] ?? null" />
            </div>
        </div>
        @if (auth()->user()->hasRole('referee'))
            <x-forms.checkbox name="mine" :checked="(bool) ($filters['mine'] ?? false)">Mis partidos asignados</x-forms.checkbox>
        @endif
        <button type="submit" class="lh-primary">Filtrar</button>
        <a class="lh-secondary" href="{{ route('fixtures.index') }}">Limpiar</a>
    </form>
    <ul class="divide-y divide-zinc-800 border-y border-zinc-800">
        @forelse ($fixtures as $fixture)
            <li class="flex flex-wrap items-center justify-between gap-2 py-4">
                <a class="lh-link font-semibold" href="{{ route('fixtures.show', $fixture) }}">
                    {{ $fixture->homeTeam->name }} &ndash; {{ $fixture->awayTeam->name }}
                </a>
                <span class="text-sm text-zinc-300">{{ $fixture->scheduled_at->format('d/m/Y H:i') }}</span>
            </li>
        @empty
            <li class="py-4 text-zinc-300">Todavía no hay partidos.</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $fixtures->links() }}</div>
</x-app-layout>
