<section wire:poll.30s.visible aria-label="{{ __('Calendario de partidos') }}">
    <form method="GET" action="{{ route('fixtures.index') }}" wire:submit="applyFilters" class="lh-filter">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="min-w-0 lg:col-span-2">
                <x-forms.label for="season">{{ __('Temporada') }}</x-forms.label>
                <x-forms.select name="season" wire:model.live="season" :options="$seasons" :selected="$season" :placeholder="__('Todas')" />
            </div>
            <div class="min-w-0">
                <x-forms.label for="team">{{ __('Equipo') }}</x-forms.label>
                <x-forms.select name="team" wire:model.live="team" :options="$teams" :selected="$team" :placeholder="__('Todos')" />
            </div>
            <div class="min-w-0">
                <x-forms.label for="status">{{ __('Estado') }}</x-forms.label>
                <x-forms.select :translate-options="true" name="status" wire:model.live="status"
                    :options="['scheduled' => __('Programado'), 'completed' => __('Finalizado'), 'postponed' => __('Aplazado'), 'cancelled' => __('Cancelado')]"
                    :selected="$status" :placeholder="__('Todos')" />
            </div>
            <div class="min-w-0">
                <x-forms.label for="from">{{ __('Desde') }}</x-forms.label>
                <x-forms.date name="from" wire:model.change="from" :value="$from" />
            </div>
            <div class="min-w-0">
                <x-forms.label for="until">{{ __('Hasta') }}</x-forms.label>
                <x-forms.date name="until" wire:model.change="until" :value="$until" />
            </div>
        </div>
        @if (auth()->user()->hasRole('referee'))
            <x-forms.checkbox name="mine" wire:model.live="mine" :checked="$mine">{{ __('Mis partidos asignados') }}</x-forms.checkbox>
        @endif
        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" wire:loading.attr="disabled" class="lh-primary"><i data-lucide="list-filter" aria-hidden="true"></i> {{ __('Filtrar') }}</button>
            <button type="button" wire:click="clearFilters" wire:loading.attr="disabled" class="lh-secondary">{{ __('Limpiar') }}</button>
            <button type="button" wire:click="$refresh" wire:loading.attr="disabled" class="lh-icon-button" aria-label="{{ __('Actualizar calendario') }}" title="{{ __('Actualizar calendario') }}">
                <i data-lucide="refresh-cw" aria-hidden="true"></i>
            </button>
            <span class="min-h-5 text-sm text-zinc-300" role="status" aria-live="polite"><span wire:loading.delay>{{ __('Actualizando…') }}</span></span>
        </div>
    </form>
    <p wire:offline class="mb-4 text-sm text-red-300" role="status">{{ __('Sin conexión. El calendario se actualizará al volver a conectarte.') }}</p>
    @if ($errors->any())
        <div role="alert" class="mb-4 text-sm text-red-300">{{ __('Revisa los filtros seleccionados.') }}</div>
    @endif
    <ul class="lh-list" wire:loading.class="opacity-60">
        @forelse ($fixtures as $fixture)
            <li wire:key="fixture-{{ $fixture->id }}"><x-fixture-row :fixture="$fixture" /></li>
        @empty
            <li class="lh-empty"><i data-lucide="calendar-days" aria-hidden="true"></i> {{ __('No hay partidos con estos filtros.') }}</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $fixtures->links() }}</div>
</section>
