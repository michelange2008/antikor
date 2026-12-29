<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\LoginLink;
use App\Services\LoginLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

use function Illuminate\Support\defer;

class LoginLinkController extends Controller
{
    public function __construct(private LoginLinks $links) {}

    public function send(Request $request): RedirectResponse
    {
        $email = $request->user()?->email ?? $request->validate(['link_email' => ['required', 'string', 'max:255', 'email']], [
            'link_email.*' => 'Indiquez une adresse électronique valide.',
        ])['link_email'];

        // Appliquer la même limite aux adresses inconnues sans les stocker dans les clés du cache.
        $user = User::where('email', $email)->first();
        $identity = $user?->id ?? hash('sha256', Str::lower($email));
        $limit = 'login-link-mail:'.$identity;
        $target = $request->user() ? 'identity.confirm' : 'login';
        if (! $this->allowAttempt($limit, 3)) {
            $seconds = max(1, RateLimiter::availableIn($limit));
            $delay = sprintf('%d min %02d s', intdiv($seconds, 60), $seconds % 60);

            return to_route($target)->withInput(['link_email' => $email])
                ->withErrors(['link_email' => "Aucun nouvel envoi. Limite de trois demandes en dix minutes. Réessayez dans $delay."]);
        }

        $nonce = Str::random(64);
        $request->session()->put('login_code', [
            'id' => (string) ($user?->id ?? 0),
            'nonce' => $nonce,
            'expires' => now()->addMinutes(LoginLinks::MINUTES)->timestamp,
        ]);

        defer(function () use ($user, $nonce) {
            if ($user) {
                $code = sprintf('%06d', random_int(0, 999999));
                $user->notify(new LoginLink($this->links->issueWithCode($user, $nonce, $code), $code));
            }
        });

        return to_route($target)->with('status',
            'Si cette adresse correspond à un compte, vous recevrez un lien et un code valables '.LoginLinks::MINUTES.' minutes. Consultez aussi vos indésirables.');
    }

    public function loginWithCode(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('login_code');
        $code = $request->input('code');
        $target = $request->user() ? 'identity.confirm' : 'login';
        if (! $pending || $pending['expires'] <= now()->timestamp
            || ($request->user() && (string) $request->user()->id !== $pending['id'])) {
            $request->session()->forget('login_code');

            return to_route($target)->withErrors(['link_email' => 'Demande expirée ou invalide. Demandez un nouvel envoi.']);
        }

        $limit = 'login-code:'.$pending['nonce'];
        if (! $this->allowAttempt($limit, 5)) {
            return to_route($target)->withErrors(['code' => 'Trop de tentatives. Utilisez le lien ou demandez un nouvel envoi.']);
        }

        $user = is_string($code) && preg_match('/^[0-9]{6}$/D', $code)
            ? $this->links->consumeCode($pending['id'], $pending['nonce'], $code)
            : null;
        if (! $user) {
            return to_route($target)->withErrors(['code' => 'Code invalide, expiré ou déjà utilisé. Vérifiez le dernier courriel reçu.']);
        }

        return $this->complete($request, $user);
    }

    public function show(Request $request, string $id, string $token): Response|RedirectResponse
    {
        $user = $this->links->resolve($id, $token);
        if (! $user || ($request->user() && ! $request->user()->is($user))) {
            return $this->invalid($request);
        }

        // Un simple GET ou HEAD de prévisualisation ne consomme pas le lien.
        $recovery = $this->links->isRecovery($token);

        return response()->view('auth.login-link', compact('user', 'token', 'recovery'))
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Frame-Options', 'DENY')
            ->header('Cache-Control', 'no-store, private');
    }

    public function login(Request $request): RedirectResponse
    {
        $id = $request->input('id');
        $token = $request->input('token');
        if (! is_string($id) || ! ctype_digit($id) || ! is_string($token)
            || ! preg_match('/^(?:secours-)?[a-zA-Z0-9]{64}$/D', $token)
            || ($request->user() && (string) $request->user()->id !== $id)) {
            return $this->invalid($request);
        }

        $user = $this->links->consume($id, $token);
        if (! $user) {
            return $this->invalid($request);
        }

        $recovery = $this->links->isRecovery($token);
        if ($recovery) {
            Log::notice('Lien de secours utilisé.', ['user_id' => $user->id]);
        }

        return $this->complete($request, $user, $recovery);
    }

    private function complete(Request $request, User $user, bool $recovery = false): RedirectResponse
    {
        $request->session()->forget('login_code');
        $confirming = $request->user() !== null;
        if (! $confirming) {
            Auth::guard('web')->login($user, ! $recovery);
        }

        $request->session()->regenerate(true);
        // Laravel et le module Passkeys utilisent ce marqueur de vérification récente.
        $request->session()->passwordConfirmed();

        if ($confirming) {
            return redirect()->intended(route('profile.edit'));
        }

        $request->session()->forget('url.intended');

        return to_route('home');
    }

    private function allowAttempt(string $limit, int $maximum): bool
    {
        return Cache::lock($limit.':lock', 10)->get(function () use ($limit, $maximum) {
            if (RateLimiter::tooManyAttempts($limit, $maximum)) {
                return false;
            }

            return RateLimiter::increment($limit, LoginLinks::MINUTES * 60) > 0;
        });
    }

    private function invalid(Request $request): RedirectResponse
    {
        return to_route($request->user() ? 'identity.confirm' : 'login')
            ->withErrors(['link_email' => 'Lien invalide, expiré, déjà utilisé ou destiné à un autre compte.'])
            ->header('Referrer-Policy', 'no-referrer');
    }
}
