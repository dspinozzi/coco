<?php

namespace App\Http\Resources;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Cómo se muestra un usuario en la API (esquema "Usuario" del contrato
 * openapi-v1.yaml). Un "Resource" elige qué campos salen: nunca la
 * contraseña, los intentos fallidos ni otros datos internos.
 *
 * @mixin Usuario
 */
class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'apellido' => $this->apellido,
            'email' => $this->email,
            'celular' => $this->celular,
        ];
    }
}
