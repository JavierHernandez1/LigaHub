<x-app-layout :title="__('Equipos | LigaHub')">
    <x-section-banner :title="__('Equipos')" :eyebrow="__('Clubes y plantillas')" image="team-huddle.webp" />
    <a class="lh-secondary mt-4 inline-flex" href="{{ route('manage.teams') }}">{{ __('Gestión en directo') }}</a>
    <ul class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($teams as $team)
            <li>
                <a class="lh-module" href="{{ route('teams.show', $team) }}">
                    <x-team-mark :team="$team" class="lh-team-mark-lg" />
                    <span class="min-w-0">
                        <span class="block font-semibold">{{ $team->name }}</span>
                        <span class="block text-sm text-zinc-300">{{ $team->city }}</span>
                    </span>
                    <i class="ml-auto shrink-0" data-lucide="chevron-right" aria-hidden="true"></i>
                </a>
            </li>
        @empty
            <li class="lh-empty col-span-full"><i data-lucide="users" aria-hidden="true"></i> {{ __('No hay equipos disponibles.') }}</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $teams->links() }}</div>
</x-app-layout>
