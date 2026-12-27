<?php

namespace App\Notifications;

use App\Models\SchoolSignup;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to the address typed in the form. Without a link, the address already has an account. */
class ConfirmSchoolSignup extends Notification
{
    public function __construct(public readonly ?string $url) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->greeting('Bonjour,')->salutation('SmartCampus');

        if ($this->url === null) {
            return $mail->subject('Vous avez déjà un compte SmartCampus')
                ->line('Une demande d’ouverture d’école a été faite avec cette adresse, qui a déjà un compte.')
                ->action('Se connecter', route('login'))
                ->line('Pour ouvrir une autre école, utilisez une autre adresse. Si vous n’avez rien demandé, ignorez ce message.');
        }

        // No name from the form here: a stranger could use it to send their own text.
        return $mail->subject('Confirmez l’ouverture de votre école')
            ->line('Pour ouvrir votre école sur SmartCampus, confirmez cette adresse et choisissez votre mot de passe.')
            ->action('Ouvrir mon école', $this->url)
            ->line('Ce lien fonctionne une fois, pendant '.SchoolSignup::HOURS.' heures. Si vous n’avez rien demandé, ignorez ce message : aucune école ne sera créée.');
    }
}
