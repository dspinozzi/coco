<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RolResource;
use App\Models\Rol;
use Illuminate\Http\JsonResponse;

/**
 * GET /catalogos – listas fijas que la app descarga una vez y guarda.
 * En esta entrega solo están los roles; las unidades de medida y las
 * categorías de producto se agregan con el módulo de stock.
 */
class CatalogoController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'roles' => RolResource::collection(Rol::orderBy('id')->get()),
            'unidades_medida' => [],
            'categorias_producto' => [],
        ]);
    }
}
