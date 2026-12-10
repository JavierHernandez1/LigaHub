<div>
    <div class="lh-filter grid items-end gap-3 md:grid-cols-4">
        <div><x-forms.label for="search">Buscar jugador</x-forms.label><x-forms.input name="search" wire:model.live.debounce.300ms="search" /></div>
        <div><x-forms.label for="team">Equipo</x-forms.label><x-forms.select name="team" wire:model.live="team" :options="$teams" placeholder="Todos" /></div>
        <div><x-forms.label for="season">Temporada</x-forms.label><x-forms.select name="season" wire:model.live="season" :options="$seasons" placeholder="Todas" /></div>
        <button class="lh-primary" wire:click="create"><i data-lucide="plus" aria-hidden="true"></i> Nuevo jugador</button>
    </div>
    <x-manager-feedback :notice="$notice" />
    @if ($mode)
        <section class="my-6 border-y border-zinc-700 py-5" aria-label="Editor de jugador">
            @if ($mode === 'view')
                <h2 class="text-xl font-bold">{{ $data['first_name'] }} {{ $data['last_name'] }}</h2><p class="my-3">{{ $data['birth_date'] }}</p>
                <a class="lh-link my-3 inline-block" href="{{ route('players.show', $recordId) }}">Ver ficha y afiliaciones</a>
                <button class="lh-secondary" wire:click="closeEditor">Cerrar</button>
            @else
                <form wire:submit="save" class="grid gap-4 md:grid-cols-2">
                    <div><x-forms.label for="first_name">Nombre</x-forms.label><x-forms.input name="first_name" wire:model="data.first_name" :value="$data['first_name']" /></div>
                    <div><x-forms.label for="last_name">Apellidos</x-forms.label><x-forms.input name="last_name" wire:model="data.last_name" :value="$data['last_name']" /></div>
                    <div><x-forms.label for="document_number">Documento</x-forms.label><x-forms.input name="document_number" wire:model="data.document_number" :value="$data['document_number']" /></div>
                    <div><x-forms.label for="birth_date">Nacimiento</x-forms.label><x-forms.date name="birth_date" wire:model="data.birth_date" :value="$data['birth_date']" /></div>
                    <div><x-forms.label for="preferred_foot">Pie preferido</x-forms.label><x-forms.select name="preferred_foot" wire:model="data.preferred_foot" :options="['right' => 'Derecho', 'left' => 'Izquierdo', 'both' => 'Ambos']" :selected="$data['preferred_foot']" :placeholder="null" /></div>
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
                    <button class="lh-secondary" wire:click="inspect({{ $record->id }})">Consultar</button>
                    <button class="lh-secondary" wire:click="edit({{ $record->id }})">Editar</button>
                    <button class="lh-secondary text-red-300" wire:click="confirmRetirement({{ $record->id }})">Retirar</button>
                </div>
            </li>
        @empty
            <li class="lh-empty">No hay jugadores con estos filtros.</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $records->links() }}</div>
    <x-retirement-dialog :open="$retiringId !== null" />
</div>
