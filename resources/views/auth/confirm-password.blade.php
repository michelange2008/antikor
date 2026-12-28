<x-guest-layout>
    <div class="mx-auto max-w-md px-5 py-12" data-passkey data-origin="{{ config('passkeys.allowed_origins.0') }}"
        data-options="{{ route('passkey.confirm-options') }}" data-submit="{{ route('passkey.confirm') }}">
        <h1 class="mb-4 text-2xl font-semibold">Confirmer votre identité</h1>
        @if (auth()->user()->hasPasskeysEnabled())
            <x-passkey-button>Confirmer avec une clé d’accès</x-passkey-button>
        @endif
        <form class="mt-4" method="POST" action="{{ route('password.confirm') }}">
            @csrf
            <p class="mb-3 text-sm">Confirmez votre identité avec votre mot de passe habituel. Il ne sera pas modifié.</p>
            <input type="hidden" name="username" autocomplete="username" value="{{ auth()->user()->email }}">
            <x-forms.input-label for="password" value="Mot de passe actuel" />
            <x-forms.text-input id="password" class="mt-1 w-full" type="password" name="password"
                required autocomplete="current-password" />
            <x-forms.input-error :messages="$errors->get('password')" class="mt-2" />
            <x-buttons.success-button class="w-full">Confirmer</x-buttons.success-button>
        </form>
        <a class="underline" href="{{ route('profile.edit') }}">Retour au profil</a>
    </div>
</x-guest-layout>
