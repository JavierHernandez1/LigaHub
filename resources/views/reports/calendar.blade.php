@extends('reports.layouts.pdf')
@section('content')
<p>Jornada: {{ $filters['matchday'] ?? 'Todas' }} · Desde: {{ $filters['from'] ?? 'Sin límite' }} · Hasta: {{ $filters['until'] ?? 'Sin límite' }}</p>
<p>Equipo: {{ $team?->name ?? 'Todos' }} · Estado: {{ $filters['status'] ?? 'Todos' }} · Partidos: {{ $fixtures->count() }}</p>
<table><thead><tr><th style="width:7%">J.</th><th style="width:17%">Fecha / hora</th><th>Local</th><th>Visitante</th><th>Sede</th><th style="width:15%">Estado / resultado</th></tr></thead><tbody>
@forelse ($fixtures as $fixture)
<tr><td>{{ $fixture->matchday }}</td><td>{{ $fixture->scheduled_at->format('d/m/Y H:i') }}</td><td>{{ $fixture->homeTeam?->name }}</td><td>{{ $fixture->awayTeam?->name }}</td><td>{{ $fixture->venue?->name ?? 'Sin sede' }}</td><td>{{ ['scheduled' => 'Programado', 'completed' => 'Finalizado', 'cancelled' => 'Cancelado', 'postponed' => 'Aplazado'][$fixture->status] }}<br>{{ $fixture->home_score ?? '—' }} : {{ $fixture->away_score ?? '—' }}</td></tr>
@empty<tr><td colspan="6">No hay partidos con estos filtros.</td></tr>@endforelse
</tbody></table>
@endsection
