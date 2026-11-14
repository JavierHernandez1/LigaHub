<div class="space-y-5">
    <div>
        <x-forms.label for="name" value="Nombre" required />
        <x-forms.input name="name" :value="$competition?->name" required maxlength="255" />
    </div>
    <div>
        <x-forms.label for="slug" value="Slug (URL)" />
        <x-forms.input name="slug" :value="$competition?->slug" maxlength="255" placeholder="Automático a partir del nombre" />
    </div>
    <div>
        <x-forms.label for="type" value="Tipo de competición" required />
        <x-forms.select name="type" :options="['league' => 'Liga', 'cup' => 'Copa', 'tournament' => 'Torneo']"
            :selected="$competition?->type ?? 'league'" required />
    </div>
    <div>
        <x-forms.label for="organizer" value="Organizador" />
        <x-forms.input name="organizer" :value="$competition?->organizer" maxlength="255" />
    </div>
    <div>
        <x-forms.label for="description">Descripción</x-forms.label>
        <x-forms.textarea name="description" :value="$competition?->description" maxlength="10000" />
    </div>
    <div class="flex flex-wrap gap-3">
        <button type="submit" class="lh-primary">{{ $buttonText }}</button>
        <a class="lh-secondary" href="{{ route('competitions.index') }}">Cancelar</a>
    </div>
</div>
