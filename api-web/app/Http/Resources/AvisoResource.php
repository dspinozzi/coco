<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un aviso de la bandeja (CU-23), tal como lo ve una persona: "leido" sale
 * de SU fila en notificacion_destinatarios (la consulta de la bandeja trae
 * leida_at con un join, ver ServicioAvisos::bandeja).
 */
class AvisoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo->value,
            'titulo' => $this->titulo,
            'mensaje' => $this->mensaje,
            'producto_id' => $this->producto_id,
            'menu_id' => $this->menu_programado_id,
            // La fecha del menú le sirve a la app para abrir ese día en "Hoy" sin otro pedido.
            'menu_fecha' => $this->menu_programado_id ? $this->menu?->fecha?->toDateString() : null,
            'autor' => $this->autor?->nombreCompleto(), // null = el sistema
            'leido' => $this->leida_at !== null,
            'cerrado' => $this->cerrada_at !== null,
            'fecha_hora' => $this->fechaHora()->toIso8601String(),
        ];
    }
}
