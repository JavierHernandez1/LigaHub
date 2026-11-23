<x-mail-layout heading="Nuevo partido registrado">
    <p>Hola, {{ $data['user_name'] }}.</p>
    <p><strong>{{ $data['home'] }} - {{ $data['away'] }}</strong></p>
    <p>Jornada {{ $data['matchday'] }} · {{ $data['date'] }}</p>
    <p>Este encuentro corresponde a una competición que gestionas o a un equipo o arbitraje que tienes asignado.</p>
    <p><a style="color:#ff9da5" href="{{ route('fixtures.show', $data['subject_id']) }}">Consultar partido</a></p>
</x-mail-layout>

