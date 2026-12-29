<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

class LoginLinks
{
    public const MINUTES = 10;

    public function issue(User $user, bool $recovery = false): string
    {
        if ($recovery && ! $user->hasRole('antikor')) {
            throw new RuntimeException('Le compte doit avoir le rôle antikor.');
        }

        $token = ($recovery ? 'secours-' : '').Str::random(64);

        return $this->store($user, $token);
    }

    public function issueWithCode(User $user, string $nonce, string $code): string
    {
        return $this->store($user, $this->tokenForCode($nonce, $code));
    }

    public function consumeCode(string $id, string $nonce, string $code): ?User
    {
        return $this->consume($id, $this->tokenForCode($nonce, $code));
    }

    // Le lien et le code utilisent le même jeton à usage unique, sans stocker le code.
    private function tokenForCode(string $nonce, string $code): string
    {
        return hash_hmac('sha256', 'login:'.$nonce.':'.$code, config('app.key'));
    }

    private function store(User $user, string $token): string
    {
        $key = $this->key($user->id, $token);
        $saved = Cache::lock($key.':lock', 10)->get(fn () => Cache::put(
            $key, $this->digest($user, $token), now()->addMinutes(self::MINUTES)
        ));
        if (! $saved) {
            throw new RuntimeException('Impossible d’enregistrer le lien de connexion.');
        }

        $path = route('login.link.show', ['id' => $user->id, 'token' => $token], false);

        return rtrim(config('app.url'), '/').$path;
    }

    public function resolve(string $id, string $token): ?User
    {
        $saved = Cache::get($this->key($id, $token));
        if (! is_string($saved)) {
            return null;
        }

        $user = User::find($id);
        if (! $user || ! hash_equals($saved, $this->digest($user, $token))) {
            return null;
        }

        return ! $this->isRecovery($token) || $user->hasRole('antikor') ? $user : null;
    }

    public function consume(string $id, string $token): ?User
    {
        $key = $this->key($id, $token);

        return Cache::lock($key.':lock', 10)->get(function () use ($id, $token, $key) {
            $user = $this->resolve($id, $token);

            return $user && Cache::forget($key) ? $user : null;
        }) ?: null;
    }

    public function isRecovery(string $token): bool
    {
        return str_starts_with($token, 'secours-');
    }

    private function key(string $id, string $token): string
    {
        // Une demande publique ne peut pas annuler un secours en cours.
        return ($this->isRecovery($token) ? 'admin-recovery:' : 'login-link:').$id;
    }

    private function digest(User $user, string $token): string
    {
        return hash('sha256', $token.'|'.$user->email.'|'.$user->getAuthPassword());
    }
}
