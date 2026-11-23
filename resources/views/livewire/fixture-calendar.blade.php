<section wire:poll.30s.visible aria-label="Calendario de partidos">
    <form method="GET" action="{{ route('fixtures.index') }}" wire:submit="applyFilters" class="lh-filter">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="min-w-0 lg:col-span-2">
                <x-forms.label for="season">Temporada</x-forms.label>
                <x-forms.select name="season" wire:model.live="season" :options="$seasons" :selected="$season" placeholder="Todas" />
            </div>
            <div class="min-w-0">
                <x-forms.label for="team">Equipo</x-forms.label>
                <x-forms.select name="team" wire:model.live="team" :options="$teams" :selected="$team" placeholder="Todos" />
            </div>
            <div class="min-w-0">
                <x-forms.label for="status">Estado</x-forms.label>
                <x-forms.select name="status" wire:model.live="status"
                    :options="['scheduled' => 'Programado', 'completed' => 'Finalizado', 'postponed' => 'Aplazado', 'cancelled' => 'Cancelado']"
                    :selected="$status" placeholder="Todos" />
            </div>
            <div class="min-w-0">
                <x-forms.label for="from">Desde</x-forms.label>
                <x-forms.date name="from" wire:model.change="from" :value="$from" />
            </div>
            <div class="min-w-0">
                <x-forms.label for="until">Hasta</x-forms.label>
                <x-forms.date name="until" wire:model.change="until" :value="$until" />
            </div>
        </div>
        @if (auth()->user()->hasRole('referee'))
            <x-forms.checkbox name="mine" wire:model.live="mine" :checked="$mine">Mis partidos asignados</x-forms.checkbox>
        @endif
        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" wire:loading.attr="disabled" class="lh-primary"><i data-lucide="list-filter" aria-hidden="true"></i> Filtrar</button>
            <button type="button" wire:click="clearFilters" wire:loading.attr="disabled" class="lh-secondary">Limpiar</button>
            <button type="button" wire:click="$refresh" wire:loading.attr="disabled" class="lh-icon-button" aria-label="Actualizar calendario" title="Actualizar calendario">
                <i data-lucide="refresh-cw" aria-hidden="true"></i>
            </button>
            <span class="min-h-5 text-sm text-zinc-300" role="status" aria-live="polite"><span wire:loading.delay>Actualizando…</span></span>
        </div>
    </form>
    <p wire:offline class="mb-4 text-sm text-red-300" role="status">Sin conexión. El calendario se actualizará al volver a conectarte.</p>
    @if ($errors->any())
        <div role="alert" class="mb-4 text-sm text-red-300">Revisa los filtros seleccionados.</div>
    @endif
    <ul class="lh-list" wire:loading.class="opacity-60">
        @forelse ($fixtures as $fixture)
            <li wire:key="fixture-{{ $fixture->id }}"><x-fixture-row :fixture="$fixture" /></li>
        @empty
            <li class="lh-empty"><i data-lucide="calendar-days" aria-hidden="true"></i> No hay partidos con estos filtros.</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $fixtures->links() }}</div>
</section>
