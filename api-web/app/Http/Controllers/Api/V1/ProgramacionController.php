<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProgramacionRequest;
use App\Models\Comedor;
use App\Servicios\ServicioProgramacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Programar menús (CU-02): primero la simulación (vista previa, no guarda
 * nada) y después el guardado. Solo MENU y ADMIN.
 */
class ProgramacionController extends Controller
{
    public function __construct(private ServicioProgramacion $programacion) {}

    /** POST /comedores/{c}/programaciones/simulacion */
    public function simulacion(ProgramacionRequest $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::ProgramarMenus->value, $comedor);

        return response()->json($this->programacion->simular($comedor, $request->validated()));
    }

    /** POST /comedores/{c}/programaciones (409 si hay choques sin decidir). */
    public function store(ProgramacionRequest $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::ProgramarMenus->value, $comedor);
        $resultado = $this->programacion->programar($comedor, $request->user(),
            $request->validated(), $request->validated('si_hay_choque'));

        return response()->json($resultado, 201);
    }
}
