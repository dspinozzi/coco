<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Dispositivo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Registro del celular para recibir notificaciones push (CU-32 paso 1).
 */
class DispositivoController extends Controller
{
    /**
     * POST /dispositivos. La app lo llama al entrar y cada vez que Firebase
     * le cambia el token push.
     *
     * "updateOrCreate" por token_push: si el mismo celular ya estaba
     * registrado (por ejemplo, con otra persona que cerró sesión ahí y ahora
     * entró otra), pasa a ser de quien acaba de registrarlo. Nunca quedan dos
     * personas recibiendo los avisos de la otra en el mismo celular.
     */
    public function registrar(Request $request): Response
    {
        $datos = $request->validate(['token_push' => ['required', 'string', 'max:255']]);

        $sesion = $request->user()->currentAccessToken();
        // Solo la app tiene token de Sanctum; la web (cookie) no recibe push.
        abort_unless($sesion instanceof PersonalAccessToken, 422, 'Solo la app puede registrar un celular.');

        Dispositivo::updateOrCreate(
            ['token_push' => $datos['token_push']],
            [
                'usuario_id' => $request->user()->id,
                'personal_access_token_id' => $sesion->id,
                'ultimo_uso_at' => now(),
            ],
        );

        return response()->noContent();
    }
}
