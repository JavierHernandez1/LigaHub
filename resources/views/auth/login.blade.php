<x-auth-panel :title="__('Iniciar sesión')">
    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf
        <div>
            <x-forms.label for="email" required>{{ __('Correo electrónico') }}</x-forms.label>
            <x-forms.input name="email" type="email" required autocomplete="email" maxlength="255" />
        </div>
        <div>
            <x-forms.label for="password" required>{{ __('Contraseña') }}</x-forms.label>
            <x-forms.input name="password" type="password" required autocomplete="current-password" />
        </div>
        <x-forms.checkbox name="remember">{{ __('Recordar mi sesión') }}</x-forms.checkbox>
        <button type="submit" class="lh-primary">{{ __('Entrar en LigaHub') }}</button>
    </form>
    <a class="lh-link" href="{{ route('password.request') }}">{{ __('¿Has olvidado tu contraseña?') }}</a>
</x-auth-panel>
