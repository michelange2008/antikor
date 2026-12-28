<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginLink extends Notification
{
    public const MINUTES = 10;

    public function __construct(public readonly string $url, public readonly string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre connexion à Antikor')
            ->greeting('Bonjour,')
            ->line('Pour vous connecter dans l’onglet où vous avez fait la demande, saisissez ce code à six chiffres.')
            ->line('**'.$this->code.'**')
            ->line('Vous pouvez aussi ouvrir ce lien sur l’appareil de votre choix.')
            ->action('Continuer vers Antikor', $this->url)
            ->line('Le code et le lien sont valables '.self::MINUTES.' minutes. Utiliser l’un désactive l’autre. Seul le dernier courriel envoyé est valable.')
            ->line('Ne transmettez ce courriel à personne. Si vous n’avez pas demandé ce lien, ignorez ce message.')
            ->salutation('L’équipe Antikor');
    }
}
