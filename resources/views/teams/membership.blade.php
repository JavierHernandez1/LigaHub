<x-app-layout :title="__('Afiliación | LigaHub')">
    <a class="lh-link text-sm" href="{{ route('teams.show', $team) }}">{{ $team->name }}</a>
    <h1 class="my-4 text-2xl font-bold">{{ $membership ? __('Editar afiliación') : __('Inscribir jugador') }}</h1>
    <form method="POST" action="{{ $membership ? route('teams.squad.update', [$team, $membership]) : route('teams.squad.store', $team) }}"
        class="max-w-2xl space-y-5">
        @csrf
        @if ($membership)
            @method('PATCH')
            <p>{{ $membership->player->first_name }} {{ $membership->player->last_name }} · {{ $membership->season->name }}</p>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-forms.label for="first_name" required>{{ __('Nombre') }}</x-forms.label>
                    <x-forms.input name="first_name" maxlength="255" required />
                </div>
                <div>
                    <x-forms.label for="last_name" required>{{ __('Apellidos') }}</x-forms.label>
                    <x-forms.input name="last_name" maxlength="255" required />
                </div>
                <div>
                    <x-forms.label for="season_id" required>{{ __('Temporada') }}</x-forms.label>
                    <x-forms.select name="season_id" :options="$seasons" required />
                </div>
                <div>
                    <x-forms.label for="joined_on" required>{{ __('Fecha de alta') }}</x-forms.label>
                    <x-forms.date name="joined_on" required />
                </div>
            </div>
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-forms.label for="squad_number" required>{{ __('Dorsal') }}</x-forms.label>
                <x-forms.input name="squad_number" type="number" min="1" max="99" :value="$membership?->squad_number" required />
            </div>
            <div>
                <x-forms.label for="position" required>{{ __('Posición') }}</x-forms.label>
                <x-forms.select :translate-options="true" name="position" :options="App\Models\PlayerTeam::POSITIONS" :selected="$membership?->position" required />
            </div>
        </div>
        @if ($membership)
            <div>
                <x-forms.label for="left_on">{{ __('Fecha de baja') }}</x-forms.label>
                <x-forms.date name="left_on" :value="$membership->left_on?->format('Y-m-d')" />
            </div>
        @endif
        <x-forms.checkbox name="is_captain" :checked="$membership?->is_captain ?? false">{{ __('Capitanía') }}</x-forms.checkbox>
        <button type="submit" class="lh-primary">{{ __('Guardar') }}</button>
        <a class="lh-secondary" href="{{ route('teams.show', $team) }}">{{ __('Cancelar') }}</a>
    </form>
</x-app-layout>
