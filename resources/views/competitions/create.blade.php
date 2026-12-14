<x-app-layout>
    <div class="mx-auto max-w-3xl p-6">
        <h1 class="mb-6 text-2xl font-bold">{{ __('Crear competición') }}</h1>

        <form method="POST" action="{{ route('competitions.store') }}"
              class="rounded-lg border border-zinc-700 bg-zinc-900 p-5 sm:p-6">
            @csrf
            @include('competitions._form', [
                'competition' => null,
                'buttonText' => __('Crear competición')
            ])
        </form>
    </div>
</x-app-layout>
