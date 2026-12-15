<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RolResource;
use App\Http\Resources\UnidadMedidaResource;
use App\Models\CategoriaProducto;
use App\Models\Rol;
use App\Models\UnidadMedida;
use Illuminate\Http\JsonResponse;

/**
 * GET /catalogos – listas fijas que la app descarga una vez y guarda:
 * roles, unidades de medida y categorías de producto.
 */
class CatalogoController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'roles' => RolResource::collection(Rol::orderBy('id')->get()),
            'unidades_medida' => UnidadMedidaResource::collection(UnidadMedida::orderBy('id')->get()),
            'categorias_producto' => CategoriaProducto::orderBy('nombre')->get()
                ->map(fn (CategoriaProducto $c) => ['id' => $c->id, 'nombre' => $c->nombre, 'activo' => true]),
        ]);
    }
}
