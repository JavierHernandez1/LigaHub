<x-mail-layout heading="Bienvenido a LigaHub">
    <p>Hola, {{ $data['user_name'] }}.</p>
    <p>Tu cuenta ya está creada. Puedes consultar las competiciones y el calendario desde tu panel.</p>
    <p><a style="color:#ff9da5" href="{{ route('dashboard') }}">Abrir mi panel</a></p>
</x-mail-layout>

