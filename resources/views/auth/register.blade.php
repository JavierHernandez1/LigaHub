<x-auth-panel :title="__('Crear cuenta')">
    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
        @csrf
        <div>
            <x-forms.label for="name" required>{{ __('Nombre completo') }}</x-forms.label>
            <x-forms.input name="name" type="text" required autocomplete="name" maxlength="255" />
        </div>
        <div>
            <x-forms.label for="email" required>{{ __('Correo electrónico') }}</x-forms.label>
            <x-forms.input name="email" type="email" required autocomplete="email" maxlength="255" />
        </div>
        <div>
            <x-forms.label for="password" required>{{ __('Contraseña') }}</x-forms.label>
            <x-forms.input name="password" type="password" required autocomplete="new-password" minlength="8" />
        </div>
        <div>
            <x-forms.label for="password_confirmation" required>{{ __('Confirmar contraseña') }}</x-forms.label>
            <x-forms.input name="password_confirmation" type="password" required autocomplete="new-password" />
        </div>
        <button type="submit" class="lh-primary">{{ __('Crear cuenta') }}</button>
    </form>
</x-auth-panel>
