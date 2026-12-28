<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class RememberedLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $name = $guard->getRecallerName();
        $session = $request->session();

        // EncryptCookies protège l'ensemble. Seul le jeton Laravel est transmis au guard.
        if ($request->cookies->has($name)) {
            $data = json_decode((string) $request->cookie($name), true);
            $request->cookies->remove($name);

            if (($data['expires'] ?? 0) > now()->timestamp && isset($data['token'])) {
                $request->cookies->set($name, $data['token']);
                if ($guard->check() && $guard->viaRemember()) {
                    $session->put('auth.expires', $data['expires']);
                    $session->put('auth.passkey_id', $data['passkey_id']);
                }
            } else {
                Cookie::expire($name);
            }
        }

        $key = $session->get('auth.passkey_id');
        if ($session->get('auth.expires', PHP_INT_MAX) <= now()->timestamp
            || ($key && ! $guard->user()?->passkeys()->whereKey($key)->exists())) {
            $guard->logoutCurrentDevice();
            Cookie::expire($name);
            $session->invalidate();
            $session->regenerateToken();
        }

        $response = $next($request);

        // Conserver l'échéance initiale même si la session est renouvelée.
        $cookie = Cookie::queued($name);
        if ($cookie && $cookie->getValue()) {
            $session->put('auth.expires', $cookie->getExpiresTime());
            Cookie::queue($cookie->withValue(json_encode([
                'token' => $cookie->getValue(),
                'expires' => $cookie->getExpiresTime(),
                'passkey_id' => $session->get('auth.passkey_id'),
            ], JSON_THROW_ON_ERROR)));
        }

        return $response;
    }
}
