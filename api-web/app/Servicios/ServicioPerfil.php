<?php

namespace App\Servicios;

use App\Models\Usuario;
use Illuminate\Support\Str;

/**
 * Datos personales de la cuenta (CU-25). Lo usan la API y la web.
 */
class ServicioPerfil
{
    /**
     * Actualiza nombre, apellido, celular o email. Si el email cambia, la
     * cuenta vuelve a "sin verificar" y se manda el mail al email nuevo: así
     * nadie puede poner un email ajeno y recibir avisos o recuperar la
     * contraseña con él.
     */
    public function actualizar(Usuario $usuario, array $datos): Usuario
    {
        $usuario->fill($datos);
        $cambioEmail = $usuario->isDirty('email');

        if ($cambioEmail) {
            $usuario->email_verificado_at = null;
        }
        $usuario->save();

        if ($cambioEmail) {
            $usuario->sendEmailVerificationNotification();
        }

        return $usuario;
    }

    /**
     * Guarda la contraseña nueva (el modelo la convierte en hash solo, por el
     * cast "hashed") y renueva el "recordarme" de la web, que deja de valer.
     */
    public function cambiarContrasena(Usuario $usuario, string $nueva): void
    {
        $usuario->forceFill([
            'password' => $nueva,
            'remember_token' => Str::random(60),
        ])->save();
    }
}
