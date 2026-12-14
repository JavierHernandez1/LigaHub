@props(['title' => 'LigaHub', 'fullWidth' => false])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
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
    <a class="lh-skip" href="#contenido">{{ __('Saltar al contenido') }}</a>
    <header class="lh-header">
        <div class="lh-shell lh-header-inner">
            <a class="lh-brand" href="{{ route('home') }}" aria-label="{{ __('LigaHub, inicio') }}">
                <span class="lh-brand-icon"><i data-lucide="goal" aria-hidden="true"></i></span>
                <span>Liga<span class="lh-accent">Hub</span></span>
            </a>
            <button class="lh-icon-button lh-nav-toggle" type="button" aria-label="{{ __('Menú principal') }}" aria-expanded="false"
                aria-controls="principal" data-nav-toggle hidden>
                <i data-lucide="menu" aria-hidden="true"></i>
            </button>
            <nav id="principal" aria-label="{{ __('Principal') }}" class="lh-nav">
                <form method="POST" action="{{ route('locale.update') }}" class="flex items-center gap-1" aria-label="{{ __('Idioma') }}">
                    @csrf
                    <button class="lh-nav-link" type="submit" name="locale" value="es" aria-label="Español" @if(app()->isLocale('es')) aria-current="true" @endif>ES</button>
                    <button class="lh-nav-link" type="submit" name="locale" value="en" aria-label="English" @if(app()->isLocale('en')) aria-current="true" @endif>EN</button>
                </form>
                @auth
                    <a class="lh-nav-link" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>{{ __('Panel') }}</a>
                    <a class="lh-nav-link" href="{{ route('competitions.index') }}" @if (request()->routeIs('competitions.*')) aria-current="page" @endif>{{ __('Competiciones') }}</a>
                    <a class="lh-nav-link" href="{{ route('fixtures.index') }}" @if (request()->routeIs('fixtures.*')) aria-current="page" @endif>{{ __('Partidos') }}</a>
                    <a class="lh-nav-link" href="{{ route('reports.index') }}" @if (request()->routeIs('reports.*')) aria-current="page" @endif>{{ __('Informes') }}</a>
                    @can('viewAny', App\Models\Team::class)
                        <a class="lh-nav-link" href="{{ route('teams.index') }}" @if (request()->routeIs('teams.*')) aria-current="page" @endif>{{ __('Equipos') }}</a>
                    @endcan
                    @if (auth()->user()->hasRole('player') && ($profile = auth()->user()->player))
                        <a class="lh-nav-link" href="{{ route('players.show', $profile) }}" @if (request()->routeIs('players.show')) aria-current="page" @endif>{{ __('Mi ficha') }}</a>
                    @endif
                    @if (auth()->user()->hasRole('admin'))
                        <a class="lh-nav-link" href="{{ route('manage.players') }}">{{ __('Jugadores') }}</a>
                        <a class="lh-nav-link" href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>{{ __('Administración') }}</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="lh-secondary"><i data-lucide="log-out" aria-hidden="true"></i> {{ __('Cerrar sesión') }}</button>
                    </form>
                @else
                    <a class="lh-nav-link" href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>{{ __('Iniciar sesión') }}</a>
                    <a class="lh-primary" href="{{ route('register') }}" @if (request()->routeIs('register')) aria-current="page" @endif>{{ __('Crear cuenta') }}</a>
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
            <span>{{ __('Fútbol amateur') }}</span>
        </div>
    </footer>
    @livewireScripts
</body>
</html>
