<?php

namespace App\Http\Resources;

use App\Models\ProductoCodigo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un código de barras de un producto: una marca o presentación (esquema
 * "ProductoCodigo" del contrato).
 *
 * @mixin ProductoCodigo
 */
class ProductoCodigoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo_barras' => $this->codigo_barras,
            'marca' => $this->marca,
            'descripcion' => $this->descripcion,
        ];
    }
}
