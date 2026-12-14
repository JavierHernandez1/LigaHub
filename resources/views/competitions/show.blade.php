<x-app-layout :title="$competition->name.' | LigaHub'">
    <a class="lh-link mb-4 inline-flex items-center gap-2 text-sm" href="{{ route('competitions.index') }}">
        <i data-lucide="arrow-left" aria-hidden="true"></i> {{ __('Competiciones') }}
    </a>
    <x-section-banner :title="$competition->name"
        :eyebrow="__(App\Models\Competition::TYPES[$competition->type] ?? $competition->type)">
        @if ($competition->organizer)
            <p class="mt-2 text-zinc-200">{{ $competition->organizer }}</p>
        @endif
        <x-slot:actions>
            @can('update', $competition)
                <a class="lh-primary" href="{{ route('competitions.edit', $competition) }}">{{ __('Editar competición') }}</a>
            @endcan
        </x-slot:actions>
    </x-section-banner>

    @if ($competition->description)
        <p class="mt-5 max-w-3xl whitespace-pre-line text-zinc-300">{{ $competition->description }}</p>
    @endif

    <section class="mt-8" aria-labelledby="temporadas">
        <div class="lh-section-heading"><h2 id="temporadas">{{ __('Temporadas') }}</h2></div>
        <ul class="lh-season-list">
            @forelse ($seasons as $season)
                <li>
                    <div class="min-w-0">
                        <h3 class="font-bold">{{ $season->name }}</h3>
                        @if ($season->category)
                            <p class="text-sm text-zinc-300">{{ $season->category->name }}</p>
                        @endif
                        <p class="mt-1 text-sm text-zinc-300">
                            <time datetime="{{ $season->starts_on->toDateString() }}">{{ $season->starts_on->format('d/m/Y') }}</time>
                            –
                            <time datetime="{{ $season->ends_on->toDateString() }}">{{ $season->ends_on->format('d/m/Y') }}</time>
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @can('update', $competition)
                            <a class="lh-secondary" href="{{ route('competitions.seasons.operations.show', [$competition, $season]) }}">
                                <i data-lucide="list-filter" aria-hidden="true"></i> {{ __('Operaciones') }}
                            </a>
                        @endcan
                        <a class="lh-secondary" href="{{ route('fixtures.index', ['season' => $season->id]) }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i> {{ __('Ver calendario') }}
                        </a>
                    </div>
                </li>
            @empty
                <li class="text-zinc-300">{{ __('Todavía no hay temporadas registradas.') }}</li>
            @endforelse
        </ul>
    </section>
</x-app-layout>
