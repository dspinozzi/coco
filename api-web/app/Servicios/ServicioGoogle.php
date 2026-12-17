<?php

namespace App\Servicios;

use App\Excepciones\ErrorDeNegocio;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Verifica el "ID token" que entrega Google al ingresar con Google (CU-31,
 * interfaz I-5 de 07-interfaces.md).
 *
 * ¿Qué es un ID token?
 *   Es un JWT: tres partes separadas por puntos (encabezado, datos y firma).
 *   Los datos dicen quién es la persona (sub = identificador fijo de su
 *   cuenta de Google, email, nombre) y para qué aplicación se emitió (aud).
 *   Google lo firma con una clave privada; nosotros lo comprobamos con las
 *   claves públicas que Google publica en GOOGLE_CERTS.
 *
 * ¿Por qué se verifica en el servidor y no en el celular?
 *   Porque cualquiera puede mandarle a la API un texto que "parezca" un
 *   token. Solo el servidor decide quién entra (las reglas viven en Laravel,
 *   CLAUDE.md). La app y la web solo pasan el token tal cual lo recibieron.
 *
 * Controles (en este orden):
 *   1. Firma válida con una clave de Google y token no vencido (lo hace la
 *      librería firebase/php-jwt; acepta 60 s de diferencia de reloj).
 *   2. "iss" es Google.
 *   3. "aud" es NUESTRO client ID (si no, sería un token emitido para otra
 *      aplicación que alguien intenta reutilizar acá).
 *   4. Google confirma que el email está verificado.
 */
class ServicioGoogle
{
    /** Dirección donde Google publica sus claves públicas en formato JWK. */
    public const GOOGLE_CERTS = 'https://www.googleapis.com/oauth2/v3/certs';

    /** Emisores válidos según la documentación de Google. */
    private const EMISORES = ['accounts.google.com', 'https://accounts.google.com'];

    /** ¿Hay un client ID configurado? Sin él no se muestra el botón. */
    public static function estaConfigurado(): bool
    {
        return filled(config('services.google.client_id'));
    }

    /**
     * Devuelve los datos de la persona si el token es válido.
     *
     * @return array{sub: string, email: string, nombre: string, apellido: string}
     *
     * @throws ErrorDeNegocio si el token no es válido (CU-31 E2)
     */
    public function verificar(string $idToken): array
    {
        if (! self::estaConfigurado()) {
            throw new ErrorDeNegocio('google_no_configurado', 'El ingreso con Google no está configurado en este servidor.', 503);
        }

        try {
            JWT::$leeway = 60; // tolera relojes un poco atrasados o adelantados
            $datos = (array) JWT::decode($idToken, $this->clavesDeGoogle());
        } catch (Throwable $e) {
            // Puede ser firma inválida, token vencido, texto mal formado o que
            // no se pudieron bajar las claves. A la persona le da igual cuál:
            // se guarda el detalle en el log para quien lo tenga que revisar.
            Log::warning('ID token de Google rechazado', ['error' => $e->getMessage()]);
            // Por si el problema es que Google rotó sus claves: la próxima
            // vez se bajan de nuevo.
            Cache::forget('google_jwks');
            throw $this->tokenInvalido();
        }

        $clientesValidos = array_filter([config('services.google.client_id')]);
        $emailVerificado = ($datos['email_verified'] ?? false) === true || ($datos['email_verified'] ?? null) === 'true';

        if (! in_array($datos['iss'] ?? null, self::EMISORES, true)
            || ! in_array($datos['aud'] ?? null, $clientesValidos, true)
            || empty($datos['sub']) || empty($datos['email']) || ! $emailVerificado) {
            Log::warning('ID token de Google con datos no aceptados', [
                'iss' => $datos['iss'] ?? null, 'aud' => $datos['aud'] ?? null, 'email_verified' => $datos['email_verified'] ?? null,
            ]);
            throw $this->tokenInvalido();
        }

        // Google no siempre manda nombre y apellido por separado (cuentas de
        // empresa, nombres de una sola palabra). Se usa lo que haya; la
        // persona lo puede corregir después en "Mi perfil".
        $nombre = trim((string) ($datos['given_name'] ?? $datos['name'] ?? ''));
        $apellido = trim((string) ($datos['family_name'] ?? ''));

        return [
            'sub' => (string) $datos['sub'],
            'email' => mb_strtolower(trim((string) $datos['email'])),
            'nombre' => mb_substr($nombre !== '' ? $nombre : strstr((string) $datos['email'], '@', true), 0, 80),
            'apellido' => mb_substr($apellido !== '' ? $apellido : '-', 0, 80),
        ];
    }

    /**
     * Claves públicas de Google, guardadas en caché una hora.
     *
     * Google las rota cada tanto. Bajarlas en cada ingreso sería lento, y
     * guardarlas para siempre haría fallar los tokens firmados con una clave
     * nueva. Una hora es lo que Google sugiere en su encabezado Cache-Control.
     *
     * @return array<string, Key>
     */
    private function clavesDeGoogle(): array
    {
        $jwks = Cache::remember('google_jwks', now()->addHour(), function () {
            return Http::timeout(5)->get(self::GOOGLE_CERTS)->throw()->json();
        });

        return JWK::parseKeySet($jwks, 'RS256');
    }

    private function tokenInvalido(): ErrorDeNegocio
    {
        return new ErrorDeNegocio('google_invalido', 'No pudimos verificar tu cuenta de Google. Probá de nuevo.', 401);
    }
}
