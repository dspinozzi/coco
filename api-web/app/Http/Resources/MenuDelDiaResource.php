<?php

namespace App\Http\Resources;

use App\Autorizacion\Permiso;
use App\Enums\EstadoMenu;
use App\Models\MenuProgramado;
use App\Servicios\ServicioCocina;
use App\Soporte\Cantidad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Un menú visto desde la cocina (esquema "MenuDelDia", CU-03): lo del
 * calendario más los ingredientes escalados a las porciones previstas, el
 * stock y el semáforo de cada uno. Si ya se confirmó, trae el consumo.
 *
 * "se_puede_confirmar" lo calcula el servidor con los permisos de la
 * persona, el estado y la fecha: la app solo muestra u oculta botones.
 *
 * @mixin MenuProgramado
 */
class MenuDelDiaResource extends MenuResumenResource
{
    /**
     * Porciones para escalar los ingredientes. Por defecto, las previstas;
     * la pantalla de confirmación pide otras cuando la persona cambia las
     * porciones cocinadas (CU-04 paso 3), así la cuenta la hace el servidor.
     */
    public ?int $porciones = null;

    public function conPorciones(?int $porciones): static
    {
        $this->porciones = $porciones;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $cocina = app(ServicioCocina::class);
        $motivo = $cocina->motivoParaNoConfirmar($this->resource,
            Gate::allows(Permiso::ConfirmarMenus->value, $this->comedor),
            Gate::allows(Permiso::ConfirmarMenusViejos->value, $this->comedor));

        $ingredientes = [];
        if ($this->estado === EstadoMenu::Programado) {
            foreach ($cocina->ingredientesEscalados($this->receta, $this->porciones ?? $this->porciones_estimadas) as $id => $linea) {
                $ingredientes[] = [
                    'producto_id' => $id,
                    'producto' => $linea['producto']->nombre,
                    'marca' => $linea['producto']->marca,
                    'unidad' => $linea['producto']->unidad->codigo,
                    'unidad_entera' => $linea['producto']->unidad->entera,
                    'cantidad_receta' => Cantidad::aTexto(Cantidad::aMilesimas(
                        $this->receta->ingredientes->firstWhere('producto_id', $id)->cantidad)),
                    'cantidad_teorica' => Cantidad::aTexto($linea['teorica']),
                    'stock_actual' => Cantidad::aTexto($linea['stock']),
                    'semaforo' => $linea['semaforo'],
                    'por_vencer' => $linea['producto']->porVencer(),
                ];
            }
        }

        return parent::toArray($request) + [
            'porciones_base' => $this->receta->porciones_base,
            'porciones_calculadas' => $this->porciones ?? $this->porciones_estimadas,
            'receta_original' => $this->recetaOriginal?->nombre,
            'motivo_cambio' => $this->motivo_cambio,
            'motivo_no_realizado' => $this->motivo_no_realizado,
            'se_puede_confirmar' => $motivo === null,
            'motivo_no_confirmable' => $motivo,
            'ingredientes' => $ingredientes,
            'consumo' => $this->estado === EstadoMenu::Confirmado && $this->consumo
                ? new ConsumoResource($this->consumo) : null,
        ];
    }
}
