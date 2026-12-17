<?php

namespace App\Servicios;

use App\Models\Comedor;
use App\Models\Producto;
use App\Soporte\Cantidad;
use App\Soporte\Planilla;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * CU-30 Reporte de stock. Una fila por producto activo con:
 *  - la foto de hoy: stock actual, mínimo, estado y vencimiento;
 *  - lo que pasó en el período elegido: ingresos por compra y por donación,
 *    consumos, ajustes y mermas, y las diferencias sin stock (lo que se
 *    cocinó de más sin que hubiera en el sistema, RN-18).
 *
 * Todo se calcula con consultas en el momento (no se guardan totales). Las
 * cantidades se manejan en milésimas enteras (App\Soporte\Cantidad) para no
 * arrastrar errores de redondeo.
 */
class ServicioReportes
{
    public const FILTROS = ['stock_bajo', 'por_vencer'];

    /**
     * @param  string|null  $filtro  "stock_bajo", "por_vencer" o null (todos)
     * @return Collection<int, array<string, mixed>> filas con cantidades en milésimas
     */
    public function stock(Comedor $comedor, Carbon $desde, Carbon $hasta, ?int $categoriaId = null, ?string $filtro = null): Collection
    {
        $productos = $comedor->productos()->activos()->with(['categoria', 'unidad'])
            ->when($categoriaId, fn ($q) => $q->where('categoria_id', $categoriaId))
            ->when($filtro === 'stock_bajo', fn ($q) => $q->stockBajo())
            ->when($filtro === 'por_vencer', fn ($q) => $q->porVencer($comedor->dias_aviso_vencimiento))
            ->orderBy('nombre')->get();

        // Movimientos del período agrupados por producto y tipo: una sola consulta.
        $inicio = $desde->copy()->startOfDay();
        $fin = $hasta->copy()->endOfDay();
        $movimientos = DB::table('movimientos_stock')
            ->where('comedor_id', $comedor->id)
            ->whereBetween('created_at', [$inicio, $fin])
            ->groupBy('producto_id', 'tipo')
            ->select('producto_id', 'tipo', DB::raw('SUM(cantidad) as total'))
            ->get()
            ->groupBy('producto_id');

        // Diferencias sin stock (consumo_detalles no tiene comedor_id: se llega por el producto).
        $sinStock = DB::table('consumo_detalles')
            ->join('productos', 'productos.id', '=', 'consumo_detalles.producto_id')
            ->where('productos.comedor_id', $comedor->id)
            ->whereBetween('consumo_detalles.created_at', [$inicio, $fin])
            ->groupBy('consumo_detalles.producto_id')
            ->select('consumo_detalles.producto_id', DB::raw('SUM(consumo_detalles.cantidad_sin_stock) as total'))
            ->pluck('total', 'producto_id');

        return $productos->map(function (Producto $p) use ($movimientos, $sinStock) {
            $deEste = collect($movimientos->get($p->id, []))->mapWithKeys(fn ($m) => [$m->tipo => $this->milesimas($m->total)]);

            return [
                'producto' => $p,
                'estado' => $p->indicador(),
                'stock_actual' => Cantidad::aMilesimas($p->stock_actual),
                'stock_minimo' => Cantidad::aMilesimas($p->stock_minimo),
                'ingresos_compra' => $deEste->get('compra', 0),
                'ingresos_donacion' => $deEste->get('donacion', 0),
                // Los consumos se guardan en negativo (salen del stock); se muestran en positivo.
                'consumos' => -$deEste->get('consumo', 0),
                // Ajustes (+ o −) y mermas (−) juntos: es "lo que se corrigió a mano".
                'ajustes_y_mermas' => $deEste->get('ajuste', 0) + $deEste->get('merma', 0),
                'diferencias_sin_stock' => $this->milesimas($sinStock->get($p->id, 0)),
            ];
        })->values();
    }

    /** Nombre del estado como se muestra en pantalla y en la planilla. */
    public static function nombreDeEstado(string $estado): string
    {
        return match ($estado) {
            'sin_stock' => 'Sin stock',
            'bajo' => 'Bajo',
            default => 'Normal',
        };
    }

    /** La planilla del reporte (07-interfaces.md, 3.1), lista para CSV o XLSX. */
    public function planillaStock(Collection $filas): Planilla
    {
        $planilla = new Planilla('Stock', ['Producto', 'Categoría', 'Unidad', 'Stock actual', 'Stock mínimo', 'Estado',
            'Vencimiento', 'Ingresos por compra', 'Ingresos por donación', 'Consumos', 'Ajustes y mermas', 'Diferencias sin stock']);

        foreach ($filas as $fila) {
            $p = $fila['producto'];
            // Unidades enteras (u, paq) sin decimales; kg y litros con 3.
            $decimales = $p->unidad->entera ? 0 : 3;
            $n = fn (int $milesimas) => Planilla::numero($milesimas / 1000, $decimales);
            $planilla->fila([
                $p->nombre, $p->categoria->nombre, $p->unidad->codigo,
                $n($fila['stock_actual']), $n($fila['stock_minimo']), self::nombreDeEstado($fila['estado']),
                $p->fecha_vencimiento?->format('d/m/Y') ?? '',
                $n($fila['ingresos_compra']), $n($fila['ingresos_donacion']), $n($fila['consumos']),
                $n($fila['ajustes_y_mermas']), $n($fila['diferencias_sin_stock']),
            ]);
        }

        return $planilla;
    }

    /**
     * Una suma de la base a milésimas. MySQL devuelve texto ("9.000"); SQLite
     * puede devolver un número con decimales de más (8.999999…): se redondea
     * a 3 decimales antes de convertir.
     */
    private function milesimas(int|float|string|null $suma): int
    {
        return Cantidad::aMilesimas(is_string($suma) ? $suma : sprintf('%.3f', (float) $suma));
    }
}
