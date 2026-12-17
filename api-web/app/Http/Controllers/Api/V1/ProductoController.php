<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductoRequest;
use App\Http\Resources\ProductoResource;
use App\Models\Comedor;
use App\Models\Producto;
use App\Servicios\ServicioStock;
use App\Soporte\Cantidad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Productos del comedor (CU-18 y CU-21). */
class ProductoController extends Controller
{
    /** Productos por página en la app: suficientes para una pantalla con scroll. */
    public const POR_PAGINA = 30;

    public function __construct(private ServicioStock $stock) {}

    /** GET /comedores/{c}/productos?buscar=&categoria=&filtro=&pagina= */
    public function index(Request $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::VerStock->value, $comedor);
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'categoria' => ['nullable', 'integer'],
            'filtro' => ['nullable', Rule::in(['stock_bajo', 'por_vencer'])],
            'pagina' => ['nullable', 'integer', 'min:1'],
        ]);

        $pagina = $this->stock->consulta($comedor, $filtros)->paginate(self::POR_PAGINA, ['*'], 'pagina');

        return response()->json([
            'data' => ProductoResource::collection($pagina->items()),
            'meta' => [
                'pagina' => $pagina->currentPage(),
                'por_pagina' => $pagina->perPage(),
                'total' => $pagina->total(),
                'ultima_pagina' => $pagina->lastPage(),
            ],
        ]);
    }

    /**
     * POST /comedores/{c}/productos. STOCK y ADMIN cargan con stock inicial;
     * MENU puede dar de alta un producto que falta en una receta, pero sin
     * stock (CU-18, matriz de permisos).
     */
    public function store(ProductoRequest $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::AltaProducto->value, $comedor);
        if (Cantidad::aMilesimas($request->validated('stock_inicial')) > 0) {
            Gate::authorize(Permiso::RegistrarMovimientos->value, $comedor);
        }

        $producto = $this->stock->crearProducto($comedor, $request->user(), $request->validated());

        return (new ProductoResource($producto->load(['categoria', 'unidad', 'comedor', 'codigos'])))
            ->response()->setStatusCode(201);
    }

    public function show(Comedor $comedor, Producto $producto): ProductoResource
    {
        Gate::authorize(Permiso::VerStock->value, $comedor);

        return new ProductoResource($producto->load(['categoria', 'unidad', 'comedor', 'codigos']));
    }

    public function update(ProductoRequest $request, Comedor $comedor, Producto $producto): ProductoResource
    {
        Gate::authorize(Permiso::GestionarProductos->value, $comedor);
        $this->stock->actualizarProducto($producto, $request->validated());

        return new ProductoResource($producto->load(['categoria', 'unidad', 'comedor', 'codigos']));
    }

    public function destroy(Comedor $comedor, Producto $producto): Response
    {
        Gate::authorize(Permiso::GestionarProductos->value, $comedor);
        $this->stock->darDeBaja($producto);

        return response()->noContent();
    }
}
