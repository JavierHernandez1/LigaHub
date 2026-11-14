<x-app-layout title="Partidos | LigaHub">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Partidos</h1>
        @can('create', App\Models\Fixture::class)
            <a class="lh-primary" href="{{ route('fixtures.create') }}">Nuevo partido</a>
        @endcan
    </div>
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
