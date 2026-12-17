<?php

namespace App\Http\Resources;

use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Producto con su saldo y su semáforo (esquema "Producto" del contrato).
 * Es genérico: las marcas vienen en "codigos" (una por código de barras).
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
            'categoria' => ['id' => $this->categoria->id, 'nombre' => $this->categoria->nombre],
            'unidad' => new UnidadMedidaResource($this->unidad),
            'codigos' => ProductoCodigoResource::collection($this->codigos),
            // "Gallo, Molinos": para mostrar debajo del nombre sin recorrer los códigos.
            'marcas' => $this->marcas() ?: null,
            'stock_actual' => $this->stock_actual,
            'stock_minimo' => $this->stock_minimo,
            'fecha_vencimiento' => $this->fecha_vencimiento?->toDateString(),
            'indicador' => $this->indicador(),
            'por_vencer' => $this->porVencer(),
            'activo' => $this->activo,
        ];
    }
}
