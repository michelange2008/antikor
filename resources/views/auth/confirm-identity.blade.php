<x-guest-layout>
    <div class="mx-auto max-w-md px-5 py-12">
        <h1 class="mb-4 text-2xl font-semibold">Confirmer votre identité</h1>
        <p class="mb-3">Cette opération nécessite une confirmation récente.</p>
        <x-auth-session-status class="mb-4" :status="session('status')" />
        <x-login-code />
        <form method="POST" action="{{ route('login.link.send') }}">
            @csrf
            <strong class="break-all">{{ auth()->user()->email }}</strong>
            <x-forms.input-error :messages="$errors->get('link_email')" class="mt-2" />
            <x-buttons.success-button class="w-full">{{ session('login_code.expires', 0) > now()->timestamp ? 'Renvoyer le lien et le code' : 'Recevoir un lien et un code' }}</x-buttons.success-button>
        </form>
        @passkeyBrowser
            @if (auth()->user()->hasPasskeysEnabled())
                <div data-passkey data-origin="{{ config('passkeys.allowed_origins.0') }}"
                    data-options="{{ route('passkey.confirm-options') }}" data-submit="{{ route('passkey.confirm') }}">
                    <x-passkey-origin />
                    <x-passkey-button>Confirmer avec une clé d’accès</x-passkey-button>
                </div>
            @endif
        @endpasskeyBrowser
        <a class="mt-4 block text-sm underline" href="{{ route('profile.edit') }}">Retour au profil</a>
    </div>
</x-guest-layout>
