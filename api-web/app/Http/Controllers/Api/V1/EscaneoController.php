<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductoResource;
use App\Models\Comedor;
use App\Models\ProductoCodigo;
use App\Servicios\ServicioOpenFoodFacts;
use App\Servicios\ServicioStock;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * GET /comedores/{c}/escaneos/{codigo_barras} – CU-19 Escanear producto.
 *
 * La app lee el código con la cámara y pregunta acá qué es:
 *  1. Si el comedor ya tiene ese código → "comedor" con el producto y la
 *     marca del código (la app ofrece registrar un ingreso: es lo más común).
 *  2. Si no, y la persona puede dar de alta productos:
 *     a. si otro comedor ya cargó ese código → "catalogo_coco" con sus datos
 *        (catálogo compartido: con el uso, CoCo arma su base argentina);
 *     b. si no, se consulta Open Food Facts (con caché) → "open_food_facts".
 *     Además van los "parecidos": productos del comedor con nombre parecido
 *     al sugerido. La app pregunta "¿Qué producto es?": si es otra marca de
 *     uno que ya existe, se asocia el código (POST …/productos/{p}/codigos);
 *     si no, se abre el alta con la sugerencia.
 *  3. Si nadie lo conoce → "ninguno": la app pregunta igual (buscando a mano)
 *     o abre el alta vacía.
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

        $codigo = ProductoCodigo::where('comedor_id', $comedor->id)->where('codigo_barras', $codigoBarras)
            ->whereHas('producto', fn ($q) => $q->where('activo', true))
            ->with(['producto.categoria', 'producto.unidad', 'producto.comedor', 'producto.codigos'])->first();
        $producto = $codigo?->producto;

        $sugerencia = null;
        $parecidos = collect();
        if ($producto === null && Gate::allows(Permiso::AltaProducto->value, $comedor)) {
            // Primero el catálogo propio: es local, rápido y no gasta consultas externas.
            $sugerencia = $stock->sugerenciaDeOtrosComedores($comedor, $codigoBarras)
                ?? $openFoodFacts->sugerencia($codigoBarras);
            $parecidos = $stock->parecidos($comedor, $sugerencia['nombre'] ?? null);
        }

        return response()->json([
            'codigo_barras' => $codigoBarras,
            'encontrado_en' => $producto ? 'comedor' : ($sugerencia['origen'] ?? 'ninguno'),
            'producto' => $producto ? new ProductoResource($producto) : null,
            'marca' => $codigo?->marca,
            'sugerencia' => $sugerencia,
            'parecidos' => ProductoResource::collection($parecidos->each->load(['categoria', 'comedor'])),
        ]);
    }
}
