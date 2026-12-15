<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\MovimientoRequest;
use App\Http\Resources\MovimientoResource;
use App\Models\Comedor;
use App\Models\Producto;
use App\Servicios\ServicioStock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Historial (CU-21) y carga de movimientos (CU-20) de un producto.
 * No hay rutas para modificar ni borrar movimientos: un error se corrige
 * con otro movimiento (RN-18). Pedir PUT o DELETE responde 405.
 */
class MovimientoController extends Controller
{
    public const POR_PAGINA = 30;

    public function __construct(private ServicioStock $stock) {}

    /** GET …/productos/{p}/movimientos – del más nuevo al más viejo. */
    public function index(Request $request, Comedor $comedor, Producto $producto): JsonResponse
    {
        Gate::authorize(Permiso::VerStock->value, $comedor);
        $request->validate(['pagina' => ['nullable', 'integer', 'min:1']]);

        $pagina = $producto->movimientos()->with('usuario')
            ->latest('created_at')->latest('id')
            ->paginate(self::POR_PAGINA, ['*'], 'pagina');

        return response()->json([
            'data' => MovimientoResource::collection($pagina->items()),
            'meta' => [
                'pagina' => $pagina->currentPage(),
                'por_pagina' => $pagina->perPage(),
                'total' => $pagina->total(),
                'ultima_pagina' => $pagina->lastPage(),
            ],
        ]);
    }

    /** POST …/productos/{p}/movimientos – responde el movimiento con el saldo nuevo. */
    public function store(MovimientoRequest $request, Comedor $comedor, Producto $producto): JsonResponse
    {
        Gate::authorize(Permiso::RegistrarMovimientos->value, $comedor);
        $movimiento = $this->stock->registrarMovimiento($producto, $request->user(), $request->tipo(), $request->validated());

        return (new MovimientoResource($movimiento->load('usuario')))->response()->setStatusCode(201);
    }
}
