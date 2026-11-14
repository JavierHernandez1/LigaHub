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
