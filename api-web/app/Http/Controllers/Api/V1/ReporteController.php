<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReporteStockRequest;
use App\Models\Comedor;
use App\Servicios\ServicioReportes;
use App\Soporte\Cantidad;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * CU-30 Reporte de stock. Verlo en JSON lo puede cualquier miembro; bajar
 * CSV o XLSX, solo STOCK y ADMIN (CP-REP-01).
 */
class ReporteController extends Controller
{
    public function __construct(private ServicioReportes $reportes) {}

    /** GET /reportes/stock?desde=&hasta=&categoria=&filtro=&formato=json|csv|xlsx */
    public function stock(ReporteStockRequest $request, Comedor $comedor): Response
    {
        Gate::authorize(Permiso::VerStock->value, $comedor);
        $formato = $request->formato('json');
        $filas = $this->reportes->stock($comedor, $request->desde(), $request->hasta(), $request->categoria(), $request->filtro());

        if ($formato === 'csv' || $formato === 'xlsx') {
            Gate::authorize(Permiso::ExportarStock->value, $comedor);

            return $this->reportes->planillaStock($filas)
                ->descarga($formato, self::nombreDeArchivo($comedor, $request->hasta()->toDateString()));
        }

        $texto = fn (int $milesimas) => Cantidad::aTexto($milesimas);

        return response()->json([
            'desde' => $request->desde()->toDateString(),
            'hasta' => $request->hasta()->toDateString(),
            'data' => $filas->map(fn ($f) => [
                'producto_id' => $f['producto']->id,
                'producto' => $f['producto']->nombre,
                'categoria' => $f['producto']->categoria->nombre,
                'unidad' => $f['producto']->unidad->codigo,
                'stock_actual' => $texto($f['stock_actual']),
                'stock_minimo' => $texto($f['stock_minimo']),
                'estado' => $f['estado'],
                'vencimiento' => $f['producto']->fecha_vencimiento?->toDateString(),
                'ingresos_compra' => $texto($f['ingresos_compra']),
                'ingresos_donacion' => $texto($f['ingresos_donacion']),
                'consumos' => $texto($f['consumos']),
                'ajustes_y_mermas' => $texto($f['ajustes_y_mermas']),
                'diferencias_sin_stock' => $texto($f['diferencias_sin_stock']),
            ])->all(),
        ]);
    }

    /** coco-stock-<comedor>-<fecha>, como pide 07-interfaces.md. */
    public static function nombreDeArchivo(Comedor $comedor, string $fecha): string
    {
        return 'coco-stock-'.Str::slug($comedor->nombre).'-'.$fecha;
    }
}
