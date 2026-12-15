<?php

namespace App\Http\Resources;

use App\Models\Membresia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un comedor en "Mis comedores" (esquema "ComedorResumen"), armado a partir
 * de la MEMBRESÍA de la persona, porque los roles dependen del comedor.
 *
 * @mixin Membresia
 */
class ComedorResumenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->comedor->id,
            'nombre' => $this->comedor->nombre,
            'mis_roles' => $this->codigosDeRol(),
            // La bandeja de avisos llega en la Etapa 6; hasta entonces, 0.
            'avisos_sin_leer' => 0,
        ];
    }
}
