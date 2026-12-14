@props(['notice' => ''])
<div class="min-h-6" aria-live="polite">
    <span wire:loading.delay class="text-sm text-zinc-300">{{ __('Actualizando…') }}</span>
    @if ($notice)<p role="status" class="lh-notice">{{ $notice }}</p>@endif
    @if ($errors->any())<p role="alert" class="my-3 text-red-300">{{ __('Revisa los campos indicados.') }}</p>@endif
</div>
