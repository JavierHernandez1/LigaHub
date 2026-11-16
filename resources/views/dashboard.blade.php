<x-app-layout title="Panel | LigaHub">
    <x-section-banner title="Panel de LigaHub" eyebrow="Mi jornada" image="team-huddle.webp">
        <p class="mt-2 text-zinc-200">{{ auth()->user()->name }}</p>
        <x-slot:actions>
            <a class="lh-secondary" href="{{ route('competitions.index') }}"><i data-lucide="trophy" aria-hidden="true"></i> Competiciones</a>
            <a class="lh-primary" href="{{ route('fixtures.index') }}"><i data-lucide="calendar-days" aria-hidden="true"></i> Calendario</a>
        </x-slot:actions>
    </x-section-banner>

    <section class="mt-8" aria-labelledby="proximos">
        <div class="lh-section-heading">
            <h2 id="proximos">Próximos partidos</h2>
            <a class="lh-link text-sm" href="{{ route('fixtures.index', ['status' => 'scheduled']) }}">Ver calendario</a>
        </div>
        <ul class="lh-list">
            @forelse ($upcoming as $fixture)
                <li><x-fixture-row :fixture="$fixture" /></li>
            @empty
                <li class="lh-empty"><i data-lucide="calendar-days" aria-hidden="true"></i> No hay partidos próximos en el calendario.</li>
            @endforelse
        </ul>
    </section>

    <section class="mt-8" aria-labelledby="resultados">
        <div class="lh-section-heading">
            <h2 id="resultados">Últimos resultados</h2>
            <a class="lh-link text-sm" href="{{ route('fixtures.index', ['status' => 'completed']) }}">Ver resultados</a>
        </div>
        <ul class="lh-list">
            @forelse ($results as $fixture)
                <li><x-fixture-row :fixture="$fixture" /></li>
            @empty
                <li class="lh-empty"><i data-lucide="goal" aria-hidden="true"></i> Todavía no hay resultados registrados.</li>
            @endforelse
        </ul>
    </section>
</x-app-layout>
