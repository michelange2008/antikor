<?php

use App\Providers\RouteServiceProvider;

// Une origine WebAuthn ne contient pas le chemin de l'application.
$url = parse_url(config('app.url'));
$origin = $url['scheme'].'://'.$url['host'].(isset($url['port']) ? ':'.$url['port'] : '');

return [
    'relying_party_id' => $url['host'],
    'allowed_origins' => [$origin],
    'redirect' => RouteServiceProvider::HOME,
    'management_middleware' => ['password.confirm:identity.confirm,300'],
];
