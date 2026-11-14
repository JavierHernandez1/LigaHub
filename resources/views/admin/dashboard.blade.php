<x-app-layout title="Administración | LigaHub">
    <h1 class="mb-6 text-3xl font-bold">Panel de administración de LigaHub</h1>
    <div class="flex flex-wrap gap-3">
        <a class="lh-primary" href="{{ route('competitions.index') }}">Gestionar competiciones</a>
        <a class="lh-secondary" href="{{ route('fixtures.index') }}">Gestionar partidos</a>
    </div>
</x-app-layout>
