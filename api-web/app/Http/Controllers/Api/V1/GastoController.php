<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\CategoriaGastoRequest;
use App\Http\Requests\GastoRequest;
use App\Http\Resources\CategoriaGastoResource;
use App\Http\Resources\GastoResource;
use App\Models\CategoriaGasto;
use App\Models\Comedor;
use App\Models\Gasto;
use App\Servicios\ServicioGastos;
use App\Soporte\Dinero;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Gastos y donaciones en dinero (CU-27 a CU-29) y sus categorías (CU-28).
 * Solo ADMIN y GASTOS (Solo lectura no ve los gastos, CP-GAS-05).
 * Las reglas están en ServicioGastos; acá se arma la respuesta.
 */
class GastoController extends Controller
{
    public function __construct(private ServicioGastos $gastos) {}

    /** GET /gastos?anio=&mes= — registros del mes. */
    public function index(Request $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);
        [$anio, $mes] = $this->periodo($request);

        return response()->json(['data' => GastoResource::collection($this->gastos->delMes($comedor, $anio, $mes))]);
    }

    /**
     * POST /gastos (multipart si trae foto). Devuelve el registro y cuánto
     * se lleva gastado en ese mes, para el mensaje "Este mes llevan gastados…".
     */
    public function store(GastoRequest $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);
        $gasto = $this->gastos->registrar($comedor, $request->user(), $request->datos(), $request->file('foto_comprobante'));

        return (new GastoResource($gasto))
            ->additional(['total_gastado_mes' => Dinero::aTexto($this->gastos->gastadoEnElMesDe($comedor, $gasto->fecha))])
            ->response()->setStatusCode(201);
    }

    /** PATCH /gastos/{gasto} — corregir (quien lo cargó o ADMIN, hasta un mes atrás). */
    public function update(GastoRequest $request, Comedor $comedor, Gasto $gasto): GastoResource
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);
        $esAdmin = Gate::allows(Permiso::CorregirGastosAjenos->value, $comedor);

        return new GastoResource($this->gastos->actualizar($gasto, $request->user(), $esAdmin, $request->datos(), $request->file('foto_comprobante')));
    }

    public function destroy(Request $request, Comedor $comedor, Gasto $gasto): Response
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);
        $this->gastos->borrar($gasto, $request->user(), Gate::allows(Permiso::CorregirGastosAjenos->value, $comedor));

        return response()->noContent();
    }

    /** GET /gastos/{gasto}/comprobante — la foto, solo para ADMIN y GASTOS del comedor (SEG-13). */
    public function comprobante(Comedor $comedor, Gasto $gasto): StreamedResponse
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);
        abort_unless($gasto->foto_comprobante && Storage::disk(ServicioGastos::DISCO)->exists($gasto->foto_comprobante), 404);

        return Storage::disk(ServicioGastos::DISCO)->response($gasto->foto_comprobante);
    }

    /** GET /gastos/resumen?anio=&mes= — totales del mes (CU-29). */
    public function resumen(Request $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);
        [$anio, $mes] = $this->periodo($request);
        $r = $this->gastos->resumen($comedor, $anio, $mes);

        return response()->json([
            'anio' => $anio, 'mes' => $mes,
            'total_gastado' => Dinero::aTexto($r['total_gastado']),
            'total_donado' => Dinero::aTexto($r['total_donado']),
            'por_categoria' => array_map(fn ($c) => [
                'categoria' => $c['categoria'], 'total' => Dinero::aTexto($c['total']), 'porcentaje' => $c['porcentaje'],
            ], $r['por_categoria']),
        ]);
    }

    /** GET /reportes/gastos?anio=&mes=&formato=csv|xlsx — exportar el mes (CU-29 FA1). */
    public function exportar(Request $request, Comedor $comedor): Response
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);
        [$anio, $mes] = $this->periodo($request);
        $formato = $request->validate(['formato' => ['required', 'in:csv,xlsx']])['formato'];

        return $this->descarga($comedor, $anio, $mes, $formato);
    }

    /** Lo usa también la web. Nombre: coco-gastos-<comedor>-AAAA-MM.csv (07-interfaces 3). */
    /** Archivo del mes en CSV o XLSX. Público porque la web lo reusa. */
    public function descarga(Comedor $comedor, int $anio, int $mes, string $formato): Response
    {
        $nombre = sprintf('coco-gastos-%s-%04d-%02d', Str::slug($comedor->nombre), $anio, $mes);

        return $this->gastos->planillaDelMes($comedor, $anio, $mes)->descarga($formato, $nombre);
    }

    // ------------------------------------------------------------------ CU-28 Categorías

    /** Todos los miembros con GASTOS o ADMIN las ven (la app las necesita para cargar). */
    public function categorias(Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);

        return response()->json(['data' => CategoriaGastoResource::collection($comedor->categoriasGasto)]);
    }

    public function crearCategoria(CategoriaGastoRequest $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::EditarCategoriasGasto->value, $comedor);
        $categoria = $this->gastos->crearCategoria($comedor, $request->validated('nombre'));

        return (new CategoriaGastoResource($categoria->refresh()))->response()->setStatusCode(201);
    }

    public function actualizarCategoria(CategoriaGastoRequest $request, Comedor $comedor, CategoriaGasto $categoria): CategoriaGastoResource
    {
        Gate::authorize(Permiso::EditarCategoriasGasto->value, $comedor);

        return new CategoriaGastoResource($this->gastos->actualizarCategoria($categoria, $request->validated()));
    }

    /** @return array{0: int, 1: int} año y mes pedidos (por defecto, el mes actual). */
    private function periodo(Request $request): array
    {
        $datos = $request->validate([
            'anio' => ['sometimes', 'integer', 'between:2020,2100'],
            'mes' => ['sometimes', 'integer', 'between:1,12'],
        ]);

        return [(int) ($datos['anio'] ?? today()->year), (int) ($datos['mes'] ?? today()->month)];
    }
}
