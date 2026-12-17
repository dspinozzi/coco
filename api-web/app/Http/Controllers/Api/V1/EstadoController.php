<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Servicios\ServicioPush;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Controlador "de una sola acción" (invokable) que informa el estado de la API.
 *
 * ¿Para qué sirve?
 *   1. En la Etapa 0, para comprobar que PHP, Laravel y MySQL quedaron bien
 *      instalados: si http://localhost:8000/api/v1/estado devuelve
 *      "base_de_datos": "ok", el entorno está listo.
 *   2. Más adelante, la app Android lo llama al abrirse para saber si el
 *      servidor responde antes de pedir el login.
 *
 * ¿Por qué "invokable" (método __invoke)?
 *   Porque hace una sola cosa. Así la ruta queda más corta:
 *   Route::get('/estado', EstadoController::class).
 */
class EstadoController extends Controller
{
    public function __invoke(): JsonResponse
    {
        // Probamos la conexión a la base de datos sin consultar ninguna tabla:
        // getPdo() abre la conexión y falla si el servidor MySQL no está
        // levantado o si usuario/contraseña del .env están mal.
        try {
            DB::connection()->getPdo();
            $baseDeDatos = 'ok';
        } catch (Throwable $e) {
            // No devolvemos el mensaje real del error: podría mostrar datos
            // internos (usuario de la base, host). Solo decimos que falló.
            // El detalle queda en storage/logs/laravel.log para quien programa.
            report($e);
            $baseDeDatos = 'error';
        }

        // Respuesta JSON. Si la base falla respondemos 503 (servicio no
        // disponible) para que la app pueda distinguirlo de un 200 normal.
        return response()->json([
            'aplicacion' => config('app.name'),
            'version_api' => 'v1',
            'base_de_datos' => $baseDeDatos,
            'zona_horaria' => config('app.timezone'),
            'fecha_hora' => now()->toIso8601String(),
            // CU-31: la app pide el ID de cliente web de Google acá, así se
            // configura en un solo lugar (el .env del servidor). No es un
            // secreto: Google lo muestra en cada pantalla de ingreso. Si es
            // null, la app no muestra el botón "Ingresar con Google".
            'google_client_id' => config('services.google.client_id') ?: null,
            // CU-32: datos para que la app se conecte a Firebase y reciba
            // push. null = el servidor no tiene Firebase configurado.
            'firebase' => ServicioPush::estaConfigurado() ? ServicioPush::configuracionAndroid() : null,
        ], $baseDeDatos === 'ok' ? 200 : 503);
    }
}
