<?php

namespace App\Http\Resources;

use App\Models\Receta;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Receta con sus ingredientes (esquema "Receta" del contrato). Cada
 * ingrediente trae el nombre y la unidad del producto para que la app no
 * tenga que pedirlos aparte.
 *
 * @mixin Receta
 */
class RecetaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'porciones_base' => $this->porciones_base,
            'activo' => $this->activo,
            'ingredientes' => $this->ingredientes->map(fn ($i) => [
                'producto_id' => $i->producto_id,
                'producto' => $i->producto->nombre,
                'marca' => $i->producto->marca,
                'unidad' => $i->producto->unidad->codigo,
                'cantidad' => $i->cantidad,
            ])->values(),
        ];
    }
}
