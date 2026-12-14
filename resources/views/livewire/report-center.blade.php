<div>
    <form wire:submit="generate" class="lh-filter grid items-end gap-4 md:grid-cols-3">
        <div><x-forms.label for="report">{{ __('Informe') }}</x-forms.label><x-forms.select :translate-options="true" name="report" wire:model.live="report" :options="$types" :selected="$report" :placeholder="null" /></div>
        <div><x-forms.label for="competition">{{ __('Competición') }}</x-forms.label><x-forms.select name="competition" wire:model.live="competition" :options="$competitions" :selected="$competition" /></div>
        <div><x-forms.label for="season">{{ __('Temporada') }}</x-forms.label><x-forms.select name="season" wire:model.live="season" :options="$seasons" :selected="$season" /></div>
        @if ($report !== 'season')<div><x-forms.label for="team">{{ __('Equipo') }}</x-forms.label><x-forms.select name="team" wire:model.live="team" :options="$teams" :selected="$team" :placeholder="$report === 'squad' ? __('Selecciona un equipo') : __('Todos')" /></div>@endif
        @if ($report === 'calendar')
            <div><x-forms.label for="matchday">{{ __('Jornada') }}</x-forms.label><x-forms.input name="matchday" type="number" wire:model.change="matchday" :value="$matchday" /></div>
            <div><x-forms.label for="status">{{ __('Estado') }}</x-forms.label><x-forms.select :translate-options="true" name="status" wire:model.live="status" :options="['scheduled' => __('Programado'), 'completed' => __('Finalizado'), 'postponed' => __('Aplazado'), 'cancelled' => __('Cancelado')]" :placeholder="__('Todos')" /></div>
            <div><x-forms.label for="from">{{ __('Desde') }}</x-forms.label><x-forms.date name="from" wire:model.change="from" :value="$from" /></div>
            <div><x-forms.label for="until">{{ __('Hasta') }}</x-forms.label><x-forms.date name="until" wire:model.change="until" :value="$until" /></div>
        @endif
        <button class="lh-primary" type="submit" wire:loading.attr="disabled"><i data-lucide="list-filter" aria-hidden="true"></i> {{ __('Preparar informe') }}</button>
    </form>
    <x-manager-feedback />
    @error('report')<p role="alert" class="text-red-300">{{ $message }}</p>@enderror
    @if (empty($seasons))<p class="lh-empty">{{ __('No hay temporadas disponibles para esta selección.') }}</p>@endif
    @if ($downloadUrl)
        <a class="lh-primary my-5 inline-flex" href="{{ $downloadUrl }}">{{ __('Descargar PDF') }}</a>
    @endif
    @if ($preview !== null)
        <ul class="lh-list">
            @forelse ($preview as $fixture)<li wire:key="preview-{{ $fixture->id }}"><x-fixture-row :fixture="$fixture" /></li>
            @empty<li class="lh-empty">{{ __('No hay partidos con estos filtros.') }}</li>@endforelse
        </ul>
        <div class="mt-5">{{ $preview->links() }}</div>
    @endif
</div>
