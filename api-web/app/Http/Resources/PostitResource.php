<?php

namespace App\Http\Resources;

use App\Autorizacion\Permiso;
use App\Models\Postit;
use App\Servicios\ServicioPostits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * Post-it del tablero (esquema "Postit" del contrato OpenAPI).
 * "puedo_archivar" le dice a la app si mostrar "Sacar del tablero".
 *
 * @mixin Postit
 */
class PostitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $esAdmin = Gate::allows(Permiso::ArchivarPostitAjeno->value, $this->comedor);

        return [
            'id' => $this->id,
            'texto' => $this->texto,
            'color' => $this->color->value,
            'autor' => $this->autor->nombreCompleto(),
            'rol_destino' => $this->rolDestino?->codigo->value,
            'rol_destino_nombre' => $this->rolDestino?->codigo->nombre(),
            'vence_el' => $this->vence_el?->toDateString(),
            'puedo_archivar' => app(ServicioPostits::class)->puedeArchivar($this->resource, $request->user(), $esAdmin),
            'fecha_hora' => $this->created_at->toIso8601String(),
        ];
    }
}
