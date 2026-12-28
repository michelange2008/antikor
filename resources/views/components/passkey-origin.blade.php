@if (!in_array(request()->getSchemeAndHttpHost(), config('passkeys.allowed_origins'), true))
    <p class="my-3 text-sm text-amber-900">
        Pour utiliser les clés d’accès, ouvrez Antikor sur
        <a class="underline" href="{{ rtrim(config('app.url'), '/').route('profile.passkeys', [], false) }}">{{ config('app.url') }}</a>.
        Vous devrez peut-être vous reconnecter.
    </p>
@endif
