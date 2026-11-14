@props(['title'])

<x-app-layout :title="$title.' | LigaHub'">
    <section class="mx-auto max-w-md space-y-5 rounded-lg border border-zinc-700 bg-zinc-900 p-5 sm:p-8">
        <h1 class="text-2xl font-bold">{{ $title }}</h1>
        @if (session('status'))
            <p role="status" class="rounded-lg bg-emerald-950 p-3 text-sm text-emerald-100">{{ session('status') }}</p>
        @endif
        {{ $slot }}
    </section>
</x-app-layout>
