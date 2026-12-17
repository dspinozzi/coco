<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmacionRequest;
use App\Http\Resources\ConsumoResource;
use App\Http\Resources\MenuDelDiaResource;
use App\Http\Resources\MenuResumenResource;
use App\Models\Comedor;
use App\Models\MenuProgramado;
use App\Servicios\ServicioCocina;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * La cocina en la API (CU-03 y CU-04): menú del día, detalle de un menú,
 * confirmar, cambiar la receta, "no se cocinó" y cocinar sin programar.
 * Confirman COCINA, MENU y ADMIN; los menús de más de 7 días, solo ADMIN.
 */
class CocinaController extends Controller
{
    public function __construct(private ServicioCocina $cocina) {}

    /** GET /comedores/{c}/menu-del-dia?fecha= (por defecto, hoy en Buenos Aires). */
    public function menuDelDia(Request $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::VerMenus->value, $comedor);
        $fecha = $request->validate(['fecha' => ['nullable', 'date_format:Y-m-d']])['fecha'] ?? null;
        $fecha = $fecha ? Carbon::parse($fecha) : today();

        return response()->json([
            'fecha' => $fecha->toDateString(),
            'data' => MenuDelDiaResource::collection($this->cocina->menusDelDia($comedor, $fecha)),
        ]);
    }

    /**
     * GET /comedores/{c}/menus/{menu}?porciones=: detalle, con el consumo si
     * está confirmado. Con "porciones", las cantidades se escalan a ese
     * número (la app lo usa al cambiar las porciones cocinadas).
     */
    public function show(Request $request, Comedor $comedor, MenuProgramado $menu): MenuDelDiaResource
    {
        Gate::authorize(Permiso::VerMenus->value, $comedor);
        $porciones = $request->validate(['porciones' => ['nullable', 'integer', 'min:1', 'max:5000']])['porciones'] ?? null;

        return (new MenuDelDiaResource($menu->load(['turno', 'receta.ingredientes.producto.unidad', 'recetaOriginal',
            'consumo.detalles.producto.unidad', 'consumo.detalles.reemplaza', 'consumo.usuario'])))->conPorciones($porciones ? (int) $porciones : null);
    }

    /**
     * POST /comedores/{c}/menus/{menu}/confirmacion
     * 201 si se grabó ahora; 200 si era un reintento con la misma clave (RN-07).
     */
    public function confirmar(ConfirmacionRequest $request, Comedor $comedor, MenuProgramado $menu): JsonResponse
    {
        Gate::authorize(Permiso::ConfirmarMenus->value, $comedor);
        [$consumo, $nuevo] = $this->cocina->confirmar($menu, $request->user(), $request->validated(),
            Gate::allows(Permiso::ConfirmarMenusViejos->value, $comedor));

        return (new ConsumoResource($consumo))->response()->setStatusCode($nuevo ? 201 : 200);
    }

    /** POST /comedores/{c}/menus/{menu}/cambio-receta (CU-04 FA2). */
    public function cambiarReceta(Request $request, Comedor $comedor, MenuProgramado $menu): MenuDelDiaResource
    {
        Gate::authorize(Permiso::ConfirmarMenus->value, $comedor);
        $datos = $request->validate([
            'receta_id' => ['required', 'integer'],
            'motivo' => ['required', 'string', 'max:255'],
        ]);
        $menu = $this->cocina->cambiarReceta($menu, $request->user(), (int) $datos['receta_id'], $datos['motivo']);

        return $this->show($request, $comedor, $menu->refresh());
    }

    /** POST /comedores/{c}/menus/{menu}/no-realizado (CU-04 FA4). */
    public function noRealizado(Request $request, Comedor $comedor, MenuProgramado $menu): MenuResumenResource
    {
        Gate::authorize(Permiso::ConfirmarMenus->value, $comedor);
        $motivo = $request->validate(['motivo' => ['required', 'string', 'max:255']])['motivo'];
        $menu = $this->cocina->marcarNoRealizado($menu, $request->user(), $motivo,
            Gate::allows(Permiso::ConfirmarMenusViejos->value, $comedor));

        return new MenuResumenResource($menu->load(['turno', 'receta']));
    }

    /** POST /comedores/{c}/menus: cocinar sin menú programado (CU-04 FA3). */
    public function store(Request $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::ConfirmarMenus->value, $comedor);
        $datos = $request->validate([
            'receta_id' => ['required', 'integer'],
            'turno_id' => ['required', 'integer'],
            'porciones' => ['required', 'integer', 'min:1', 'max:5000'],
        ]);
        $menu = $this->cocina->cocinarSinProgramar($comedor, (int) $datos['receta_id'], (int) $datos['turno_id'], (int) $datos['porciones']);

        return $this->show($request, $comedor, $menu)->response()->setStatusCode(201);
    }
}
