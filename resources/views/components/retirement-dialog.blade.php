@props(['open' => false])
@if ($open)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <section role="alertdialog" aria-modal="true" aria-labelledby="retirement-title" class="w-full max-w-md rounded-lg border border-zinc-600 bg-zinc-900 p-6">
            <h2 id="retirement-title" class="text-xl font-bold">{{ __('¿Retirar este registro?') }}</h2>
            <p class="my-4 text-zinc-300">{{ __('Dejará de aparecer en los listados activos. Su histórico se conservará.') }}</p>
            <div class="flex flex-wrap gap-3"><button class="lh-primary" wire:click="retire" wire:loading.attr="disabled">{{ __('Confirmar retirada') }}</button><button class="lh-secondary" wire:click="closeEditor">{{ __('Cancelar') }}</button></div>
        </section>
    </div>
@endif
