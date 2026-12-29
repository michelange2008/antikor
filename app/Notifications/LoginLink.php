<?php

namespace App\Notifications;

use App\Services\LoginLinks;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginLink extends Notification
{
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
            ->line('Sur l’appareil où vous souhaitez vous connecter, utilisez le bouton ci-dessous.')
            ->action('Continuer vers Antikor', $this->url)
            ->line('Vous lisez ce message sur un autre appareil ? Saisissez ce code dans le navigateur où vous avez fait la demande.')
            ->line('**'.$this->code.'**')
            ->line('Le lien et le code expirent après '.LoginLinks::MINUTES.' minutes. Utiliser l’un désactive l’autre. Seul le dernier courriel est valable.')
            ->line('Toute nouvelle connexion sera mémorisée pendant 90 jours. Utilisez un appareil personnel.')
            ->line('Ne transmettez ce courriel à personne. Si vous n’avez pas demandé cet envoi, ignorez ce message.')
            ->salutation('L’équipe Antikor');
    }
}
