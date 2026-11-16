<x-app-layout title="LigaHub | Fútbol amateur" full-width>
    <section class="lh-hero" aria-labelledby="portada">
        <picture class="lh-hero-image">
            <source media="(max-width: 640px)" srcset="{{ asset('images/football/match-night-small.webp') }}">
            <img src="{{ asset('images/football/match-night.webp') }}" width="1600" height="800" alt="" fetchpriority="high">
        </picture>
        <div class="lh-shell lh-hero-content">
            <p class="lh-kicker">Fútbol amateur</p>
            <h1 id="portada">Liga<span class="text-red-400">Hub</span></h1>
            <p class="lh-hero-copy">Tu competición, jornada a jornada.</p>
            <div class="flex flex-wrap gap-3">
                <a class="lh-primary" href="{{ route('fixtures.index') }}">Ver calendario <i data-lucide="arrow-right" aria-hidden="true"></i></a>
                @auth
                    <a class="lh-secondary" href="{{ route('dashboard') }}">Ir al panel</a>
                @else
                    <a class="lh-secondary" href="{{ route('login') }}">Iniciar sesión</a>
                @endauth
            </div>
        </div>
    </section>

    <section class="lh-shell lh-page" aria-labelledby="explorar">
        <div class="lh-section-heading">
            <div>
                <p class="lh-kicker">LigaHub</p>
                <h2 id="explorar">Explora la jornada</h2>
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-feature-tile :href="route('fixtures.index')" image="municipal-pitch.webp" title="Partidos" icon="calendar-days"
                subtitle="Calendario y resultados" />
            <x-feature-tile :href="route('competitions.index')" image="team-huddle.webp" title="Competiciones" icon="trophy"
                subtitle="Ligas, copas y torneos" />
        </div>
    </section>
</x-app-layout>
