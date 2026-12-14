<div class="space-y-5">
    <div>
        <x-forms.label for="name" :value="__('Nombre')" required />
        <x-forms.input name="name" :value="$competition?->name" required maxlength="255" />
    </div>
    <div>
        <x-forms.label for="slug" :value="__('Slug (URL)')" />
        <x-forms.input name="slug" :value="$competition?->slug" maxlength="255" :placeholder="__('Automático a partir del nombre')" />
    </div>
    <div>
        <x-forms.label for="type" :value="__('Tipo de competición')" required />
        <x-forms.select :translate-options="true" name="type" :options="App\Models\Competition::TYPES"
            :selected="$competition?->type ?? 'league'" required />
    </div>
    <div>
        <x-forms.label for="organizer" :value="__('Organizador')" />
        <x-forms.input name="organizer" :value="$competition?->organizer" maxlength="255" />
    </div>
    <div>
        <x-forms.label for="description">{{ __('Descripción') }}</x-forms.label>
        <x-forms.textarea name="description" :value="$competition?->description" maxlength="10000" />
    </div>
    <div class="flex flex-wrap gap-3">
        <button type="submit" class="lh-primary">{{ $buttonText }}</button>
        <a class="lh-secondary" href="{{ route('competitions.index') }}">{{ __('Cancelar') }}</a>
    </div>
</div>
