<div>
    <div class="lh-filter grid items-end gap-3 md:grid-cols-4">
        <div><x-forms.label for="search">{{ __('Buscar jugador') }}</x-forms.label><x-forms.input name="search" wire:model.live.debounce.300ms="search" /></div>
        <div><x-forms.label for="team">{{ __('Equipo') }}</x-forms.label><x-forms.select name="team" wire:model.live="team" :options="$teams" :placeholder="__('Todos')" /></div>
        <div><x-forms.label for="season">{{ __('Temporada') }}</x-forms.label><x-forms.select name="season" wire:model.live="season" :options="$seasons" :placeholder="__('Todas')" /></div>
        <button class="lh-primary" wire:click="create"><i data-lucide="plus" aria-hidden="true"></i> {{ __('Nuevo jugador') }}</button>
    </div>
    <x-manager-feedback :notice="$notice" />
    @if ($mode)
        <section class="my-6 border-y border-zinc-700 py-5" aria-label="{{ __('Editor de jugador') }}">
            @if ($mode === 'view')
                <h2 class="text-xl font-bold">{{ $data['first_name'] }} {{ $data['last_name'] }}</h2><p class="my-3">{{ $data['birth_date'] }}</p>
                <a class="lh-link my-3 inline-block" href="{{ route('players.show', $recordId) }}">{{ __('Ver ficha y afiliaciones') }}</a>
                <button class="lh-secondary" wire:click="closeEditor">{{ __('Cerrar') }}</button>
            @else
                <form wire:submit="save" class="grid gap-4 md:grid-cols-2">
                    <div><x-forms.label for="first_name">{{ __('Nombre') }}</x-forms.label><x-forms.input name="first_name" wire:model="data.first_name" :value="$data['first_name']" /></div>
                    <div><x-forms.label for="last_name">{{ __('Apellidos') }}</x-forms.label><x-forms.input name="last_name" wire:model="data.last_name" :value="$data['last_name']" /></div>
                    <div><x-forms.label for="document_number">{{ __('Documento') }}</x-forms.label><x-forms.input name="document_number" wire:model="data.document_number" :value="$data['document_number']" /></div>
                    <div><x-forms.label for="birth_date">{{ __('Nacimiento') }}</x-forms.label><x-forms.date name="birth_date" wire:model="data.birth_date" :value="$data['birth_date']" /></div>
                    <div><x-forms.label for="preferred_foot">{{ __('Pie preferido') }}</x-forms.label><x-forms.select :translate-options="true" name="preferred_foot" wire:model="data.preferred_foot" :options="['right' => __('Derecho'), 'left' => __('Izquierdo'), 'both' => __('Ambos')]" :selected="$data['preferred_foot']" :placeholder="null" /></div>
                    <x-manager-save />
                </form>
            @endif
        </section>
    @endif
    <ul class="lh-list" wire:loading.class="opacity-60">
        @forelse ($records as $record)
            <li wire:key="player-{{ $record->id }}" class="flex flex-wrap items-center justify-between gap-3 py-4">
                <h2 class="min-w-0 break-words font-bold">{{ $record->first_name }} {{ $record->last_name }}</h2>
                <div class="flex flex-wrap gap-2">
                    <button class="lh-secondary" wire:click="inspect({{ $record->id }})">{{ __('Consultar') }}</button>
                    <button class="lh-secondary" wire:click="edit({{ $record->id }})">{{ __('Editar') }}</button>
                    <button class="lh-secondary text-red-300" wire:click="confirmRetirement({{ $record->id }})">{{ __('Retirar') }}</button>
                </div>
            </li>
        @empty
            <li class="lh-empty">{{ __('No hay jugadores con estos filtros.') }}</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $records->links() }}</div>
    <x-retirement-dialog :open="$retiringId !== null" />
</div>
