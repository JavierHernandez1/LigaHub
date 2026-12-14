<x-auth-panel :title="__('Recuperar contraseña')">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <x-forms.label for="email" required>{{ __('Correo electrónico') }}</x-forms.label>
            <x-forms.input name="email" type="email" required autocomplete="email" maxlength="255" />
        </div>
        <button type="submit" class="lh-primary">{{ __('Enviar enlace de recuperación') }}</button>
    </form>
</x-auth-panel>
