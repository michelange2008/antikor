<x-guest-layout>
    <div class="mx-auto max-w-md px-5 py-10 sm:py-20">
        <h1 class="mb-4 text-2xl font-semibold">Connexion à l’intranet</h1>
        <x-auth-session-status class="mb-4" :status="session('status')" />

        <x-login-code />
        <form class="space-y-3" method="POST" action="{{ route('login.link.send') }}">
            @csrf
            <div>
                <x-forms.input-label for="link_email" value="Adresse électronique" />
                <x-forms.text-input id="link_email" class="mt-1 w-full" type="email" name="link_email"
                    :value="old('link_email')" required maxlength="255" autocomplete="email" />
                <x-forms.input-error :messages="$errors->get('link_email')" class="mt-2" />
            </div>
            <x-buttons.success-button class="w-full">Recevoir un lien et un code</x-buttons.success-button>
        </form>
        <p class="mt-2 text-sm text-gray-600">La connexion sera mémorisée pendant 90 jours. Utilisez un appareil personnel.</p>

        @passkeyBrowser
            <div data-passkey data-origin="{{ config('passkeys.allowed_origins.0') }}"
                data-options="{{ route('passkey.login-options') }}" data-submit="{{ route('passkey.login') }}">
                <x-passkey-origin />
                <div hidden data-passkey-controls class="mt-6 border-t pt-4">
                    <x-remember-device />
                    <x-passkey-button>Se connecter avec une clé d’accès</x-passkey-button>
                </div>
            </div>
        @endpasskeyBrowser

        <a class="mt-5 block text-sm underline" href="{{ route('front.index') }}">Annuler</a>
    </div>
</x-guest-layout>
