<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductoCodigoResource;
use App\Http\Resources\ProductoResource;
use App\Models\Comedor;
use App\Models\Producto;
use App\Models\ProductoCodigo;
use App\Servicios\ServicioStock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Códigos de barras de un producto (marcas y presentaciones) y unión de
 * productos duplicados. Ver ServicioStock::asociarCodigo y unirProductos.
 */
class ProductoCodigoController extends Controller
{
    public function __construct(private ServicioStock $stock) {}

    /**
     * POST …/productos/{p}/codigos – "¿Qué producto es?": el código escaneado
     * es otra marca de este producto. Pueden hacerlo quienes dan de alta
     * productos (mismo permiso: es la alternativa a crear uno nuevo).
     */
    public function store(Request $request, Comedor $comedor, Producto $producto): JsonResponse
    {
        Gate::authorize(Permiso::AltaProducto->value, $comedor);
        $datos = $request->validate([
            'codigo_barras' => ['required', 'regex:/^[0-9]{8,14}$/'],
            'marca' => ['nullable', 'string', 'max:80'],
            'descripcion' => ['nullable', 'string', 'max:150'],
            'origen' => ['sometimes', Rule::in(['manual', 'open_food_facts', 'catalogo_coco'])],
        ]);

        $codigo = $this->stock->asociarCodigo($producto, $datos['codigo_barras'], $datos['marca'] ?? null,
            $datos['descripcion'] ?? null, $datos['origen'] ?? 'manual');

        return (new ProductoCodigoResource($codigo))->response()->setStatusCode(201);
    }

    /** DELETE …/productos/{p}/codigos/{codigo} – por si se asoció mal. */
    public function destroy(Comedor $comedor, Producto $producto, ProductoCodigo $codigo): Response
    {
        Gate::authorize(Permiso::GestionarProductos->value, $comedor);
        abort_if($codigo->producto_id !== $producto->id, 404);
        $this->stock->quitarCodigo($codigo);

        return response()->noContent();
    }

    /**
     * POST …/productos/{p}/union con {"destino_id": N}: {p} se une a N y queda
     * dado de baja. Responde el producto que queda (N). Solo ADMIN.
     */
    public function unir(Request $request, Comedor $comedor, Producto $producto): ProductoResource
    {
        Gate::authorize(Permiso::UnirProductos->value, $comedor);
        $datos = $request->validate(['destino_id' => ['required', 'integer']]);
        $destino = $comedor->productos()->findOrFail($datos['destino_id']);

        $resultado = $this->stock->unirProductos($producto, $destino, $request->user());

        return new ProductoResource($resultado->load(['categoria', 'unidad', 'comedor', 'codigos']));
    }
}
