<x-app-layout title="Administración | LigaHub">
    <x-section-banner title="Panel de administración de LigaHub" eyebrow="Administración" image="team-huddle.webp" />
    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        <x-feature-tile :href="route('competitions.index')" icon="trophy" image="municipal-pitch.webp"
            title="Gestionar competiciones" subtitle="Ligas, copas y torneos" />
        <x-feature-tile :href="route('fixtures.index')" icon="calendar-days" image="match-night-small.webp"
            title="Gestionar partidos" subtitle="Calendario y actas" tone="blue" />
    </div>
</x-app-layout>
