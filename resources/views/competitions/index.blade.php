<x-app-layout>
    <div class="mx-auto max-w-7xl p-6">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold">Competiciones</h1>

            @can('create', App\Models\Competition::class)
                <a href="{{ route('competitions.create') }}"
                   class="lh-primary">
                    Nueva competición
                </a>
            @endcan
        </div>

        <form method="GET" action="{{ route('competitions.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
            <div class="w-full sm:w-52">
                <x-forms.label for="type">Tipo</x-forms.label>
                <x-forms.select name="type" :options="App\Models\Competition::TYPES" :selected="$filters['type'] ?? null" placeholder="Todos" />
            </div>
            <div class="py-3">
                <x-forms.checkbox name="active" :checked="(bool) ($filters['active'] ?? false)">Temporada activa hoy</x-forms.checkbox>
            </div>
            <button type="submit" class="lh-primary">Filtrar</button>
            <a class="lh-secondary" href="{{ route('competitions.index') }}">Limpiar</a>
        </form>
        @forelse ($competitions as $competition)
            <article class="mb-4 rounded-lg border border-zinc-700 bg-zinc-900 p-5">
                <h2 class="text-lg font-semibold">
                    <a href="{{ route('competitions.show', $competition) }}">
                        {{ $competition->name }}
                    </a>
                </h2>

                <p class="mt-1 text-sm text-zinc-300">
                    Tipo: {{ $competition->type }}
                    @if ($competition->organizer)
                        · Organizador: {{ $competition->organizer }}
                    @endif
                </p>

                @can('update', $competition)
                    <a class="lh-link mt-3 inline-block"
                       href="{{ route('competitions.edit', $competition) }}">
                        Editar
                    </a>
                @endcan

                @can('delete', $competition)
                    <form class="mt-2"
                          method="POST"
                          action="{{ route('competitions.destroy', $competition) }}"
                          onsubmit="return confirm('¿Seguro que quieres eliminar esta competición?')">
                        @csrf
                        @method('DELETE')
                        <button class="text-red-300 hover:underline" type="submit">Eliminar</button>
                    </form>
                @endcan
            </article>
        @empty
            <p class="rounded-lg border border-zinc-700 bg-zinc-900 p-5">
                Todavía no hay competiciones registradas.
            </p>
        @endforelse

        <div class="mt-6">
            {{ $competitions->links() }}
        </div>
    </div>
</x-app-layout>
