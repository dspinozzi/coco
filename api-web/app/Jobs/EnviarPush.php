<?php

namespace App\Jobs;

use App\Models\Dispositivo;
use App\Models\Notificacion;
use App\Servicios\ServicioPush;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Manda UN aviso a UN celular (CU-32 paso 2).
 *
 * ¿Por qué un trabajo en cola y uno por celular?
 *   - En cola: hablar con Firebase tarda; con QUEUE_CONNECTION=database la
 *     persona que confirmó un menú no espera a que salgan los push, y si
 *     Firebase no responde se reintenta más tarde (CU-32 E2).
 *   - Uno por celular: si falla uno, se reintenta solo ese, sin repetirle la
 *     notificación a los que ya la recibieron.
 *
 * En la demo (QUEUE_CONNECTION=sync) se ejecuta en el momento, sin
 * reintentos; un error queda en el log y no corta nada.
 */
class EnviarPush implements ShouldQueue
{
    use Queueable;

    /** Tres intentos en total: enseguida, a los 30 segundos y a los 2 minutos. */
    public int $tries = 3;

    public array $backoff = [30, 120];

    public function __construct(public int $avisoId, public int $dispositivoId) {}

    public function handle(ServicioPush $push): void
    {
        $aviso = Notificacion::with('comedor')->find($this->avisoId);
        $dispositivo = Dispositivo::find($this->dispositivoId);
        // El celular pudo cerrar sesión entre que se encoló y ahora.
        if ($aviso === null || $dispositivo === null) {
            return;
        }

        try {
            $push->enviar($aviso, $dispositivo);
        } catch (Throwable $e) {
            // Sin cola real no hay reintentos: se registra y listo, el aviso
            // está igual en la bandeja. Con cola, se relanza para reintentar.
            if ($this->job === null || $this->job->getConnectionName() === 'sync') {
                report($e);

                return;
            }
            throw $e;
        }
    }
}
