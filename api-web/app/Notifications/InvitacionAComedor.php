<?php

namespace App\Notifications;

use App\Models\Invitacion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Mail "Te invitaron a un comedor" (CU-14, interfaz I-4). Se manda a un email
 * que quizás todavía no tiene cuenta, por eso se envía con
 * Notification::route('mail', $email) en lugar de $usuario->notify().
 */
class InvitacionAComedor extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Invitacion $invitacion) {}

    /** @return array<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inv = $this->invitacion->loadMissing(['comedor', 'creador', 'rolInicial']);

        return (new MailMessage)
            ->subject('Te invitaron al comedor '.$inv->comedor->nombre)
            ->greeting('¡Hola!')
            ->line($inv->creador->nombreCompleto().' te invitó a colaborar en el comedor "'.$inv->comedor->nombre.'" como '.$inv->rolInicial->codigo->nombre().'.')
            ->line('Tu código de invitación es: **'.$inv->codigoLegible().'**')
            ->action('Unirme al comedor', $inv->link())
            ->line('El código sirve una sola vez y vence en '.Invitacion::HORAS_DE_VIGENCIA.' horas. Si todavía no tenés cuenta, primero vas a crearla.')
            ->salutation('CoCo – Comedores Comunitarios');
    }
}
