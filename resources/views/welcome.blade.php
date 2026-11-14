<x-app-layout>
    <section class="max-w-xl space-y-5 py-8">
        <h1 class="text-4xl font-bold">LigaHub</h1>
        <p class="text-lg text-zinc-300">Competiciones de fútbol amateur</p>
        @auth
            <a class="lh-primary" href="{{ route('dashboard') }}">Ir al panel</a>
        @else
            <a class="lh-primary" href="{{ route('login') }}">Iniciar sesión</a>
        @endauth
    </section>
</x-app-layout>
