<x-mail-layout heading="Resultado registrado">
    <p>Hola, {{ $data['user_name'] }}.</p>
    <p style="font-size:20px"><strong>{{ $data['home'] }} {{ $data['home_score'] }} : {{ $data['away_score'] }} {{ $data['away'] }}</strong></p>
    <p>Jornada {{ $data['matchday'] }} · {{ $data['date'] }}</p>
    <p>Este es el marcador oficial registrado en esta actualización. El acta puede contener un registro parcial de eventos.</p>
    <p><a style="color:#ff9da5" href="{{ route('fixtures.show', $data['subject_id']) }}">Consultar resultado y acta</a></p>
</x-mail-layout>

