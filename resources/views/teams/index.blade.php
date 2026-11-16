<x-app-layout title="Equipos | LigaHub">
    <h1 class="mb-6 text-2xl font-bold">Equipos</h1>
    <ul class="divide-y divide-zinc-800 border-y border-zinc-800">
        @forelse ($teams as $team)
            <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                <a class="lh-link font-semibold" href="{{ route('teams.show', $team) }}">{{ $team->name }}</a>
                <span class="text-sm text-zinc-300">{{ $team->city }}</span>
            </li>
        @empty
            <li class="py-4 text-zinc-300">No hay equipos disponibles.</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $teams->links() }}</div>
</x-app-layout>
