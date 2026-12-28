<?php

namespace App\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;
use Laravel\Passkeys\Events\PasskeyVerified;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        Event::listen(PasskeyVerified::class, function (PasskeyVerified $event) {
            if (request()->routeIs('passkey.login')) {
                request()->attributes->set('verified_passkey', $event->passkey);
            }
        });

        Event::listen(Login::class, function (Login $event) {
            $key = request()->attributes->get('verified_passkey');
            if ($event->guard === 'web' && $key && $key->user_id === $event->user->getAuthIdentifier()) {
                session()->put('auth.passkey_id', $key->getKey());
                session()->passwordConfirmed();
            }
        });
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
