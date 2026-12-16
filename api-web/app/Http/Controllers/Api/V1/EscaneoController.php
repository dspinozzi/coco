<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductoResource;
use App\Models\Comedor;
use App\Servicios\ServicioOpenFoodFacts;
use App\Servicios\ServicioStock;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * GET /comedores/{c}/escaneos/{codigo_barras} – CU-19 Escanear producto.
 *
 * La app lee el código con la cámara y pregunta acá qué es:
 *  1. Si el comedor ya tiene ese producto → "comedor" con el producto
 *     (la app ofrece registrar un ingreso: es el caso más común).
 *  2. Si no, y la persona puede dar de alta productos:
 *     a. si otro comedor ya cargó ese código → "catalogo_coco" con sus datos
 *        (catálogo compartido: con el uso, CoCo arma su base argentina);
 *     b. si no, se consulta Open Food Facts (con caché) → "open_food_facts".
 *  3. Si nadie lo conoce → "ninguno": la app abre el alta vacía.
 */
class EscaneoController extends Controller
{
    public function __invoke(
        Comedor $comedor,
        string $codigoBarras,
        ServicioStock $stock,
        ServicioOpenFoodFacts $openFoodFacts,
    ): JsonResponse {
        Gate::authorize(Permiso::VerStock->value, $comedor);

        $producto = $comedor->productos()->where('codigo_barras', $codigoBarras)
            ->with(['categoria', 'unidad', 'comedor'])->first();

        $sugerencia = null;
        if ($producto === null && Gate::allows(Permiso::AltaProducto->value, $comedor)) {
            // Primero el catálogo propio: es local, rápido y no gasta consultas externas.
            $sugerencia = $stock->sugerenciaDeOtrosComedores($comedor, $codigoBarras)
                ?? $openFoodFacts->sugerencia($codigoBarras);
        }

        return response()->json([
            'codigo_barras' => $codigoBarras,
            'encontrado_en' => $producto ? 'comedor' : ($sugerencia['origen'] ?? 'ninguno'),
            'producto' => $producto ? new ProductoResource($producto) : null,
            'sugerencia' => $sugerencia,
        ]);
    }
}
