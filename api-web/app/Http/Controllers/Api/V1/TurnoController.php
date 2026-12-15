<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\TurnoRequest;
use App\Http\Resources\TurnoResource;
use App\Models\Comedor;
use App\Models\Turno;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Turnos de comida del comedor (CU-17). Todos los miembros los ven (la app
 * los necesita para el menú del día); solo ADMIN los crea o modifica.
 * Los turnos no se borran: se desactivan, porque hay menús que los usan.
 */
class TurnoController extends Controller
{
    public function index(Comedor $comedor): JsonResponse
    {
        return response()->json(['data' => TurnoResource::collection($comedor->turnos)]);
    }

    public function store(TurnoRequest $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::ConfigurarComedor->value, $comedor);
        $turno = $comedor->turnos()->create($request->validated());

        return (new TurnoResource($turno->refresh()))->response()->setStatusCode(201);
    }

    public function update(TurnoRequest $request, Comedor $comedor, Turno $turno): TurnoResource
    {
        Gate::authorize(Permiso::ConfigurarComedor->value, $comedor);
        $turno->update($request->validated());

        return new TurnoResource($turno);
    }
}
