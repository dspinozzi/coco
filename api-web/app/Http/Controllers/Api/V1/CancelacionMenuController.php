<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelacionRequest;
use App\Models\Comedor;
use App\Servicios\ServicioProgramacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Quitar menús de uno o varios días y deshacerlo (CU-02 FA3 y FA5, RN-13).
 * Solo MENU y ADMIN. Nunca se borra una fila: el menú pasa a "cancelado".
 */
class CancelacionMenuController extends Controller
{
    public function __construct(private ServicioProgramacion $programacion) {}

    /** POST /comedores/{c}/cancelaciones-menus/vista-previa */
    public function vistaPrevia(CancelacionRequest $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::ProgramarMenus->value, $comedor);
        $menu = $comedor->menus()->findOrFail($request->validated('menu_id'));

        return response()->json($this->programacion->vistaPrevia($menu, $request->validated('alcance')));
    }

    /** POST /comedores/{c}/cancelaciones-menus */
    public function store(CancelacionRequest $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::ProgramarMenus->value, $comedor);
        $menu = $comedor->menus()->findOrFail($request->validated('menu_id'));

        return response()->json($this->programacion->cancelar($menu, $request->user(),
            $request->validated('alcance'), (int) $request->validated('cantidad_confirmada')), 201);
    }

    /** DELETE /comedores/{c}/cancelaciones-menus/{lote}: "Deshacer". */
    public function destroy(Comedor $comedor, string $lote): JsonResponse
    {
        Gate::authorize(Permiso::ProgramarMenus->value, $comedor);

        return response()->json($this->programacion->deshacer($comedor, $lote));
    }
}
