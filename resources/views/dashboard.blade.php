<x-app-layout title="Panel | LigaHub">
    <h1 class="mb-2 text-3xl font-bold">Panel de LigaHub</h1>
    <p class="mb-6 text-zinc-300">{{ auth()->user()->name }}</p>
    <div class="flex flex-wrap gap-4">
        <a class="lh-secondary" href="{{ route('competitions.index') }}">Competiciones</a>
        <a class="lh-secondary" href="{{ route('fixtures.index') }}">Partidos</a>
    </div>
</x-app-layout>
