<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\RecetaRequest;
use App\Http\Resources\RecetaResource;
use App\Models\Comedor;
use App\Models\Receta;
use App\Servicios\ServicioRecetas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Recetas del comedor (CU-01). Todos los miembros las ven (el cocinero las
 * necesita en el menú del día); crean y modifican MENU, ADMIN y COCINA.
 */
class RecetaController extends Controller
{
    public function __construct(private ServicioRecetas $recetas) {}

    /** GET /comedores/{c}/recetas?buscar= */
    public function index(Request $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::VerMenus->value, $comedor);
        $buscar = $request->validate(['buscar' => ['nullable', 'string', 'max:120']])['buscar'] ?? null;

        return response()->json([
            'data' => RecetaResource::collection($this->recetas->consulta($comedor, $buscar)->get()),
        ]);
    }

    public function store(RecetaRequest $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::GestionarRecetas->value, $comedor);
        $receta = $this->recetas->crear($comedor, $request->user(), $request->validated());

        return (new RecetaResource($receta))->response()->setStatusCode(201);
    }

    /** Además de la receta informa cuántos menús futuros la usan (para FA2). */
    public function show(Comedor $comedor, Receta $receta): JsonResponse
    {
        Gate::authorize(Permiso::VerMenus->value, $comedor);
        $datos = (new RecetaResource($receta->load('ingredientes.producto.unidad')))->resolve();
        $datos['menus_futuros'] = $this->recetas->menusFuturos($receta);

        return response()->json($datos);
    }

    public function update(RecetaRequest $request, Comedor $comedor, Receta $receta): RecetaResource
    {
        Gate::authorize(Permiso::GestionarRecetas->value, $comedor);

        return new RecetaResource($this->recetas->actualizar($receta, $request->validated()));
    }

    public function destroy(Comedor $comedor, Receta $receta): Response
    {
        Gate::authorize(Permiso::GestionarRecetas->value, $comedor);
        $this->recetas->desactivar($receta);

        return response()->noContent();
    }
}
