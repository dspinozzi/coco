<?php

namespace App\Notifications;

use App\Models\Usuario;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Mail "Tu cuenta se bloqueó" (CU-10 E3, SEG-03). Se manda al quinto intento
 * fallido seguido, con un link firmado que vence en 60 minutos y desbloquea
 * la cuenta. Si la persona no fue quien intentó entrar, se le sugiere
 * cambiar la contraseña.
 */
class CuentaBloqueada extends Notification implements ShouldQueue
{
    use Queueable;

    /** @return array<string> Por qué canal se envía: solo mail. */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(Usuario $usuario): MailMessage
    {
        // temporarySignedRoute: link con firma y vencimiento incluidos.
        $url = URL::temporarySignedRoute('cuenta.desbloquear', now()->addMinutes(60), ['usuario' => $usuario->id]);

        return (new MailMessage)
            ->subject('Tu cuenta de CoCo se bloqueó')
            ->greeting('Hola, '.$usuario->nombre)
            ->line('Hubo '.Usuario::MAXIMO_INTENTOS.' intentos seguidos de ingresar a tu cuenta con una contraseña incorrecta, así que la bloqueamos para protegerla.')
            ->action('Desbloquear mi cuenta', $url)
            ->line('El link vence en 60 minutos. Si no fuiste vos, después de desbloquearla cambiá tu contraseña.')
            ->salutation('CoCo – Comedores Comunitarios');
    }
}
