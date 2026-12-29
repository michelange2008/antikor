<?php

namespace App\Notifications;

use App\Services\LoginLinks;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginLink extends Notification
{
    public function __construct(public readonly string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre connexion à Antikor')
            ->greeting('Bonjour,')
            ->line('Pour accéder à votre compte ou confirmer votre identité, ouvrez ce lien dans votre navigateur.')
            ->action('Continuer vers Antikor', $this->url)
            ->line('Ce lien personnel est valable '.LoginLinks::MINUTES.' minutes et utilisable une seule fois. Seul le dernier lien envoyé fonctionne.')
            ->line('Ne transmettez ce courriel à personne. Si vous n’avez pas demandé ce lien, ignorez ce message.')
            ->salutation('L’équipe Antikor');
    }
}
