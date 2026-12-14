@extends('reports.layouts.pdf')
@section('content')
<p>{{ __('Jornada:') }} {{ $filters['matchday'] ?? __('Todas') }} {{ __('· Desde:') }} {{ $filters['from'] ?? __('Sin límite') }} {{ __('· Hasta:') }} {{ $filters['until'] ?? __('Sin límite') }}</p>
<p>{{ __('Equipo:') }} {{ $team?->name ?? __('Todos') }} {{ __('· Estado:') }} {{ __($filters['status'] ?? 'Todos') }} {{ __('· Partidos:') }} {{ $fixtures->count() }}</p>
<table><thead><tr><th style="width:7%">{{ __('J.') }}</th><th style="width:17%">{{ __('Fecha / hora') }}</th><th>{{ __('Local') }}</th><th>{{ __('Visitante') }}</th><th>{{ __('Sede') }}</th><th style="width:15%">{{ __('Estado / resultado') }}</th></tr></thead><tbody>
@forelse ($fixtures as $fixture)
<tr><td>{{ $fixture->matchday }}</td><td>{{ $fixture->scheduled_at->format('d/m/Y H:i') }}</td><td>{{ $fixture->homeTeam?->name }}</td><td>{{ $fixture->awayTeam?->name }}</td><td>{{ $fixture->venue?->name ?? __('Sin sede') }}</td><td>{{ ['scheduled' => __('Programado'), 'completed' => __('Finalizado'), 'cancelled' => __('Cancelado'), 'postponed' => __('Aplazado')][$fixture->status] }}<br>{{ $fixture->home_score ?? '—' }} : {{ $fixture->away_score ?? '—' }}</td></tr>
@empty<tr><td colspan="6">{{ __('No hay partidos con estos filtros.') }}</td></tr>@endforelse
</tbody></table>
@endsection
