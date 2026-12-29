<x-app-layout>
    <section class="mx-auto my-6 max-w-xl rounded-lg bg-white p-5 shadow sm:p-8">
        <a href="{{ route('profile.edit') }}" class="text-sm underline">Retour au profil</a>
        <h1 class="my-4 text-2xl font-semibold">Mes clés d’accès</h1>
        <p>Vous pouvez aussi vous connecter par lien envoyé à votre adresse électronique.</p>
        <p class="mt-2 text-sm">La révocation coupe les sessions ouvertes avec cette clé, y compris sur les appareils où elle est synchronisée.</p>
        @if (session('status') === 'passkey-deleted')
            <p role="status" class="mt-4 text-teal-800">Clé révoquée.</p>
        @endif
        <ul class="my-5 divide-y border-y">
            @forelse (auth()->user()->passkeys()->latest()->get() as $key)
                <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                    <div class="min-w-0 wrap-anywhere">
                        <strong>{{ $key->name }}</strong>
                        @if ($key->id === session('auth.passkey_id'))
                            <span class="text-sm">(session actuelle)</span>
                        @endif
                        <p class="text-sm">Ajoutée le {{ $key->created_at->format('d/m/Y') }}</p>
                        @if ($key->last_used_at)
                            <p class="text-sm">Dernière utilisation le {{ $key->last_used_at->format('d/m/Y') }}</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('passkey.destroy', $key) }}" x-data
                        x-on:submit="if (!confirm('Révoquer cette clé et fermer les sessions associées ?')) $event.preventDefault()">
                        @csrf
                        @method('DELETE')
                        <button class="text-red-800 underline" aria-label="Révoquer {{ $key->name }}">Révoquer</button>
                    </form>
                </li>
            @empty
                <li class="py-4">Aucune clé enregistrée.</li>
            @endforelse
        </ul>
        @passkeyBrowser
            <div data-passkey data-origin="{{ config('passkeys.allowed_origins.0') }}" data-action="register" data-options="{{ route('passkey.registration-options') }}"
                data-submit="{{ route('passkey.store') }}">
                <x-passkey-origin />
                <form>
                    <fieldset disabled>
                        <x-forms.input-label for="key-name" value="Nom de la nouvelle clé" />
                        <x-forms.text-input class="my-2 w-full" id="key-name" required
                            autocomplete="off" maxlength="100" pattern=".*\S.*" placeholder="Mon téléphone" />
                        <x-buttons.success-button class="disabled:opacity-60">Ajouter une clé d’accès</x-buttons.success-button>
                    </fieldset>
                </form>
                <p role="status" class="text-sm text-gray-700" data-passkey-status>
                    Le module des clés d’accès ne s’est pas chargé. Vérifiez que JavaScript est activé et rechargez la page.
                </p>
                <p class="text-sm text-red-800" role="alert" data-passkey-error></p>
            </div>
        @else
            <p>Pour ajouter une clé, ouvrez votre profil dans un navigateur compatible comme Chromium ou Brave.</p>
        @endpasskeyBrowser
    </section>
</x-app-layout>
