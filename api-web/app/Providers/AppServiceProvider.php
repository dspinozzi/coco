<?php

namespace App\Providers;

use App\Autorizacion\Permiso;
use App\Models\Comedor;
use App\Models\Usuario;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

/**
 * Configuración general que corre al arrancar la aplicación.
 * Acá se registran las reglas transversales de seguridad de la Etapa 3.
 */
class AppServiceProvider extends ServiceProvider
{
    /** Un token de la app vence si no se usa en 7 días (SEG-04, decisión del 15/12). */
    public const DIAS_DE_VIDA_DEL_TOKEN = 7;

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Las respuestas de un solo objeto salen "planas" (sin envolver en
        // "data"), como dice el contrato openapi-v1.yaml; las listas sí van
        // dentro de "data" y eso lo arma cada controlador.
        JsonResource::withoutWrapping();

        $this->registrarPermisos();
        $this->configurarContrasenas();
        $this->configurarLimitesDeIntentos();
        $this->configurarVencimientoDeTokens();
    }

    /**
     * Un "Gate" por cada acción de la matriz de permisos (app/Autorizacion/Permiso.php).
     * Cada Gate recibe la persona y el comedor y responde sí o no.
     */
    private function registrarPermisos(): void
    {
        foreach (Permiso::cases() as $permiso) {
            Gate::define(
                $permiso->value,
                fn (Usuario $usuario, Comedor $comedor) => $usuario->tieneAlgunRol($comedor, $permiso->roles()),
            );
        }
    }

    /**
     * Reglas de contraseña de RN-14 / SEG-01: 8 caracteres o más, mayúscula,
     * minúscula, número y símbolo, y que no aparezca en filtraciones
     * conocidas. uncompromised() consulta Have I Been Pwned enviando solo los
     * 5 primeros caracteres del hash SHA-1, nunca la contraseña.
     */
    private function configurarContrasenas(): void
    {
        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers()->symbols()->uncompromised());
    }

    /**
     * Límites por IP (SEG-03, SEG-08). Complementan el bloqueo de la cuenta:
     * frenan a quien prueba muchas cuentas o muchos códigos desde una misma
     * máquina. Superado el límite, Laravel responde 429.
     */
    private function configurarLimitesDeIntentos(): void
    {
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('codigos', fn (Request $request) => Limit::perMinute(5)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('correos', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));
    }

    /**
     * Sanctum trae un vencimiento "absoluto" (desde que se creó el token).
     * CoCo necesita otro: vence si NO SE USA durante 7 días. Por eso se le
     * pasa una función que mira la última vez que se usó. Además, el token de
     * una cuenta desactivada deja de valer.
     */
    private function configurarVencimientoDeTokens(): void
    {
        Sanctum::authenticateAccessTokensUsing(function (PersonalAccessToken $token, bool $esValido): bool {
            $ultimoUso = $token->last_used_at ?? $token->created_at;

            return $esValido
                && $ultimoUso->greaterThan(now()->subDays(self::DIAS_DE_VIDA_DEL_TOKEN))
                && $token->tokenable?->activo === true;
        });
    }
}
