<x-auth-panel :title="__('Nueva contraseña')">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @error('token') <p role="alert" class="text-sm text-red-400">{{ $message }}</p> @enderror
        <div>
            <x-forms.label for="email" required>{{ __('Correo electrónico') }}</x-forms.label>
            <x-forms.input name="email" type="email" required :value="$email" autocomplete="email" />
        </div>
        <div>
            <x-forms.label for="password" required>{{ __('Contraseña') }}</x-forms.label>
            <x-forms.input name="password" type="password" required autocomplete="new-password" minlength="8" />
        </div>
        <div>
            <x-forms.label for="password_confirmation" required>{{ __('Confirmar contraseña') }}</x-forms.label>
            <x-forms.input name="password_confirmation" type="password" required autocomplete="new-password" />
        </div>
        <button type="submit" class="lh-primary">{{ __('Cambiar contraseña') }}</button>
    </form>
</x-auth-panel>
