<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Resources\MenuResumenResource;
use App\Models\Comedor;
use App\Models\MenuProgramado;
use App\Servicios\ServicioProgramacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Menús ya generados: calendario (CU-22) y modificar un día (CU-02 FA2).
 * El menú del día y la confirmación (CU-03, CU-04) llegan en la entrega 2.
 */
class MenuController extends Controller
{
    /** Máximo de días por consulta: un mes y algo, lo que muestra un calendario. */
    public const MAX_DIAS = 62;

    public function __construct(private ServicioProgramacion $programacion) {}

    /** GET /comedores/{c}/menus?desde=&hasta=&turno= */
    public function index(Request $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::VerMenus->value, $comedor);
        $filtros = $request->validate([
            'desde' => ['required', 'date_format:Y-m-d'],
            'hasta' => ['required', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'turno' => ['nullable', 'integer'],
        ]);
        abort_if(Carbon::parse($filtros['desde'])->diffInDays(Carbon::parse($filtros['hasta'])) > self::MAX_DIAS, 422,
            'Pedí como mucho '.self::MAX_DIAS.' días.');

        $menus = $comedor->menus()->vigentes()
            ->with(['turno', 'receta'])
            ->whereBetween('fecha', [$filtros['desde'], $filtros['hasta']])
            ->when($filtros['turno'] ?? null, fn ($q, $t) => $q->where('turno_id', $t))
            ->orderBy('fecha')->get()
            ->sortBy(fn ($m) => [$m->fecha->toDateString(), $m->turno->orden])->values();

        return response()->json(['data' => MenuResumenResource::collection($menus)]);
    }

    /** PATCH /comedores/{c}/menus/{menu}: cambiar receta o porciones (CU-02 FA2). */
    public function update(Request $request, Comedor $comedor, MenuProgramado $menu): MenuResumenResource
    {
        Gate::authorize(Permiso::ProgramarMenus->value, $comedor);
        $datos = $request->validate([
            'receta_id' => ['sometimes', 'integer'],
            'porciones_estimadas' => ['sometimes', 'integer', 'min:1', 'max:5000'],
        ]);

        return new MenuResumenResource($this->programacion->modificarMenu($menu, $datos)->load(['turno', 'receta']));
    }
}
