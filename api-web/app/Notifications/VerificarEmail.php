<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Mail "Verificá tu cuenta" (CU-09, interfaz I-4).
 *
 * Hereda de VerifyEmail de Laravel, que ya arma un link FIRMADO: la firma es
 * un código calculado con la APP_KEY; si alguien cambia un carácter del link,
 * deja de valer. Solo se reescribe el texto para que quede en español.
 * ShouldQueue: se envía por la cola, así la pantalla no espera al correo.
 */
class VerificarEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Verificá tu cuenta de CoCo')
            ->greeting('¡Hola!')
            ->line('Para activar tu cuenta de CoCo tocá el botón. El link vence en 60 minutos.')
            ->action('Activar cuenta', $url)
            ->line('Si no creaste una cuenta, podés ignorar este mail.')
            ->salutation('CoCo – Comedores Comunitarios');
    }
}
