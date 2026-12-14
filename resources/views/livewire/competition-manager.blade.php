<div>
    <div class="lh-filter grid items-end gap-3 md:grid-cols-4">
        <div><x-forms.label for="search">{{ __('Buscar competición') }}</x-forms.label><x-forms.input name="search" wire:model.live.debounce.300ms="search" /></div>
        <div><x-forms.label for="type">{{ __('Tipo') }}</x-forms.label><x-forms.select :translate-options="true" name="type" wire:model.live="type" :options="App\Models\Competition::TYPES" :placeholder="__('Todos')" /></div>
        <x-forms.checkbox name="active" wire:model.live="active">{{ __('Temporada activa hoy') }}</x-forms.checkbox>
        @can('create', App\Models\Competition::class)<button class="lh-primary" wire:click="create"><i data-lucide="plus" aria-hidden="true"></i> {{ __('Nueva competición') }}</button>@endcan
    </div>
    <x-manager-feedback :notice="$notice" />
    @if ($mode)
        <section class="my-6 border-y border-zinc-700 py-5" aria-label="{{ __('Editor de competición') }}">
            @if ($mode === 'view')
                <h2 class="text-xl font-bold">{{ $data['name'] }}</h2><p class="my-3 whitespace-pre-line text-zinc-300">{{ $data['description'] }}</p>
                <p>{{ $data['organizer'] }} · {{ __(App\Models\Competition::TYPES[$data['type']]) }}</p>
                <a class="lh-link my-3 inline-block" href="{{ route('competitions.show', $recordId) }}">{{ __('Ver temporadas') }}</a>
                <button class="lh-secondary" wire:click="closeEditor">{{ __('Cerrar') }}</button>
            @else
                <form wire:submit="save" class="grid gap-4 md:grid-cols-2">
                    <div><x-forms.label for="name">{{ __('Nombre') }}</x-forms.label><x-forms.input name="name" wire:model="data.name" :value="$data['name']" /></div>
                    <div><x-forms.label for="slug">{{ __('Identificador') }}</x-forms.label><x-forms.input name="slug" wire:model="data.slug" :value="$data['slug']" /></div>
                    <div><x-forms.label for="record-type">{{ __('Tipo') }}</x-forms.label><x-forms.select :translate-options="true" name="type" id="record-type" wire:model="data.type" :options="App\Models\Competition::TYPES" :selected="$data['type']" :placeholder="null" /></div>
                    <div><x-forms.label for="organizer">{{ __('Organizador') }}</x-forms.label><x-forms.input name="organizer" wire:model="data.organizer" :value="$data['organizer']" /></div>
                    <div class="md:col-span-2"><x-forms.label for="description">{{ __('Descripción') }}</x-forms.label><x-forms.textarea name="description" wire:model="data.description" :value="$data['description']" /></div>
                    <x-manager-save />
                </form>
            @endif
        </section>
    @endif
    <ul class="lh-list" wire:loading.class="opacity-60">
        @forelse ($records as $record)
            <li wire:key="competition-{{ $record->id }}" class="flex flex-wrap items-center justify-between gap-3 py-4">
                <div class="min-w-0"><h2 class="break-words font-bold">{{ $record->name }}</h2><span class="text-sm text-zinc-300">{{ __(App\Models\Competition::TYPES[$record->type]) }}</span></div>
                <div class="flex flex-wrap gap-2">
                    <button class="lh-secondary" wire:click="inspect({{ $record->id }})">{{ __('Consultar') }}</button>
                    @can('update', $record)<button class="lh-secondary" wire:click="edit({{ $record->id }})">{{ __('Editar') }}</button>@endcan
                    @can('delete', $record)<button class="lh-secondary text-red-300" wire:click="confirmRetirement({{ $record->id }})">{{ __('Retirar') }}</button>@endcan
                </div>
            </li>
        @empty
            <li class="lh-empty">{{ __('No hay competiciones con estos filtros.') }}</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $records->links() }}</div>
    <x-retirement-dialog :open="$retiringId !== null" />
</div>
