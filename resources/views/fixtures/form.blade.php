<x-app-layout :title="__('Partido | LigaHub')">
    <div class="mx-auto max-w-3xl">
        <h1 class="mb-6 text-2xl font-bold">{{ $fixture->exists ? __('Editar partido') : __('Nuevo partido') }}</h1>
        <form method="POST" action="{{ $fixture->exists ? route('fixtures.update', $fixture) : route('fixtures.store') }}"
            class="space-y-5 rounded-lg border border-zinc-700 bg-zinc-900 p-5 sm:p-6">
            @csrf
            @if ($fixture->exists)
                @method('PUT')
            @endif
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <x-forms.label for="season_id" required>{{ __('Temporada') }}</x-forms.label>
                    <x-forms.select name="season_id" :options="$seasons" :selected="$fixture->season_id" required />
                </div>
                <div>
                    <x-forms.label for="matchday" required>{{ __('Jornada') }}</x-forms.label>
                    <x-forms.input name="matchday" type="number" :value="$fixture->matchday" min="1" max="65535" required />
                </div>
                <div>
                    <x-forms.label for="home_team_id" required>{{ __('Equipo local') }}</x-forms.label>
                    <x-forms.select name="home_team_id" :options="$homeTeams" :selected="$fixture->home_team_id" required />
                </div>
                <div>
                    <x-forms.label for="away_team_id" required>{{ __('Equipo visitante') }}</x-forms.label>
                    <x-forms.select name="away_team_id" :options="$awayTeams" :selected="$fixture->away_team_id" required />
                </div>
                <div>
                    <x-forms.label for="date" required>{{ __('Fecha') }}</x-forms.label>
                    <x-forms.date name="date" :value="$fixture->scheduled_at?->format('Y-m-d')" required />
                </div>
                <div>
                    <x-forms.label for="time" required>{{ __('Hora') }}</x-forms.label>
                    <x-forms.input name="time" type="time" :value="$fixture->scheduled_at?->format('H:i')" required />
                </div>
                <div>
                    <x-forms.label for="referee_id">{{ __('&Aacute;rbitro') }}</x-forms.label>
                    <x-forms.select name="referee_id" :options="$referees" :selected="$fixture->referee_id" :placeholder="__('Sin asignar')" />
                </div>
                <div>
                    <x-forms.label for="status" required>{{ __('Estado') }}</x-forms.label>
                    <x-forms.select :translate-options="true" name="status" :options="['scheduled' => __('Programado'), 'completed' => __('Finalizado'), 'postponed' => __('Aplazado'), 'cancelled' => __('Cancelado')]"
                    :selected="$fixture->status ?? 'scheduled'" required />
                </div>
                <div>
                    <x-forms.label for="home_score">{{ __('Goles locales') }}</x-forms.label>
                    <x-forms.input name="home_score" type="number" :value="$fixture->home_score" min="0" max="255" />
                </div>
                <div>
                    <x-forms.label for="away_score">{{ __('Goles visitantes') }}</x-forms.label>
                    <x-forms.input name="away_score" type="number" :value="$fixture->away_score" min="0" max="255" />
                </div>
            </div>
            <button type="submit" class="lh-primary">{{ __('Guardar partido') }}</button>
            <a class="lh-secondary" href="{{ route('fixtures.index') }}">{{ __('Cancelar') }}</a>
        </form>
    </div>
</x-app-layout>
