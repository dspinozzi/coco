<?php

namespace App\Servicios;

use App\Models\Dispositivo;
use App\Models\Notificacion;
use App\Providers\AppServiceProvider;
use Firebase\JWT\JWT;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Notificaciones push con Firebase Cloud Messaging (CU-32, interfaz I-5).
 *
 * Cómo funciona FCM, en tres pasos:
 *   1. La app, al iniciar sesión, le pide a Firebase un "token push" (el
 *      número de ese celular para Firebase) y nos lo manda (POST /dispositivos).
 *   2. Cuando CoCo reparte un aviso, el servidor le pide a Firebase "mandá
 *      este mensaje a este token" con la API HTTP v1.
 *   3. Firebase lo entrega al celular aunque la app esté cerrada.
 *
 * Para hablar con la API v1, el servidor se identifica con una "cuenta de
 * servicio" de Google: un archivo JSON con una clave privada que se baja de
 * la consola de Firebase. Con esa clave se firma un JWT y Google lo cambia por
 * un "access token" que vale una hora (OAuth 2.0, flujo para servidores).
 *
 * La bandeja de avisos (CU-23) sigue siendo la fuente de verdad: el push es
 * solo un "timbre". Si Firebase no está configurado o falla, el aviso igual
 * queda en la bandeja (CU-32 E2).
 */
class ServicioPush
{
    /** Permiso que se pide para la cuenta de servicio: solo mandar mensajes. */
    private const ALCANCE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const URL_TOKEN = 'https://oauth2.googleapis.com/token';

    /** ¿Están los dos archivos de Firebase? Sin ellos no se manda nada. */
    public static function estaConfigurado(): bool
    {
        return self::cuentaDeServicio() !== null && self::configuracionAndroid() !== null;
    }

    /**
     * Datos que la app necesita para conectarse a Firebase sin tener el
     * google-services.json adentro (se los da GET /estado). No son secretos:
     * van dentro de cualquier app que use Firebase.
     *
     * @return array{project_id: string, app_id: string, api_key: string, sender_id: string}|null
     */
    public static function configuracionAndroid(): ?array
    {
        $json = self::leerJson(config('services.firebase.google_services'));
        if ($json === null) {
            return null;
        }

        // Un google-services.json puede tener varias apps; se usa la de CoCo.
        foreach ($json['client'] ?? [] as $cliente) {
            if (($cliente['client_info']['android_client_info']['package_name'] ?? null) === config('services.firebase.paquete_android')) {
                return [
                    'project_id' => (string) ($json['project_info']['project_id'] ?? ''),
                    'app_id' => (string) ($cliente['client_info']['mobilesdk_app_id'] ?? ''),
                    'api_key' => (string) ($cliente['api_key'][0]['current_key'] ?? ''),
                    'sender_id' => (string) ($json['project_info']['project_number'] ?? ''),
                ];
            }
        }

        return null;
    }

    /**
     * Celulares que deben recibir el aviso: los de esas personas cuya sesión
     * en la app sigue viva. Una sesión vence a los 7 días sin uso (SEG-04):
     * si nadie abrió la app en una semana, ese celular no recibe avisos.
     *
     * @param  Collection<int, int>  $usuarios
     * @return Collection<int, Dispositivo>
     */
    public function dispositivosDe(Collection $usuarios): Collection
    {
        $limite = now()->subDays(AppServiceProvider::DIAS_DE_VIDA_DEL_TOKEN);

        return Dispositivo::query()
            ->whereIn('usuario_id', $usuarios->all())
            ->whereHas('usuario', fn ($u) => $u->where('activo', true))
            ->whereIn('personal_access_token_id', function ($consulta) use ($limite) {
                $consulta->select('id')->from('personal_access_tokens')
                    ->where(fn ($q) => $q->where('last_used_at', '>', $limite)
                        ->orWhere(fn ($q) => $q->whereNull('last_used_at')->where('created_at', '>', $limite)));
            })
            ->get();
    }

