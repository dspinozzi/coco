<?php

namespace App\Http\Resources;

use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Producto con su saldo y su semáforo (esquema "Producto" del contrato).
 * Las cantidades salen como texto ("7.200") para no perder precisión.
 *
 * @mixin Producto
 */
class ProductoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'marca' => $this->marca,
            'categoria' => ['id' => $this->categoria->id, 'nombre' => $this->categoria->nombre],
            'unidad' => new UnidadMedidaResource($this->unidad),
            'codigo_barras' => $this->codigo_barras,
            'stock_actual' => $this->stock_actual,
            'stock_minimo' => $this->stock_minimo,
            'fecha_vencimiento' => $this->fecha_vencimiento?->toDateString(),
            'indicador' => $this->indicador(),
            'por_vencer' => $this->porVencer(),
            'activo' => $this->activo,
        ];
    }
}
