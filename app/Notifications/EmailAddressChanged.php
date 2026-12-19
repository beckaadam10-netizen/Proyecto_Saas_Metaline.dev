<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso al correo anterior: si el cambio no lo hizo su dueño, se entera.
 */
class EmailAddressChanged extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return list<string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject('Cambió el correo de tu cuenta de Metaline.dev')
            ->greeting('Hola,')
            ->line('El correo de acceso de tu cuenta de Metaline.dev se cambió por otro.')
            ->line('Si fuiste tú, no tienes que hacer nada.')
            ->line('Si no lo reconoces, avisa de inmediato a un superadministrador.')
            ->salutation('Metaline.dev');
    }
}
