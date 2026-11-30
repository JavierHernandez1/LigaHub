<x-app-layout :title="'Operaciones de temporada | LigaHub'">
    <a class="lh-link mb-4 inline-flex items-center gap-2 text-sm" href="{{ route('competitions.show', $competition) }}">
        <i data-lucide="arrow-left" aria-hidden="true"></i> {{ $competition->name }}
    </a>
    <div class="lh-section-heading"><h1 class="text-xl font-bold">Operaciones · {{ $season->name }}</h1></div>
    @if (isset($operationError))
        <p role="alert" class="my-5 border-l-4 border-red-500 p-4 text-red-300">{{ $operationError }}</p>
    @endif
    <div class="grid gap-8 py-6 md:grid-cols-2">
        <section aria-labelledby="activity">
            <h2 id="activity" class="mb-4 text-lg font-bold">Actividad de temporada</h2>
            <form method="POST" action="{{ route('competitions.seasons.operations.activity', [$competition, $season]) }}">
                @csrf
                <button class="lh-primary" type="submit"><i data-lucide="list-filter" aria-hidden="true"></i> Generar resumen</button>
            </form>
        </section>
        <section aria-labelledby="review">
            <h2 id="review" class="mb-4 text-lg font-bold">Revisión de jornada</h2>
            <form method="POST" action="{{ route('competitions.seasons.operations.review', [$competition, $season]) }}" class="space-y-3">
                @csrf
                <x-forms.label for="matchday" required>Jornada</x-forms.label>
                <x-forms.input name="matchday" type="number" min="1" max="65535" step="1" :value="$matchday ?? null" required />
                <button class="lh-primary" type="submit"><i data-lucide="calendar-days" aria-hidden="true"></i> Revisar jornada</button>
            </form>
        </section>
    </div>
    @if (isset($result))
        <section aria-labelledby="result" class="border-t border-zinc-700 pt-5">
            <h2 id="result" role="status" class="mb-4 text-lg font-bold">Operación completada</h2>
            <pre class="max-w-full overflow-x-auto rounded p-4 text-sm text-zinc-100">{{ $result }}</pre>
        </section>
    @endif
</x-app-layout>
