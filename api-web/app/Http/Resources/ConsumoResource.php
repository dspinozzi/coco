<?php

namespace App\Http\Resources;

use App\Models\Consumo;
use App\Soporte\Cantidad;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Lo que registró la cocina al confirmar (esquema "Consumo" del contrato).
 * "descontada" es lo que salió del stock; "sin_stock", lo que se usó pero
 * no figuraba (CU-04 E1).
 *
 * @mixin Consumo
 */
class ConsumoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'menu_id' => $this->menu_programado_id,
            'porciones_reales' => $this->porciones_reales,
            'motivo' => $this->motivo,
            'confirmado_por' => $this->usuario->nombre.' '.$this->usuario->apellido,
            'confirmado_at' => $this->confirmado_at->toIso8601String(),
            'lineas' => $this->detalles->map(fn ($d) => [
                'producto_id' => $d->producto_id,
                'producto' => $d->producto->nombre,
                // Reemplazo ("Carne en lugar de Pollo") o agregado: la receta no lo pedía (teórica null).
                'reemplaza_producto_id' => $d->reemplaza_producto_id,
                'reemplaza' => $d->reemplaza?->nombre,
                'agregado' => $d->esExtra() && $d->reemplaza_producto_id === null,
                'unidad' => $d->producto->unidad->codigo,
                'cantidad_teorica' => $d->cantidad_teorica,
                'cantidad_real' => $d->cantidad_real,
                'cantidad_descontada' => Cantidad::aTexto(Cantidad::aMilesimas($d->cantidad_real) - Cantidad::aMilesimas($d->cantidad_sin_stock)),
                'cantidad_sin_stock' => $d->cantidad_sin_stock,
            ])->values(),
            // Si se pidió "guardar como receta nueva" (solo en la respuesta de la confirmación).
            'receta_nueva' => $this->relationLoaded('recetaNueva') && $this->recetaNueva
                ? ['id' => $this->recetaNueva->id, 'nombre' => $this->recetaNueva->nombre] : null,
            // Los avisos se generan después de grabar (ver ServicioAvisos); acá no se listan.
            'avisos_generados' => [],
        ];
    }
}
