<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Turno de comida (esquema "Turno"). @mixin \App\Models\Turno */
class TurnoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'hora' => $this->horaCorta(),
            'modalidad' => $this->modalidad->value,
            'orden' => $this->orden,
            'activo' => $this->activo,
        ];
    }
}
