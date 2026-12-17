<?php

namespace App\Http\Resources;

use App\Models\MovimientoStock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una línea del historial de stock (esquema "Movimiento").
 *
 * "menu" y "receta" quedan en null hasta la Etapa 5: ahí un consumo va a
 * apuntar, por consumo_detalle_id, al menú confirmado y a su receta.
 *
 * @mixin MovimientoStock
 */
class MovimientoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo->value,
            'cantidad' => $this->cantidad,
            'saldo_resultante' => $this->saldo_resultante,
            'fecha_vencimiento' => $this->fecha_vencimiento?->toDateString(),
            'marca' => $this->marca, // solo en ingresos, si se cargó
            'usuario' => $this->usuario->nombreCompleto(),
            'observacion' => $this->observacion,
            'menu' => null,
            'receta' => null,
            'fecha_hora' => $this->created_at->toIso8601String(),
        ];
    }
}
