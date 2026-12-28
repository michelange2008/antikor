<x-guest-layout>
    <div class="mx-auto max-w-md px-5 py-10 sm:py-20" data-passkey data-origin="{{ config('passkeys.allowed_origins.0') }}"
        data-options="{{ route('passkey.login-options') }}" data-submit="{{ route('passkey.login') }}">
        <h1 class="mb-4 text-2xl font-semibold">Connexion à l’intranet</h1>
        <x-auth-session-status class="mb-4" :status="session('status')" />

        <x-remember-device form="password-login" />
        <x-passkey-button>Se connecter avec une clé d’accès</x-passkey-button>
        <p hidden data-passkey-hint class="mb-4 text-sm text-gray-600">
            Si votre navigateur demande une clé physique que vous n’avez pas, annulez et choisissez le courriel ou le mot de passe.
        </p>

        <form class="mt-5 space-y-3 border-t pt-4" method="POST" action="{{ route('login.link.send') }}">
            @csrf
            <h2 class="font-semibold">Connexion par courriel</h2>
            <p class="text-sm text-gray-600">Saisissez le code dans cet onglet ou ouvrez le lien reçu par courriel.</p>
            <div>
                <x-forms.input-label for="link_email" value="Adresse de votre compte" />
                <x-forms.text-input id="link_email" class="mt-1 w-full" type="email" name="link_email"
                    :value="old('link_email')" required maxlength="255" autocomplete="email" />
                <x-forms.input-error :messages="$errors->get('link_email')" class="mt-2" />
            </div>
            @if (session('login_code.email') && session('login_code.email') === old('link_email'))
                <a class="block text-sm underline" href="{{ route('login.code') }}">Saisir le dernier code reçu</a>
            @endif
            <x-buttons.success-button class="w-full">Recevoir un code et un lien</x-buttons.success-button>
        </form>

        <form id="password-login" method="POST" action="{{ route('login') }}">
            @csrf
            <fieldset class="mt-5 space-y-4 border-t">
                <legend class="pr-3 font-semibold">Connexion par mot de passe</legend>
                <div>
                    <x-forms.input-label for="email" value="Adresse électronique" />
                    <x-forms.text-input id="email" class="mt-1 w-full" type="email" name="email"
                        :value="old('email')" required autocomplete="username" />
                    <x-forms.input-error :messages="$errors->get('email')" class="mt-2" />
                </div>
                <div>
                    <x-forms.input-label for="password" value="Mot de passe" />
                    <x-forms.text-input id="password" class="mt-1 w-full" type="password" name="password"
                        required autocomplete="current-password" />
                    <x-forms.input-error :messages="$errors->get('password')" class="mt-2" />
                </div>
                <x-buttons.success-button class="w-full">Se connecter</x-buttons.success-button>
            </fieldset>
        </form>
        <div class="mt-4 flex justify-between text-sm underline">
            <a href="{{ route('password.request') }}">Mot de passe oublié ?</a>
            <a href="{{ route('front.index') }}">Annuler</a>
        </div>
    </div>
</x-guest-layout>
