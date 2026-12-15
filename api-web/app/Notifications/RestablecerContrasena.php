<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Mail "Recuperá tu contraseña" (CU-11, interfaz I-4). El token lo genera y
 * guarda (hasheado) Laravel en password_reset_tokens; vence a los 60 minutos.
 */
class RestablecerContrasena extends ResetPassword implements ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Recuperá tu contraseña de CoCo')
            ->greeting('¡Hola!')
            ->line('Pediste elegir una contraseña nueva. El link vence en 60 minutos.')
            ->action('Elegir contraseña nueva', $url)
            ->line('Si no lo pediste vos, ignorá este mail: tu contraseña no cambia.')
            ->salutation('CoCo – Comedores Comunitarios');
    }
}
