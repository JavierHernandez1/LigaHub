@extends('reports.layouts.pdf')
@section('content')
<h2>{{ $team->name }}</h2><p>Responsables: {{ $coaches->pluck('name')->join(', ') ?: 'Sin asignación' }} · Total de jugadores: {{ $members->count() }}</p>
<table><thead><tr><th style="width:10%">Dorsal</th><th>Jugador</th><th>Posición</th><th>Alta</th><th>Baja</th><th>Afiliación</th></tr></thead><tbody>
@forelse ($members as $member)
<tr><td>{{ $member->squad_number }}</td><td>{{ $member->player?->first_name }} {{ $member->player?->last_name }}</td><td>{{ App\Models\PlayerTeam::POSITIONS[$member->position] ?? $member->position }}</td><td>{{ $member->joined_on->format('d/m/Y') }}</td><td>{{ $member->left_on?->format('d/m/Y') ?? '—' }}</td><td>{{ $member->left_on ? 'Baja registrada' : 'Sin baja registrada' }}</td></tr>
@empty<tr><td colspan="6">No hay jugadores afiliados en esta temporada.</td></tr>@endforelse
</tbody></table>
@endsection
