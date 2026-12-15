<?php

namespace App\Http\Resources;

use App\Models\UnidadMedida;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Unidad de medida (esquema "UnidadMedida").
 *
 * @mixin UnidadMedida
 */
class UnidadMedidaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'entera' => $this->entera,
        ];
    }
}
