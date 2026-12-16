<?php

namespace App\Http\Resources;

use App\Models\MenuProgramado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un menú en el calendario (esquema "MenuResumen" del contrato, CU-22).
 *
 * @mixin MenuProgramado
 */
class MenuResumenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fecha' => $this->fecha->toDateString(),
            'turno_id' => $this->turno_id,
            'turno' => $this->turno->nombre,
            'receta_id' => $this->receta_id,
            'receta' => $this->receta->nombre,
            'porciones_estimadas' => $this->porciones_estimadas,
            'estado' => $this->estado->value,
            'sin_confirmar' => $this->sinConfirmar(),
            'cambiado' => $this->cambiado(),
            'no_planificado' => $this->no_planificado,
            'programacion_id' => $this->programacion_id,
        ];
    }
}
