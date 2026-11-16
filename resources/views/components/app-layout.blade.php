@props(['title' => 'LigaHub'])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fonts
</head>
<body class="min-h-screen bg-zinc-950 text-zinc-100">
    <header class="border-b border-zinc-800 bg-zinc-900">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-4">
            <a class="text-2xl font-bold text-red-400" href="{{ route('home') }}">LigaHub</a>
            <nav aria-label="Principal" class="flex flex-wrap items-center gap-4 text-sm">
                @auth
                    <a class="lh-link" href="{{ route('dashboard') }}">Panel</a>
                    <a class="lh-link" href="{{ route('competitions.index') }}">Competiciones</a>
                    <a class="lh-link" href="{{ route('fixtures.index') }}">Partidos</a>
                    @can('viewAny', App\Models\Team::class)
                        <a class="lh-link" href="{{ route('teams.index') }}">Equipos</a>
                    @endcan
                    @if (auth()->user()->hasRole('player') && ($profile = auth()->user()->player))
                        <a class="lh-link" href="{{ route('players.show', $profile) }}">Mi ficha</a>
                    @endif
                    @if (auth()->user()->hasRole('admin'))
                        <a class="lh-link" href="{{ route('admin.dashboard') }}">Administración</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="lh-secondary">Cerrar sesión</button>
                    </form>
                @else
                    <a class="lh-link" href="{{ route('login') }}">Iniciar sesión</a>
                    <a class="lh-secondary" href="{{ route('register') }}">Crear cuenta</a>
                @endauth
            </nav>
        </div>
    </header>
    <main class="mx-auto max-w-6xl px-5 py-8">
        @if (session('success'))
            <p role="status" class="mb-5 rounded-lg bg-emerald-950 p-4 text-emerald-100">{{ session('success') }}</p>
        @endif
        {{ $slot }}
    </main>
</body>
</html>
