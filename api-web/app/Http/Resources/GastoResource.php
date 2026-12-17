<?php

namespace App\Http\Resources;

use App\Autorizacion\Permiso;
use App\Models\Gasto;
use App\Servicios\ServicioGastos;
use App\Soporte\Dinero;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * Gasto o donación en dinero (esquema "Gasto").
 * "editable" le dice a la app si mostrar Corregir/Borrar (S-20); el
 * servidor igual lo vuelve a controlar.
 *
 * @mixin Gasto
 */
class GastoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $esAdmin = Gate::allows(Permiso::CorregirGastosAjenos->value, $this->comedor);

        return [
            'id' => $this->id,
            'tipo' => $this->tipo->value,
            'categoria_id' => $this->categoria_gasto_id,
            'categoria' => $this->categoria?->nombre,
            'fecha' => $this->fecha->toDateString(),
            // Siempre "18500.50" (SQLite podría devolver 18500.5 como número).
            'monto' => Dinero::aTexto(Dinero::aCentavos((string) $this->monto)),
            'donante' => $this->donante,
            'descripcion' => $this->descripcion,
            'tiene_comprobante' => $this->foto_comprobante !== null,
            'registrado_por' => $this->autor->nombreCompleto(),
            'editable' => app(ServicioGastos::class)->esEditable($this->resource, $request->user(), $esAdmin),
        ];
    }
}
