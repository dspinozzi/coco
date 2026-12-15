<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Colaborador del comedor (esquema "Miembro"). @mixin \App\Models\Membresia */
class MiembroResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'membresia_id' => $this->id,
            'usuario' => new UsuarioResource($this->usuario),
            'roles' => $this->codigosDeRol(),
            'es_propietario' => $this->comedor->esPropietario($this->usuario),
        ];
    }
}
