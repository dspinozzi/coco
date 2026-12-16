<?php

namespace App\Http\Resources;

use App\Models\Membresia;
use App\Servicios\ServicioAvisos;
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
            // Número de la campana en la lista de comedores (CU-23).
            'avisos_sin_leer' => app(ServicioAvisos::class)->noLeidos($this->comedor, $this->usuario),
        ];
    }
}
