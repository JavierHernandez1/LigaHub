@props(['title'])

<x-app-layout :title="$title.' | LigaHub'" full-width>
    <section class="lh-auth" aria-labelledby="auth-title">
        <img class="lh-auth-image" src="{{ asset('images/football/team-huddle.webp') }}" width="1100" height="550" alt="">
        <div class="lh-shell lh-auth-inner">
            <div class="lh-auth-form space-y-5">
                <div>
                    <p class="lh-kicker">LigaHub</p>
                    <h1 id="auth-title" class="text-3xl font-bold">{{ $title }}</h1>
                </div>
                @if (session('status'))
                    <p role="status" class="lh-notice">{{ session('status') }}</p>
                @endif
                {{ $slot }}
            </div>
        </div>
    </section>
</x-app-layout>
