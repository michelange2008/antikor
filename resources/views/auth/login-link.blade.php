<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Confirmer la connexion | Antikor</title>
    @vite('resources/css/app.css')
</head>
<body>
    <main class="mx-auto max-w-md px-5 py-10 sm:py-20">
        <h1 class="mb-4 text-2xl font-semibold">Connexion à l’intranet Antikor</h1>
        <p class="mb-5">Confirmez uniquement si vous avez demandé ce lien pour le compte
            <strong class="break-all">{{ $user->email }}</strong>.</p>
        <form method="POST" action="{{ route('login.link.confirm') }}">
            @csrf
            <input type="hidden" name="id" value="{{ $user->id }}">
            <input type="hidden" name="token" value="{{ $token }}">
            @if ($recovery)
                <p class="mb-3">Lien de secours administrateur. Cette connexion ne sera pas mémorisée.</p>
            @elseif (auth()->guest())
                <x-remember-device />
            @endif
            <x-buttons.success-button class="w-full">Confirmer la connexion</x-buttons.success-button>
        </form>
        <a class="mt-4 block text-sm underline" href="{{ auth()->check() ? route('profile.edit') : route('login') }}">Annuler</a>
    </main>
</body>
</html>
