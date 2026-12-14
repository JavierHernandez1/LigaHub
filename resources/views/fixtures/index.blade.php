<x-app-layout :title="__('Partidos | LigaHub')">
    <x-section-banner :title="__('Partidos')" :eyebrow="__('Calendario y resultados')">
        <x-slot:actions>
            @can('create', App\Models\Fixture::class)
                <a class="lh-primary" href="{{ route('fixtures.create') }}"><i data-lucide="plus" aria-hidden="true"></i> {{ __('Nuevo partido') }}</a>
            @endcan
        </x-slot:actions>
    </x-section-banner>
    <livewire:fixture-calendar :initial-filters="$filters" />
</x-app-layout>
