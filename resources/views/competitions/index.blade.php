<x-app-layout title="Competiciones | LigaHub">
    <x-section-banner title="Competiciones" eyebrow="Ligas, copas y torneos">
        <x-slot:actions>
            <a href="{{ route('manage.competitions') }}" class="lh-secondary">Gestión en directo</a>
            @can('create', App\Models\Competition::class)
                <a href="{{ route('competitions.create') }}" class="lh-primary"><i data-lucide="plus" aria-hidden="true"></i> Nueva competición</a>
            @endcan
        </x-slot:actions>
    </x-section-banner>
    <form method="GET" action="{{ route('competitions.index') }}" class="lh-filter">
        <div class="flex flex-wrap items-end gap-3">
            <div class="w-full min-w-0 sm:w-52">
                <x-forms.label for="type">Tipo</x-forms.label>
                <x-forms.select name="type" :options="App\Models\Competition::TYPES" :selected="$filters['type'] ?? null" placeholder="Todos" />
            </div>
            <div class="py-3">
                <x-forms.checkbox name="active" :checked="(bool) ($filters['active'] ?? false)">Temporada activa hoy</x-forms.checkbox>
            </div>
            <button type="submit" class="lh-primary"><i data-lucide="list-filter" aria-hidden="true"></i> Filtrar</button>
            <a class="lh-secondary" href="{{ route('competitions.index') }}">Limpiar</a>
        </div>
    </form>
    <div class="grid gap-3 md:grid-cols-2">
        @forelse ($competitions as $competition)
            <article class="lh-entry">
                <i class="lh-entry-icon" data-lucide="trophy" aria-hidden="true"></i>
                <div class="min-w-0">
                    <p class="lh-kicker">{{ App\Models\Competition::TYPES[$competition->type] ?? $competition->type }}</p>
                    <h2 class="text-lg font-semibold">
                        <a class="lh-link" href="{{ route('competitions.show', $competition) }}">
                            {{ $competition->name }}
                        </a>
                    </h2>
                    @if ($competition->organizer)
                        <p class="mt-1 text-sm text-zinc-300">{{ $competition->organizer }}</p>
                    @endif
                    <div class="flex flex-wrap items-center gap-3 pt-2 text-sm">
                        @can('update', $competition)
                            <a class="lh-link" href="{{ route('competitions.edit', $competition) }}">Editar</a>
                        @endcan

                        @can('delete', $competition)
                            <form method="POST" action="{{ route('competitions.destroy', $competition) }}"
                                onsubmit="return confirm('¿Seguro que quieres eliminar esta competición?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-red-300 hover:underline" type="submit">Eliminar</button>
                            </form>
                        @endcan
                    </div>
                </div>
            </article>
        @empty
            <p class="lh-empty col-span-full">
                Todavía no hay competiciones registradas.
            </p>
        @endforelse
    </div>
    <div class="mt-6">{{ $competitions->links() }}</div>
</x-app-layout>
