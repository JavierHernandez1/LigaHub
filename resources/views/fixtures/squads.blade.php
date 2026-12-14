<x-app-layout :title="__('Plantillas | LigaHub')">
    <a class="lh-link text-sm" href="{{ route('fixtures.show', $fixture) }}">{{ __('Volver al partido') }}</a>
    <h1 class="my-4 text-2xl font-bold">{{ __('Plantillas del encuentro') }}</h1>
    <div class="grid gap-6 sm:grid-cols-2">
        @foreach ($teams as $team)
            <section>
                <h2 class="mb-3 text-lg font-semibold">{{ $team->name }}</h2>
                <ul class="divide-y divide-zinc-800 border-y border-zinc-800">
                    @forelse ($squads[$team->id] as $member)
                        <li class="flex justify-between gap-3 py-3">
                            <span>{{ $member->player->first_name }} {{ $member->player->last_name }}</span>
                            <span class="text-zinc-300">#{{ $member->squad_number }}</span>
                        </li>
                    @empty
                        <li class="py-3 text-zinc-300">{{ __('Sin jugadores inscritos para esta fecha.') }}</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>
</x-app-layout>
