<div class="flex flex-wrap gap-2 md:col-span-2">
    <button class="lh-primary" type="submit" wire:loading.attr="disabled">{{ __('Guardar') }}</button>
    <button class="lh-secondary" type="button" wire:click="closeEditor">{{ __('Cancelar') }}</button>
</div>
