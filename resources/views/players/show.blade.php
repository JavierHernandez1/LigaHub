<x-app-layout :title="__('Ficha de jugador | LigaHub')">
    <h1 class="mb-5 text-2xl font-bold">{{ $player->first_name }} {{ $player->last_name }}</h1>
    <h2 class="mb-3 text-xl font-semibold">{{ __('Afiliaciones') }}</h2>
    <ul class="divide-y divide-zinc-800 border-y border-zinc-800">
        @forelse ($player->squadMemberships as $membership)
            <li class="py-3">{{ $membership->team?->name ?? 'Equipo retirado' }} · {{ $membership->season->name }} · #{{ $membership->squad_number }}</li>
        @empty
            <li class="py-3 text-zinc-300">{{ __('Sin afiliaciones registradas.') }}</li>
        @endforelse
    </ul>
    @can('assignAccount', $player)
        <form method="POST" action="{{ route('players.account', $player) }}" class="mt-6 max-w-lg space-y-3">
            @csrf
            @method('PATCH')
            <x-forms.label for="user_id">{{ __('Cuenta del jugador') }}</x-forms.label>
            <x-forms.select name="user_id" :options="$accountOptions" :selected="$player->user_id" :placeholder="__('Sin vincular')" />
            <button type="submit" class="lh-primary">{{ __('Guardar cuenta') }}</button>
        </form>
    @endcan
</x-app-layout>
