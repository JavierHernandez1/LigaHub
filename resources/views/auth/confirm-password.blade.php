<x-auth-panel :title="__('Confirmar contraseña')">
    <form method="POST" action="{{ route('password.confirm.store') }}" class="space-y-4">
        @csrf
        <div>
            <x-forms.label for="password" required>{{ __('Contraseña') }}</x-forms.label>
            <x-forms.input name="password" type="password" required autocomplete="current-password" />
        </div>
        <button type="submit" class="lh-primary">{{ __('Confirmar') }}</button>
    </form>
</x-auth-panel>
