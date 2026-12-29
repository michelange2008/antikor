<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Connexion à l’intranet | Antikor</title>
    @if ($recovery)
        @vite('resources/css/app.css')
    @endif
</head>
<body>
    <main class="mx-auto max-w-md px-5 py-10 sm:py-20">
        <form id="login-link" method="POST" action="{{ route('login.link.confirm') }}">
            @csrf
            <input type="hidden" name="id" value="{{ $user->id }}">
            <input type="hidden" name="token" value="{{ $token }}">
            @if ($recovery)
                <h1 class="mb-4 text-2xl font-semibold">Connexion à l’intranet Antikor</h1>
                <p class="mb-3">Lien de secours administrateur pour <strong class="break-all">{{ $user->email }}</strong>.
                    Cette connexion ne sera pas mémorisée.</p>
                <x-buttons.success-button class="w-full">Confirmer la connexion</x-buttons.success-button>
                <a class="mt-4 block text-sm underline" href="{{ auth()->check() ? route('profile.edit') : route('login') }}">Annuler</a>
            @else
                <noscript>
                    <p>JavaScript est désactivé. Toute nouvelle connexion sera mémorisée pendant 90 jours.</p>
                    <button type="submit">Accéder à l’intranet Antikor</button>
                </noscript>
            @endif
        </form>
        @unless ($recovery)
            <script>
                // Attendre l’affichage réel de l’onglet avant de consommer le lien.
                function openIntranet() {
                    if (document.visibilityState !== 'visible' || document.prerendering) return;
                    document.removeEventListener('visibilitychange', openIntranet);
                    document.removeEventListener('prerenderingchange', openIntranet);
                    document.getElementById('login-link').requestSubmit();
                }
                document.addEventListener('visibilitychange', openIntranet);
                document.addEventListener('prerenderingchange', openIntranet);
                openIntranet();
            </script>
        @endunless
    </main>
</body>
</html>
