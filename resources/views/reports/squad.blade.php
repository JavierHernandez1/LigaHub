@extends('reports.layouts.pdf')
@section('content')
<h2>{{ $team->name }}</h2><p>{{ __('Responsables:') }} {{ $coaches->pluck('name')->join(', ') ?: __('Sin asignación') }} {{ __('· Total de jugadores:') }} {{ $members->count() }}</p>
<table><thead><tr><th style="width:10%">{{ __('Dorsal') }}</th><th>{{ __('Jugador') }}</th><th>{{ __('Posición') }}</th><th>{{ __('Alta') }}</th><th>{{ __('Baja') }}</th><th>{{ __('Afiliación') }}</th></tr></thead><tbody>
@forelse ($members as $member)
<tr><td>{{ $member->squad_number }}</td><td>{{ $member->player?->first_name }} {{ $member->player?->last_name }}</td><td>{{ __(App\Models\PlayerTeam::POSITIONS[$member->position] ?? $member->position) }}</td><td>{{ $member->joined_on->format('d/m/Y') }}</td><td>{{ $member->left_on?->format('d/m/Y') ?? '—' }}</td><td>{{ $member->left_on ? __('Baja registrada') : __('Sin baja registrada') }}</td></tr>
@empty<tr><td colspan="6">{{ __('No hay jugadores afiliados en esta temporada.') }}</td></tr>@endforelse
</tbody></table>
@endsection
