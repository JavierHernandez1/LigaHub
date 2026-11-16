<x-app-layout title="Partidos | LigaHub">
    <x-section-banner title="Partidos" eyebrow="Calendario y resultados">
        <x-slot:actions>
            @can('create', App\Models\Fixture::class)
                <a class="lh-primary" href="{{ route('fixtures.create') }}"><i data-lucide="plus" aria-hidden="true"></i> Nuevo partido</a>
            @endcan
        </x-slot:actions>
    </x-section-banner>

    <form method="GET" action="{{ route('fixtures.index') }}" class="lh-filter">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="min-w-0 lg:col-span-2">
                <x-forms.label for="season">Temporada</x-forms.label>
                <x-forms.select name="season" :options="$seasons" :selected="$filters['season'] ?? null" placeholder="Todas" />
            </div>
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
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="lh-primary"><i data-lucide="list-filter" aria-hidden="true"></i> Filtrar</button>
            <a class="lh-secondary" href="{{ route('fixtures.index') }}">Limpiar</a>
        </div>
    </form>
    <ul class="lh-list">
        @forelse ($fixtures as $fixture)
            <li><x-fixture-row :fixture="$fixture" /></li>
        @empty
            <li class="lh-empty"><i data-lucide="calendar-days" aria-hidden="true"></i> No hay partidos con estos filtros.</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $fixtures->links() }}</div>
</x-app-layout>
