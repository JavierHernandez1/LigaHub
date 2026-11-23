<x-mail-layout heading="Plantilla actualizada">
    <p>Hola, {{ $data['user_name'] }}.</p>
    <p><strong>{{ $data['team'] }} · {{ $data['season'] }}</strong></p>
    <p>{{ $data['player'] }} · Dorsal {{ $data['number'] }} · {{ $data['position'] }}</p>
    @if ($data['left_on'])
        <p>Baja registrada: {{ $data['left_on'] }}.</p>
    @else
        <p>La afiliación permanece abierta.</p>
    @endif
    <p><a style="color:#ff9da5" href="{{ route('dashboard') }}">Abrir LigaHub</a></p>
</x-mail-layout>

