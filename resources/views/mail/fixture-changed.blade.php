<x-mail-layout heading="Cambios en un partido">
    <p>Hola, {{ $data['user_name'] }}.</p>
    <p>Se han actualizado los datos o la asignación de este encuentro:</p>
    <p><strong>{{ $data['home'] }} - {{ $data['away'] }}</strong><br>Jornada {{ $data['matchday'] }} · {{ $data['date'] }}</p>
    <p>Consulta la ficha para comprobar el estado y la información vigente.</p>
    <p><a style="color:#ff9da5" href="{{ route('fixtures.show', $data['subject_id']) }}">Ver cambios</a></p>
</x-mail-layout>

