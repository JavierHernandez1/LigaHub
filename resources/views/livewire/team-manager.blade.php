<div>
    <div class="lh-filter grid items-end gap-3 md:grid-cols-3">
        <div><x-forms.label for="search">{{ __('Buscar equipo') }}</x-forms.label><x-forms.input name="search" wire:model.live.debounce.300ms="search" /></div>
        <div><x-forms.label for="city-filter">{{ __('Ciudad') }}</x-forms.label><x-forms.input name="city-filter" wire:model.live.debounce.300ms="city" /></div>
        @can('create', App\Models\Team::class)<button class="lh-primary" wire:click="create"><i data-lucide="plus" aria-hidden="true"></i> {{ __('Nuevo equipo') }}</button>@endcan
    </div>
    <x-manager-feedback :notice="$notice" />
    @if ($mode)
        <section class="my-6 border-y border-zinc-700 py-5" aria-label="{{ __('Editor de equipo') }}">
            @if ($mode === 'view')
                <h2 class="text-xl font-bold">{{ $data['name'] }}</h2><p class="my-3">{{ $data['city'] }} · {{ $data['founded_year'] }}</p>
                <a class="lh-link my-3 inline-block" href="{{ route('teams.show', $recordId) }}">{{ __('Ver plantilla y responsables') }}</a>
                <button class="lh-secondary" wire:click="closeEditor">{{ __('Cerrar') }}</button>
            @else
                <form wire:submit="save" class="grid gap-4 md:grid-cols-2">
                    <div><x-forms.label for="name">{{ __('Nombre') }}</x-forms.label><x-forms.input name="name" wire:model="data.name" :value="$data['name']" /></div>
                    <div><x-forms.label for="slug">{{ __('Identificador') }}</x-forms.label><x-forms.input name="slug" wire:model="data.slug" :value="$data['slug']" /></div>
                    <div><x-forms.label for="city">{{ __('Ciudad') }}</x-forms.label><x-forms.input name="city" wire:model="data.city" :value="$data['city']" /></div>
                    <div><x-forms.label for="founded_year">{{ __('Año de fundación') }}</x-forms.label><x-forms.input name="founded_year" type="number" wire:model="data.founded_year" :value="$data['founded_year']" /></div>
                    <div><x-forms.label for="venue_id">{{ __('Sede') }}</x-forms.label><x-forms.select name="venue_id" wire:model="data.venue_id" :options="$venues" :selected="$data['venue_id']" :placeholder="__('Sin sede')" /></div>
                    <x-manager-save />
                </form>
            @endif
        </section>
    @endif
    <ul class="lh-list" wire:loading.class="opacity-60">
        @forelse ($records as $record)
            <li wire:key="team-{{ $record->id }}" class="flex flex-wrap items-center justify-between gap-3 py-4">
                <div class="min-w-0"><h2 class="break-words font-bold">{{ $record->name }}</h2><p class="text-sm text-zinc-300">{{ $record->city }} · {{ $record->venue?->name }}</p></div>
                <div class="flex flex-wrap gap-2">
                    <button class="lh-secondary" wire:click="inspect({{ $record->id }})">{{ __('Consultar') }}</button>
                    @can('update', $record)<button class="lh-secondary" wire:click="edit({{ $record->id }})">{{ __('Editar') }}</button>@endcan
                    @can('delete', $record)<button class="lh-secondary text-red-300" wire:click="confirmRetirement({{ $record->id }})">{{ __('Retirar') }}</button>@endcan
                </div>
            </li>
        @empty
            <li class="lh-empty">{{ __('No hay equipos con estos filtros.') }}</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $records->links() }}</div>
    <x-retirement-dialog :open="$retiringId !== null" />
</div>
