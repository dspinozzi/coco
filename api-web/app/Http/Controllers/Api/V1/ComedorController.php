<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\ComedorRequest;
use App\Http\Resources\ComedorResource;
use App\Http\Resources\ComedorResumenResource;
use App\Models\Comedor;
use App\Servicios\ServicioComedores;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Mis comedores (CU-13), crear (CU-12) y configurar (CU-17). */
class ComedorController extends Controller
{
    public function __construct(private ServicioComedores $comedores) {}

    /** GET /comedores – solo los comedores donde la persona es miembro activo. */
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => ComedorResumenResource::collection($request->user()->membresiasActivas()),
        ]);
    }

    /** POST /comedores – cualquiera con cuenta puede crear su comedor. */
    public function store(ComedorRequest $request): JsonResponse
    {
        $comedor = $this->comedores->crear($request->user(), $request->validated());

        return (new ComedorResource($comedor))->response()->setStatusCode(201);
    }

    /** GET /comedores/{comedor} – el middleware "comedor" ya comprobó la membresía. */
    public function show(Comedor $comedor): ComedorResource
    {
        return new ComedorResource($comedor);
    }

    /** PATCH /comedores/{comedor} – solo ADMIN. */
    public function update(ComedorRequest $request, Comedor $comedor): ComedorResource
    {
        Gate::authorize(Permiso::ConfigurarComedor->value, $comedor);

        return new ComedorResource($this->comedores->actualizar($comedor, $request->validated()));
    }
}
