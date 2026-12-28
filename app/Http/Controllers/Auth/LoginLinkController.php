<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\LoginLink;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class LoginLinkController extends Controller
{
    public function send(Request $request): RedirectResponse
    {
        $email = $request->validate(['link_email' => ['required', 'string', 'max:255', 'email']], [
            'link_email.*' => 'Indiquez une adresse électronique valide.',
        ])['link_email'];

        // Appliquer la même limite aux adresses inconnues sans les stocker dans les clés du cache.
        $user = User::where('email', $email)->first();
        $identity = $user?->id ?? hash('sha256', Str::lower($email));
        $limit = 'login-link-mail:'.$identity;
        $accepted = Cache::lock($limit.':lock', 10)->get(function () use ($limit) {
            if (RateLimiter::tooManyAttempts($limit, 3)) {
                return false;
            }

            RateLimiter::increment($limit, 600);

            return true;
        });

        if (! $accepted) {
            $seconds = max(1, RateLimiter::availableIn($limit));
            $delay = sprintf('%d min %02d s', intdiv($seconds, 60), $seconds % 60);

            return to_route('login')->withInput(['link_email' => $email])
                ->withErrors(['link_email' => "Aucun nouvel envoi. Limite de trois demandes en dix minutes. Réessayez dans $delay."]);
        }

        // Une demande refusée ne doit jamais remplacer le code en cours dans le navigateur.
        $challenge = Str::random(48);
        $request->session()->put('login_code', compact('email', 'challenge'));

        defer(function () use ($user, $challenge) {
            if (! $user) {
                return;
            }

            $token = Str::random(64);
            $code = sprintf('%06d', random_int(0, 999999));
            $key = 'login-link:'.$user->id;
            $saved = Cache::lock($key.':lock', 10)->get(fn () => Cache::put(
                $key, [
                    'link' => $this->digest($user, $token),
                    'code' => $this->digest($user, $challenge.$code),
                ], now()->addMinutes(LoginLink::MINUTES)
            ));

            if ($saved) {
                // L’origine du courriel vient de la configuration, jamais du champ Host.
                $path = route('login.link.show', ['id' => $user->id, 'token' => $token], false);
                $user->notify(new LoginLink(rtrim(config('app.url'), '/').$path, $code));
            }
        });

        return to_route('login.code');
    }

    public function code(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('login_code')) {
            return to_route('login');
        }

        return view('auth.login-code', ['minutes' => LoginLink::MINUTES]);
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('login_code');
        if (! $pending) {
            return to_route('login')->withErrors(['link_email' => 'Demandez un code depuis ce navigateur.']);
        }

        $code = $request->input('code');
        if (! is_string($code) || ! preg_match('/^[0-9]{6}$/D', $code)) {
            return to_route('login.code')->withErrors(['code' => 'Saisissez les six chiffres du courriel.']);
        }

        $attempts = 'login-code-attempts:'.$pending['challenge'];
        // Sérialiser le compteur, y compris avec le cache fichier.
        $count = Cache::lock($attempts.':lock', 10)->get(
            fn () => RateLimiter::hit($attempts, LoginLink::MINUTES * 60)
        );
        if ($count && $count <= 5) {
            $user = User::where('email', $pending['email'])->first();
            $verified = $user ? $this->consume((string) $user->id, $pending['challenge'].$code, 'code') : null;
            if ($verified) {
                return $this->authenticate($request, $verified);
            }
        }

        if (RateLimiter::tooManyAttempts($attempts, 5)) {
            $request->session()->forget('login_code');

            return to_route('login')->withErrors(['link_email' => 'Cinq essais incorrects. Utilisez le lien du courriel ou demandez un nouveau code.']);
        }

        return to_route('login.code')->withErrors(['code' => 'Code incorrect, expiré ou déjà utilisé. Vérifiez le dernier courriel reçu.']);
    }

    public function show(string $id, string $token): Response|RedirectResponse
    {
        $user = $this->resolveUser($id, $token);
        if (! $user) {
            return $this->invalid();
        }

        // Les robots de messagerie peuvent ouvrir le lien sans le consommer.
        return response()->view('auth.login-link', compact('user', 'token'))
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store, private');
    }

    public function login(Request $request): RedirectResponse
    {
        $id = $request->input('id');
        $token = $request->input('token');
        if (! is_string($id) || ! ctype_digit($id) || ! is_string($token) || strlen($token) !== 64) {
            return $this->invalid();
        }

        $user = $this->consume($id, $token, 'link');

        return $user ? $this->authenticate($request, $user) : $this->invalid();
    }

    // Le lien et le code partagent une seule entrée, consommée sous le même verrou.
    private function consume(string $id, string $secret, string $method): ?User
    {
        $key = 'login-link:'.$id;

        return Cache::lock($key.':lock', 10)->get(function () use ($id, $secret, $method, $key) {
            $user = $this->resolveUser($id, $secret, $method);

            return $user && Cache::forget($key) ? $user : null;
        }) ?: null;
    }

    private function authenticate(Request $request, User $user): RedirectResponse
    {
        $request->session()->forget('login_code');
        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    private function resolveUser(string $id, string $token, string $method = 'link'): ?User
    {
        $saved = Cache::get('login-link:'.$id)[$method] ?? null;
        if (! is_string($saved)) {
            return null;
        }

        $user = User::find($id);

        return $user && hash_equals($saved, $this->digest($user, $token)) ? $user : null;
    }

    private function digest(User $user, string $token): string
    {
        return hash('sha256', $token.'|'.$user->email.'|'.$user->getAuthPassword());
    }

    private function invalid(): RedirectResponse
    {
        return to_route('login')->withErrors(['link_email' => 'Lien invalide, expiré ou déjà utilisé. Demandez un nouveau lien.'])
            ->header('Referrer-Policy', 'no-referrer');
    }
}
