<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Rol del catálogo fijo (esquema "Rol"). @mixin \App\Models\Rol */
class RolResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'codigo' => $this->codigo->value,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
        ];
    }
}
