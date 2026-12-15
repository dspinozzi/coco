<?php

namespace App\Servicios;

use App\Excepciones\ErrorDeNegocio;
use App\Models\Usuario;
use App\Notifications\CuentaBloqueada;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Reglas de ingreso (CU-10) compartidas por la web y la API.
 *
 * La web inicia una sesión con cookie y la app recibe un token, pero la
 * verificación de la contraseña, el contador de intentos y el bloqueo son
 * los mismos. Por eso viven acá y no en cada controlador (diagrama de
 * clases, capa de servicios).
 */
class ServicioAcceso
{
    /**
     * Verifica email y contraseña y devuelve el usuario si puede entrar.
     *
     * Orden de los controles (CU-10 y decisión de David del 15/12):
     *   1. Si el email no existe → "Email o contraseña incorrectos" (no se
     *      dice cuál falló, para no revelar qué emails existen; SEG-05).
     *   2. Si la cuenta está bloqueada → 423, aunque la contraseña sea
     *      correcta: hay que desbloquearla con el link del mail.
     *   3. Si la contraseña es incorrecta → suma un intento; al 5.º se
     *      bloquea la cuenta y se manda el mail de desbloqueo.
     *   4. Si es correcta → el contador vuelve a 0 y recién ahí se revisa
     *      que el email esté verificado y la cuenta activa.
     *
     * @throws ErrorDeNegocio
     */
    public function verificarCredenciales(string $email, string $password): Usuario
    {
        $usuario = Usuario::where('email', mb_strtolower(trim($email)))->first();

        if ($usuario === null || $usuario->password === null) {
            // Igual se calcula un hash para tardar lo mismo que con un email
            // existente: así no se puede adivinar qué emails existen midiendo
            // el tiempo de respuesta.
            Hash::check($password, '$2y$04$abcdefghijklmnopqrstuuVxV5Y1Oq3nqUGsWm1Ry5dVYzyGs7hS2');
            throw $this->credencialesIncorrectas();
        }

        if ($usuario->estaBloqueado()) {
            throw $this->cuentaBloqueada();
        }

        if (! Hash::check($password, $usuario->password)) {
            $this->registrarIntentoFallido($usuario);
            // registrarIntentoFallido pudo haberla bloqueado recién.
            throw $usuario->estaBloqueado() ? $this->cuentaBloqueada() : $this->credencialesIncorrectas();
        }

        if ($usuario->intentos_fallidos > 0) {
            $usuario->reiniciarIntentos();
        }

        if (! $usuario->activo) {
            throw new ErrorDeNegocio('cuenta_desactivada', 'Esta cuenta está desactivada.', 403);
        }
        if (! $usuario->hasVerifiedEmail()) {
            throw new ErrorDeNegocio('email_sin_verificar', 'Todavía no activaste la cuenta. Revisá tu mail o pedí que te lo reenviemos.', 403, 'email');
        }

        return $usuario;
    }

    /**
     * Suma un intento fallido. El incremento se hace en la base
     * ("intentos_fallidos = intentos_fallidos + 1") y con la fila bloqueada,
     * para que dos intentos simultáneos no cuenten uno solo.
     */
    private function registrarIntentoFallido(Usuario $usuario): void
    {
        $seBloqueo = DB::transaction(function () use ($usuario) {
            $fila = Usuario::whereKey($usuario->id)->lockForUpdate()->first();
            $fila->intentos_fallidos++;
            $bloquear = $fila->intentos_fallidos >= Usuario::MAXIMO_INTENTOS && $fila->bloqueado_at === null;
            if ($bloquear) {
                $fila->bloqueado_at = now();
            }
            $fila->save();

            return $bloquear;
        });

        $usuario->refresh();

        if ($seBloqueo) {
            $usuario->notify(new CuentaBloqueada);
        }
    }

    private function credencialesIncorrectas(): ErrorDeNegocio
    {
        return new ErrorDeNegocio('credenciales_incorrectas', 'Email o contraseña incorrectos.', 401, 'email');
    }

    private function cuentaBloqueada(): ErrorDeNegocio
    {
        return new ErrorDeNegocio(
            'cuenta_bloqueada',
            'Tu cuenta está bloqueada por seguridad. Te mandamos un mail para desbloquearla.',
            423,
            'email',
        );
    }
}
