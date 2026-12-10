@props(['title' => 'LigaHub', 'fullWidth' => false])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#131715">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fonts
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col bg-zinc-950 text-zinc-100">
    <a class="lh-skip" href="#contenido">Saltar al contenido</a>
    <header class="lh-header">
        <div class="lh-shell lh-header-inner">
            <a class="lh-brand" href="{{ route('home') }}" aria-label="LigaHub, inicio">
                <span class="lh-brand-icon"><i data-lucide="goal" aria-hidden="true"></i></span>
                <span>Liga<span class="lh-accent">Hub</span></span>
            </a>
            <button class="lh-icon-button lh-nav-toggle" type="button" aria-label="Menú principal" aria-expanded="false"
                aria-controls="principal" data-nav-toggle hidden>
                <i data-lucide="menu" aria-hidden="true"></i>
            </button>
            <nav id="principal" aria-label="Principal" class="lh-nav">
                @auth
                    <a class="lh-nav-link" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Panel</a>
                    <a class="lh-nav-link" href="{{ route('competitions.index') }}" @if (request()->routeIs('competitions.*')) aria-current="page" @endif>Competiciones</a>
                    <a class="lh-nav-link" href="{{ route('fixtures.index') }}" @if (request()->routeIs('fixtures.*')) aria-current="page" @endif>Partidos</a>
                    <a class="lh-nav-link" href="{{ route('reports.index') }}" @if (request()->routeIs('reports.*')) aria-current="page" @endif>Informes</a>
                    @can('viewAny', App\Models\Team::class)
                        <a class="lh-nav-link" href="{{ route('teams.index') }}" @if (request()->routeIs('teams.*')) aria-current="page" @endif>Equipos</a>
                    @endcan
                    @if (auth()->user()->hasRole('player') && ($profile = auth()->user()->player))
                        <a class="lh-nav-link" href="{{ route('players.show', $profile) }}" @if (request()->routeIs('players.show')) aria-current="page" @endif>Mi ficha</a>
                    @endif
                    @if (auth()->user()->hasRole('admin'))
                        <a class="lh-nav-link" href="{{ route('manage.players') }}">Jugadores</a>
                        <a class="lh-nav-link" href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Administración</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="lh-secondary"><i data-lucide="log-out" aria-hidden="true"></i> Cerrar sesión</button>
                    </form>
                @else
                    <a class="lh-nav-link" href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Iniciar sesión</a>
                    <a class="lh-primary" href="{{ route('register') }}" @if (request()->routeIs('register')) aria-current="page" @endif>Crear cuenta</a>
                @endauth
            </nav>
        </div>
    </header>
    <main id="contenido" @class(['grow', 'lh-shell lh-page' => ! $fullWidth])>
        @if (session('success'))
            <div @class(['lh-shell pt-5' => $fullWidth])>
                <p role="status" class="lh-notice"><i data-lucide="circle-check" aria-hidden="true"></i> {{ session('success') }}</p>
            </div>
        @endif
        {{ $slot }}
    </main>
    <footer class="lh-footer">
        <div class="lh-shell flex flex-wrap items-center justify-between gap-3">
            <a class="lh-link font-semibold" href="{{ route('home') }}">LigaHub</a>
            <span>Fútbol amateur</span>
        </div>
    </footer>
    @livewireScripts
</body>
</html>
