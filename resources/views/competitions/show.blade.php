<x-app-layout>
    <div class="mx-auto max-w-3xl p-6">
        <article class="rounded-lg border border-zinc-700 bg-zinc-900 p-5 sm:p-6">
            <h1 class="mb-4 text-2xl font-bold">{{ $competition->name }}</h1>

            <p><strong>Slug:</strong> {{ $competition->slug }}</p>
            <p><strong>Tipo:</strong> {{ $competition->type }}</p>
            <p><strong>Organizador:</strong> {{ $competition->organizer ?: 'Sin especificar' }}</p>

            <div class="mt-4">
                <h2 class="font-semibold">Descripción</h2>
                <p class="mt-1 whitespace-pre-line">{{ $competition->description ?: 'Sin descripción.' }}</p>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('competitions.index') }}"
                   class="lh-secondary">Volver al listado</a>

                @can('update', $competition)
                    <a href="{{ route('competitions.edit', $competition) }}"
                       class="lh-primary">Editar</a>
                @endcan
            </div>
        </article>
    </div>
</x-app-layout>
