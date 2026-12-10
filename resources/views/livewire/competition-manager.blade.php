<div>
    <div class="lh-filter grid items-end gap-3 md:grid-cols-4">
        <div><x-forms.label for="search">Buscar competición</x-forms.label><x-forms.input name="search" wire:model.live.debounce.300ms="search" /></div>
        <div><x-forms.label for="type">Tipo</x-forms.label><x-forms.select name="type" wire:model.live="type" :options="App\Models\Competition::TYPES" placeholder="Todos" /></div>
        <x-forms.checkbox name="active" wire:model.live="active">Temporada activa hoy</x-forms.checkbox>
        @can('create', App\Models\Competition::class)<button class="lh-primary" wire:click="create"><i data-lucide="plus" aria-hidden="true"></i> Nueva competición</button>@endcan
    </div>
    <x-manager-feedback :notice="$notice" />
    @if ($mode)
        <section class="my-6 border-y border-zinc-700 py-5" aria-label="Editor de competición">
            @if ($mode === 'view')
                <h2 class="text-xl font-bold">{{ $data['name'] }}</h2><p class="my-3 whitespace-pre-line text-zinc-300">{{ $data['description'] }}</p>
                <p>{{ $data['organizer'] }} · {{ App\Models\Competition::TYPES[$data['type']] }}</p>
                <a class="lh-link my-3 inline-block" href="{{ route('competitions.show', $recordId) }}">Ver temporadas</a>
                <button class="lh-secondary" wire:click="closeEditor">Cerrar</button>
            @else
                <form wire:submit="save" class="grid gap-4 md:grid-cols-2">
                    <div><x-forms.label for="name">Nombre</x-forms.label><x-forms.input name="name" wire:model="data.name" :value="$data['name']" /></div>
                    <div><x-forms.label for="slug">Identificador</x-forms.label><x-forms.input name="slug" wire:model="data.slug" :value="$data['slug']" /></div>
                    <div><x-forms.label for="record-type">Tipo</x-forms.label><x-forms.select name="type" id="record-type" wire:model="data.type" :options="App\Models\Competition::TYPES" :selected="$data['type']" :placeholder="null" /></div>
                    <div><x-forms.label for="organizer">Organizador</x-forms.label><x-forms.input name="organizer" wire:model="data.organizer" :value="$data['organizer']" /></div>
                    <div class="md:col-span-2"><x-forms.label for="description">Descripción</x-forms.label><x-forms.textarea name="description" wire:model="data.description" :value="$data['description']" /></div>
                    <x-manager-save />
                </form>
            @endif
        </section>
    @endif
    <ul class="lh-list" wire:loading.class="opacity-60">
        @forelse ($records as $record)
            <li wire:key="competition-{{ $record->id }}" class="flex flex-wrap items-center justify-between gap-3 py-4">
                <div class="min-w-0"><h2 class="break-words font-bold">{{ $record->name }}</h2><span class="text-sm text-zinc-300">{{ App\Models\Competition::TYPES[$record->type] }}</span></div>
                <div class="flex flex-wrap gap-2">
                    <button class="lh-secondary" wire:click="inspect({{ $record->id }})">Consultar</button>
                    @can('update', $record)<button class="lh-secondary" wire:click="edit({{ $record->id }})">Editar</button>@endcan
                    @can('delete', $record)<button class="lh-secondary text-red-300" wire:click="confirmRetirement({{ $record->id }})">Retirar</button>@endcan
                </div>
            </li>
        @empty
            <li class="lh-empty">No hay competiciones con estos filtros.</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $records->links() }}</div>
    <x-retirement-dialog :open="$retiringId !== null" />
</div>
