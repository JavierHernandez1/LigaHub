<div>
    <form wire:submit="generate" class="lh-filter grid items-end gap-4 md:grid-cols-3">
        <div><x-forms.label for="report">Informe</x-forms.label><x-forms.select name="report" wire:model.live="report" :options="$types" :selected="$report" :placeholder="null" /></div>
        <div><x-forms.label for="competition">Competición</x-forms.label><x-forms.select name="competition" wire:model.live="competition" :options="$competitions" :selected="$competition" /></div>
        <div><x-forms.label for="season">Temporada</x-forms.label><x-forms.select name="season" wire:model.live="season" :options="$seasons" :selected="$season" /></div>
        @if ($report !== 'season')<div><x-forms.label for="team">Equipo</x-forms.label><x-forms.select name="team" wire:model.live="team" :options="$teams" :selected="$team" :placeholder="$report === 'squad' ? 'Selecciona un equipo' : 'Todos'" /></div>@endif
        @if ($report === 'calendar')
            <div><x-forms.label for="matchday">Jornada</x-forms.label><x-forms.input name="matchday" type="number" wire:model.change="matchday" :value="$matchday" /></div>
            <div><x-forms.label for="status">Estado</x-forms.label><x-forms.select name="status" wire:model.live="status" :options="['scheduled' => 'Programado', 'completed' => 'Finalizado', 'postponed' => 'Aplazado', 'cancelled' => 'Cancelado']" placeholder="Todos" /></div>
            <div><x-forms.label for="from">Desde</x-forms.label><x-forms.date name="from" wire:model.change="from" :value="$from" /></div>
            <div><x-forms.label for="until">Hasta</x-forms.label><x-forms.date name="until" wire:model.change="until" :value="$until" /></div>
        @endif
        <button class="lh-primary" type="submit" wire:loading.attr="disabled"><i data-lucide="list-filter" aria-hidden="true"></i> Preparar informe</button>
    </form>
    <x-manager-feedback />
    @error('report')<p role="alert" class="text-red-300">{{ $message }}</p>@enderror
    @if (empty($seasons))<p class="lh-empty">No hay temporadas disponibles para esta selección.</p>@endif
    @if ($downloadUrl)
        <a class="lh-primary my-5 inline-flex" href="{{ $downloadUrl }}">Descargar PDF</a>
    @endif
    @if ($preview !== null)
        <ul class="lh-list">
            @forelse ($preview as $fixture)<li wire:key="preview-{{ $fixture->id }}"><x-fixture-row :fixture="$fixture" /></li>
            @empty<li class="lh-empty">No hay partidos con estos filtros.</li>@endforelse
        </ul>
        <div class="mt-5">{{ $preview->links() }}</div>
    @endif
</div>
