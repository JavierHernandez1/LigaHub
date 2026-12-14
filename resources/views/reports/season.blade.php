@extends('reports.layouts.pdf')
@section('content')
<p>{{ __('Periodo:') }} {{ $season->starts_on->format('d/m/Y') }} - {{ $season->ends_on->format('d/m/Y') }}</p>
<h2>{{ __('Resumen general') }}</h2>
<table><thead><tr><th>{{ __('Métrica') }}</th><th class="number">{{ __('Total') }}</th></tr></thead><tbody>
@foreach ($summary as $label => $value)<tr><td>{{ __($label) }}</td><td class="number">{{ $value }}</td></tr>@endforeach
</tbody></table>
<h2>{{ __('Actividad y rendimiento de equipos') }}</h2>
<table><thead><tr><th style="width:30%">{{ __('Equipo') }}</th><th>{{ __('Afiliados') }}</th><th>{{ __('Local') }}</th><th>{{ __('Visitante') }}</th><th>{{ __('Finalizados') }}</th><th>{{ __('GF') }}</th><th>{{ __('GC') }}</th></tr></thead><tbody>
@forelse ($activity as $row)<tr><td>{{ $row['name'] }}</td><td>{{ $row['affiliations'] }}</td><td>{{ $row['home'] }}</td><td>{{ $row['away'] }}</td><td>{{ $row['completed'] }}</td><td>{{ $row['goals_for'] }}</td><td>{{ $row['goals_against'] }}</td></tr>
@empty<tr><td colspan="7">{{ __('No hay equipos participantes.') }}</td></tr>@endforelse
</tbody></table>
<p class="muted">{{ __('GF/GC: goles oficiales en partidos finalizados con marcador completo. Tabla de rendimiento, sin clasificación por puntos ni desempates.') }}</p>
<div class="page-break"></div>
<h2>{{ __('Resultados registrados') }}</h2>
<table><thead><tr><th style="width:8%">{{ __('J.') }}</th><th style="width:17%">{{ __('Fecha') }}</th><th>{{ __('Local') }}</th><th style="width:14%">{{ __('Resultado') }}</th><th>{{ __('Visitante') }}</th></tr></thead><tbody>
@forelse ($fixtures as $fixture)<tr><td>{{ $fixture->matchday }}</td><td>{{ $fixture->scheduled_at->format('d/m/Y H:i') }}</td><td>{{ $fixture->homeTeam?->name }}</td><td>{{ $fixture->home_score ?? '—' }} : {{ $fixture->away_score ?? '—' }}</td><td>{{ $fixture->awayTeam?->name }}</td></tr>
@empty<tr><td colspan="5">{{ __('No hay partidos finalizados.') }}</td></tr>@endforelse
</tbody></table>
<p class="muted">{{ __('El marcador oficial procede del partido, no de la suma de eventos de un acta parcial.') }}</p>
<div class="page-break"></div>
<h2>{{ __('Disciplina registrada') }}</h2>
<table><thead><tr><th>{{ __('Incidencia') }}</th><th>{{ __('Total') }}</th></tr></thead><tbody>
@foreach ($discipline['totals'] as $label => $value)<tr><td>{{ __($label) }}</td><td>{{ $value }}</td></tr>@endforeach
</tbody></table>
<table><thead><tr><th>{{ __('Jugador (hasta 20 con tarjetas)') }}</th><th>{{ __('Amarillas') }}</th><th>{{ __('Rojas') }}</th></tr></thead><tbody>
@forelse ($discipline['players'] as $row)<tr><td>{{ $row[1] }}</td><td>{{ $row[2] }}</td><td>{{ $row[3] }}</td></tr>
@empty<tr><td colspan="3">{{ __('Sin jugadores con tarjetas registradas.') }}</td></tr>@endforelse
</tbody></table>
<p class="muted">{{ __('Solo eventos de partidos finalizados de la temporada. Las actas pueden estar incompletas. No se calculan sanciones automáticas.') }}</p>
@endsection
