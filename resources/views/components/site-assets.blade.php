@php
    $assets = ['resources/css/app.css'];
    if (request()->routeIs('login', 'password.confirm', 'profile.passkeys')) {
        $assets[] = 'resources/js/passkeys.js';
    } elseif (request()->routeIs('front.*', 'formations.index', 'formations.show', 'macros.outil', 'oligos.outil', 'oligos.avertissement', 'oligos.dosages')) {
        $assets[] = 'resources/js/matomo.js';
    }
    $assets[] = 'resources/js/app.js';
@endphp
@vite($assets)