    /**
     * Manda un aviso a un celular. Devuelve false si Firebase dijo que el
     * token ya no existe (la app se desinstaló o se borraron sus datos): en
     * ese caso se borra el dispositivo (CU-32 E1).
     *
     * Se manda un mensaje de "solo datos" (sin bloque notification): así la
     * app arma la notificación ella misma, con su canal "Avisos" y el toque
     * que abre la bandeja, esté abierta o cerrada.
     *
     * @throws RuntimeException si Firebase no responde o da un error temporal
     *                          (el trabajo en cola lo reintenta)
     */
    public function enviar(Notificacion $aviso, Dispositivo $dispositivo): bool
    {
        $cuenta = self::cuentaDeServicio();
        $respuesta = Http::timeout(10)
            ->withToken($this->accessToken())
            ->post("https://fcm.googleapis.com/v1/projects/{$cuenta['project_id']}/messages:send", [
                'message' => [
                    'token' => $dispositivo->token_push,
                    // FCM solo acepta textos en "data".
                    'data' => [
                        'aviso_id' => (string) $aviso->id,
                        'comedor_id' => (string) $aviso->comedor_id,
                        'comedor' => (string) $aviso->comedor?->nombre,
                        'titulo' => (string) $aviso->titulo,
                        'mensaje' => (string) $aviso->mensaje,
                    ],
                    // "high": que llegue enseguida aunque el celular esté en
                    // reposo. Los avisos de CoCo son pocos por día.
                    'android' => ['priority' => 'high'],
                ],
            ]);

        if ($respuesta->successful()) {
            $dispositivo->forceFill(['ultimo_uso_at' => now()])->save();

            return true;
        }

        // Token que ya no sirve: 404 UNREGISTERED, o 400 cuando el token
        // está mal formado. Se borra para no volver a intentarlo.
        $codigoFcm = $respuesta->json('error.details.0.errorCode') ?? $respuesta->json('error.status');
        if ($respuesta->status() === 404 || in_array($codigoFcm, ['UNREGISTERED', 'INVALID_ARGUMENT'], true)) {
            Log::info('Token push dado de baja', ['dispositivo' => $dispositivo->id, 'codigo' => $codigoFcm]);
            $dispositivo->delete();

            return false;
        }

        throw new RuntimeException("FCM respondió {$respuesta->status()}: ".$respuesta->body());
    }

    /**
     * Access token de Google para la API de FCM. Vale una hora; se guarda
     * en caché 55 minutos para no pedir uno nuevo en cada aviso.
     */
    private function accessToken(): string
    {
        return Cache::remember('fcm_access_token', now()->addMinutes(55), function () {
            $cuenta = self::cuentaDeServicio();
            $ahora = time();

            // JWT firmado con la clave privada de la cuenta de servicio
            // ("yo soy esta cuenta y quiero permiso para mandar mensajes").
            $afirmacion = JWT::encode([
                'iss' => $cuenta['client_email'],
                'scope' => self::ALCANCE,
                'aud' => self::URL_TOKEN,
                'iat' => $ahora,
                'exp' => $ahora + 3600,
            ], $cuenta['private_key'], 'RS256');

            return Http::asForm()->timeout(10)->post(self::URL_TOKEN, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $afirmacion,
            ])->throw()->json('access_token');
        });
    }

    /** @return array{project_id: string, client_email: string, private_key: string}|null */
    private static function cuentaDeServicio(): ?array
    {
        $json = self::leerJson(config('services.firebase.cuenta_de_servicio'));

        return isset($json['project_id'], $json['client_email'], $json['private_key']) ? $json : null;
    }

    /** Lee un archivo JSON; null si no existe o no se puede leer. */
    private static function leerJson(?string $ruta): ?array
    {
        if (blank($ruta) || ! is_file($ruta)) {
            return null;
        }
        $json = json_decode((string) file_get_contents($ruta), true);

        return is_array($json) ? $json : null;
    }
}
