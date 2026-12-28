<x-guest-layout>
    <div class="mx-auto max-w-md px-5 py-10 sm:py-20">
        <h1 class="mb-4 text-2xl font-semibold">Votre code de connexion</h1>
        <p>Si cette adresse correspond à un compte, vous recevrez un code et un lien valables {{ $minutes }} minutes.</p>
        <p class="mt-2 text-sm text-gray-600">Pour rester dans cet onglet, saisissez le code du dernier courriel. Inutile de cliquer sur le lien.</p>

        <form class="mt-5 space-y-4" method="POST" action="{{ route('login.code.verify') }}">
            @csrf
            <div>
                <x-forms.input-label for="code" value="Code à six chiffres" />
                <x-forms.text-input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}"
                    maxlength="6" autocomplete="one-time-code" autofocus required
                    class="mt-1 w-full text-center font-mono text-2xl tracking-widest" />
                <x-forms.input-error :messages="$errors->get('code')" class="mt-2" />
            </div>
            <x-remember-device />
            <x-buttons.success-button class="w-full">Se connecter avec le code</x-buttons.success-button>
        </form>
        <a class="mt-4 block text-sm underline" href="{{ route('login') }}">Retour à la connexion ou nouvelle demande</a>
    </div>
</x-guest-layout>
