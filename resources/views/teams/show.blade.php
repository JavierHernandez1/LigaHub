<x-app-layout :title="$team->name.' | LigaHub'">
    <a class="lh-link mb-4 inline-flex items-center gap-2 text-sm" href="{{ route('teams.index') }}">
        <i data-lucide="arrow-left" aria-hidden="true"></i> {{ __('Equipos') }}
    </a>
    <x-section-banner :title="$team->name" :eyebrow="__('Club y plantilla')" image="team-huddle.webp">
        <p class="mt-2 text-zinc-200">{{ $team->city }}</p>
    </x-section-banner>
    <div class="lh-section-heading mt-6">
        <h2 class="text-xl font-semibold">{{ __('Plantilla') }}</h2>
        @if ($canManageSquad)
            <a class="lh-primary" href="{{ route('teams.squad.create', $team) }}">{{ __('Inscribir jugador') }}</a>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-700 text-zinc-300">
                <tr>
                    <th scope="col" class="px-3 py-2">{{ __('Dorsal') }}</th>
                    <th scope="col" class="px-3 py-2">{{ __('Jugador') }}</th>
                    <th scope="col" class="px-3 py-2">{{ __('Temporada') }}</th>
                    <th scope="col" class="px-3 py-2">{{ __('Baja') }}</th>
                    <th scope="col" class="px-3 py-2">{{ __('Acciones') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-800">
                @forelse ($memberships as $member)
                    @php($name = $member->player->first_name.' '.$member->player->last_name)
                    <tr>
                        <td class="px-3 py-3">{{ $member->squad_number }}</td>
                        <td class="px-3 py-3">
                            @if (!$member->player->trashed() && auth()->user()->can('view', $member->player))
                                <a class="lh-link" href="{{ route('players.show', $member->player) }}">{{ $name }}</a>
                            @else
                                {{ $name }}
                            @endif
                        </td>
                        <td class="px-3 py-3">{{ $member->season->name }}</td>
                        <td class="px-3 py-3">{{ $member->left_on?->format('d/m/Y') ?? '—' }}</td>
                        <td class="px-3 py-3">
                            @if ($canManageSquad)
                                <a class="lh-link" href="{{ route('teams.squad.edit', [$team, $member]) }}">{{ __('Editar') }}</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="px-3 py-4 text-zinc-300" colspan="5">{{ __('Sin jugadores inscritos.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $memberships->links() }}</div>

    @can('assignCoach', $team)
        <section class="mt-8 max-w-lg space-y-4 border-t border-zinc-800 pt-5">
            <h2 class="text-xl font-semibold">{{ __('Responsables del equipo') }}</h2>
            <ul class="space-y-2">
                @foreach ($coaches as $coach)
                    <li class="flex items-center justify-between gap-3">
                        {{ $coach->name }}
                        <form method="POST" action="{{ route('teams.coaches.destroy', [$team, $coach]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="lh-secondary">{{ __('Retirar') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('teams.coaches.store', $team) }}" class="space-y-3">
                @csrf
                <x-forms.label for="user_id" required>{{ __('Responsable') }}</x-forms.label>
                <x-forms.select name="user_id" :options="$coachOptions" required />
                <button type="submit" class="lh-primary">{{ __('Asignar responsable') }}</button>
            </form>
        </section>
    @endcan
</x-app-layout>
