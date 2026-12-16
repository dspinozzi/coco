<?php

namespace App\Servicios;

use App\Enums\TipoMovimiento;
use App\Excepciones\ErrorDeNegocio;
use App\Models\Comedor;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Usuario;
use App\Soporte\Cantidad;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Reglas de negocio del stock (CU-18, CU-20, CU-21).
 *
 * La regla de oro es RN-18: el saldo de un producto solo cambia JUNTO con un
 * movimiento, en la misma transacción, y nunca queda negativo. Todo cambio de
 * saldo pasa por el método registrar(); en la Etapa 5 la confirmación de
 * menús (CU-04) también lo va a usar para los consumos.
 */
class ServicioStock
{
    /**
     * CU-18 Alta de producto. Si viene stock inicial, se registra como
     * movimiento "inicial" para que el historial cuente toda la historia.
     */
    public function crearProducto(Comedor $comedor, Usuario $usuario, array $datos): Producto
    {
        $this->exigirCodigoLibre($comedor, $datos['codigo_barras'] ?? null);
        $inicial = Cantidad::aMilesimas($datos['stock_inicial'] ?? '0');

        return DB::transaction(function () use ($comedor, $usuario, $datos, $inicial) {
            // Arr::except: "stock_inicial" no es una columna (se convierte en movimiento).
            $producto = new Producto(Arr::except($datos, ['stock_inicial']));
            // La fecha se guarda recién con el movimiento inicial (RN-19: sin stock no hay vencimiento).
            $producto->fecha_vencimiento = null;
            $producto->comedor()->associate($comedor);
            $producto->save();

            if ($inicial > 0) {
                $this->registrar($producto, TipoMovimiento::Inicial, $inicial, $usuario,
                    $datos['fecha_vencimiento'] ?? null, null);
            }

            return $producto->refresh();
        });
    }

    /**
     * CU-18 FA1 Modificar. El stock no se toca acá (solo con movimientos) y
     * la unidad solo se cambia si el producto todavía no tiene movimientos:
     * si no, el historial mezclaría kilos con gramos.
     */
    public function actualizarProducto(Producto $producto, array $datos): Producto
    {
        unset($datos['stock_inicial']);

        if (array_key_exists('codigo_barras', $datos) && $datos['codigo_barras'] !== $producto->codigo_barras) {
            $this->exigirCodigoLibre($producto->comedor, $datos['codigo_barras'], $producto->id);
        }

        if (isset($datos['unidad_medida_id'])
            && (int) $datos['unidad_medida_id'] !== (int) $producto->unidad_medida_id
            && $producto->movimientos()->exists()) {
            throw new ErrorDeNegocio('unidad_con_movimientos',
                'No se puede cambiar la unidad porque el producto ya tiene movimientos.', 422, 'unidad_medida_id');
        }

        $producto->fill($datos)->save();

        return $producto;
    }

    /**
     * CU-18 FA2 Dar de baja (baja lógica): deja de ofrecerse pero conserva
     * su historial. Cuando existan las recetas (Etapa 5) se avisará en cuáles
     * está antes de darlo de baja.
     */
    public function darDeBaja(Producto $producto): void
    {
        $producto->forceFill(['activo' => false])->save();
        // Un producto dado de baja no sigue avisando stock bajo.
        ServicioAvisos::sinFallar(fn () => app(ServicioAvisos::class)->revisarStock($producto->id));
    }

    /**
     * CU-20 Registrar ingreso, ajuste o merma a mano.
     *
     * @param  array{cantidad?: string, cantidad_contada?: string, fecha_vencimiento?: ?string, observacion?: ?string}  $datos
     */
    public function registrarMovimiento(Producto $producto, Usuario $usuario, TipoMovimiento $tipo, array $datos): MovimientoStock
    {
        if (! $producto->activo) {
            throw new ErrorDeNegocio('producto_inactivo', 'El producto está dado de baja.', 422);
        }

        return DB::transaction(function () use ($producto, $usuario, $tipo, $datos) {
            // lockForUpdate: si dos personas cargan movimientos del mismo
            // producto al mismo tiempo, la segunda espera a que termine la
            // primera y calcula sobre el saldo ya actualizado.
            $producto = Producto::whereKey($producto->id)->lockForUpdate()->firstOrFail();

            $diferencia = match ($tipo) {
                TipoMovimiento::Compra, TipoMovimiento::Donacion => Cantidad::aMilesimas($datos['cantidad']),
                TipoMovimiento::Merma => -Cantidad::aMilesimas($datos['cantidad']),
                // En el ajuste la persona escribe lo que CONTÓ, no la diferencia (CU-20 FA1).
                TipoMovimiento::Ajuste => Cantidad::aMilesimas($datos['cantidad_contada']) - Cantidad::aMilesimas($producto->stock_actual),
                default => throw new ErrorDeNegocio('tipo_invalido', 'Ese tipo de movimiento no se carga a mano.', 422, 'tipo'),
            };

            if ($diferencia === 0) {
                throw new ErrorDeNegocio('sin_diferencia',
                    'Lo que contaste coincide con el stock: no hay nada que ajustar.', 422, 'cantidad_contada');
            }

            return $this->registrar($producto, $tipo, $diferencia, $usuario,
                $datos['fecha_vencimiento'] ?? null, $datos['observacion'] ?? null);
        });
    }

    /**
     * El único lugar que cambia el saldo. Debe llamarse dentro de una
     * transacción (DB::transaction) con el producto bloqueado.
     *
     * @param  int  $diferencia  en milésimas: positiva entra, negativa sale
     */
    public function registrar(
        Producto $producto,
        TipoMovimiento $tipo,
        int $diferencia,
        Usuario $usuario,
        CarbonInterface|string|null $vencimiento,
        ?string $observacion,
        ?int $consumoDetalleId = null,
    ): MovimientoStock {
        $saldoAnterior = Cantidad::aMilesimas($producto->stock_actual);
        $saldoNuevo = $saldoAnterior + $diferencia;

        if ($saldoNuevo < 0) {
            $hay = Cantidad::paraMostrar($saldoAnterior).' '.$producto->unidad->codigo;
            throw new ErrorDeNegocio('stock_insuficiente',
                "Solo hay {$hay}. El stock no puede quedar negativo.", 422,
                $tipo === TipoMovimiento::Ajuste ? 'cantidad_contada' : 'cantidad');
        }

        $vencimiento = $vencimiento ? Carbon::parse($vencimiento)->startOfDay() : null;

        $movimiento = MovimientoStock::create([
            'comedor_id' => $producto->comedor_id,
            'producto_id' => $producto->id,
            'tipo' => $tipo,
            'cantidad' => Cantidad::aTexto($diferencia),
            'saldo_resultante' => Cantidad::aTexto($saldoNuevo),
            'fecha_vencimiento' => $vencimiento,
            'consumo_detalle_id' => $consumoDetalleId,
            'usuario_id' => $usuario->id,
            'observacion' => $observacion,
        ]);

        // RN-19: se guarda el vencimiento más próximo conocido. Un ingreso con
        // fecha anterior la reemplaza; si el stock llega a 0 se borra.
        $fecha = $producto->fecha_vencimiento;
        if ($vencimiento && $diferencia > 0 && ($fecha === null || $vencimiento->lt($fecha))) {
            $fecha = $vencimiento;
        }
        if ($saldoNuevo === 0) {
            $fecha = null;
        }

        $producto->forceFill([
            'stock_actual' => Cantidad::aTexto($saldoNuevo),
            'fecha_vencimiento' => $fecha,
        ])->save();

        // CU-05: la alerta de stock se revisa recién cuando la transacción se
        // grabó (afterCommit). Si la transacción falla, no se avisa nada; y si
        // el aviso falla, el movimiento ya quedó guardado.
        $productoId = $producto->id;
        DB::afterCommit(fn () => ServicioAvisos::sinFallar(fn () => app(ServicioAvisos::class)->revisarStock($productoId)));

        return $movimiento;
    }

    /**
     * CU-21 Consultar stock: productos activos del comedor con los filtros
     * de la pantalla (buscar por nombre, categoría, "stock bajo", "por
     * vencer"). Lo usan la web y la API, cada una con su paginado.
     *
     * @param  array{buscar?: ?string, categoria?: ?int, filtro?: ?string}  $filtros
     */
    public function consulta(Comedor $comedor, array $filtros): Builder
    {
        return $comedor->productos()->getQuery()
            ->activos()
            ->with(['categoria', 'unidad', 'comedor'])
            ->when(trim($filtros['buscar'] ?? ''), fn (Builder $q, string $texto) => $this->buscarPorComienzo($q, $texto))
            ->when($filtros['categoria'] ?? null, fn (Builder $q, $id) => $q->where('categoria_id', $id))
            ->when(($filtros['filtro'] ?? null) === 'stock_bajo', fn (Builder $q) => $q->stockBajo())
            ->when(($filtros['filtro'] ?? null) === 'por_vencer', fn (Builder $q) => $q->porVencer($comedor->dias_aviso_vencimiento))
            ->orderBy('nombre');
    }

    /**
     * Búsqueda "mientras se escribe" (pedido de David, 16/12): trae los
     * productos cuyo NOMBRE o MARCA empiezan con lo escrito. También cuenta
     * el comienzo de cualquier palabra, para que "tom" encuentre
     * "Puré de tomate". Con números busca por el comienzo del código de barras.
     *
     * Primero aparecen los que empiezan con el texto en el nombre, después los
     * que coinciden por la marca o por otra palabra (cada grupo, por nombre).
     *
     * El texto se "escapa" para que %, _ y \ escritos por la persona se busquen
     * como letras y no como comodines de LIKE. Mayúsculas y acentos: en MySQL y
     * MariaDB la comparación no distingue mayúsculas ni acentos ("pure" = "Puré").
     */
    private function buscarPorComienzo(Builder $consulta, string $texto): void
    {
        $seguro = addcslashes($texto, '\\%_');
        $empieza = $seguro.'%';
        $palabra = '% '.$seguro.'%';

        $consulta->where(fn (Builder $q) => $q
            ->where('nombre', 'like', $empieza)
            ->orWhere('nombre', 'like', $palabra)
            ->orWhere('marca', 'like', $empieza)
            ->orWhere('marca', 'like', $palabra)
            ->orWhere('codigo_barras', 'like', $empieza)
        );

        // Se ordena antes que el orderBy('nombre') general de consulta().
        $consulta->orderByRaw(
            'CASE WHEN nombre LIKE ? THEN 0 WHEN marca LIKE ? THEN 1 ELSE 2 END',
            [$empieza, $empieza]
        );
    }

    /**
     * Catálogo compartido (CU-19): si OTRO comedor ya cargó este código, se
     * sugieren sus datos para el alta. Si distintos comedores lo cargaron con
     * datos diferentes, gana la versión más repetida (y, si empatan, la más
     * reciente): así un error de carga aislado no se propaga.
     *
     * Solo se comparten datos del producto (nombre, marca, categoría, unidad),
     * nunca el stock, los movimientos ni qué comedor lo cargó.
     *
     * @return array{nombre: string, marca: ?string, categoria_id_sugerida: int, unidad_medida_id_sugerida: int, cantidad_envase: null, fuente: string, origen: string}|null
     */
    public function sugerenciaDeOtrosComedores(Comedor $comedor, string $codigo): ?array
    {
        $fila = Producto::query()
            ->where('codigo_barras', $codigo)
            ->where('comedor_id', '!=', $comedor->id)
            ->select('nombre', 'marca', 'categoria_id', 'unidad_medida_id')
            ->selectRaw('COUNT(*) AS veces, MAX(updated_at) AS ultima')
            ->groupBy('nombre', 'marca', 'categoria_id', 'unidad_medida_id')
            ->orderByDesc('veces')
            ->orderByDesc('ultima')
            ->first();

        if ($fila === null) {
            return null;
        }

        return [
            'nombre' => $fila->nombre,
            'marca' => $fila->marca,
            'categoria_id_sugerida' => (int) $fila->categoria_id,
            'unidad_medida_id_sugerida' => (int) $fila->unidad_medida_id,
            'cantidad_envase' => null,
            'fuente' => 'Catálogo de CoCo (otros comedores)',
            'origen' => 'catalogo_coco',
        ];
    }

    /** E1 de CU-18: el código de barras no se repite dentro del comedor. */
    private function exigirCodigoLibre(Comedor $comedor, ?string $codigo, ?int $excepto = null): void
    {
        if ($codigo === null || $codigo === '') {
            return;
        }

        $otro = $comedor->productos()->where('codigo_barras', $codigo)
            ->when($excepto, fn ($q) => $q->whereKeyNot($excepto))
            ->first();

        if ($otro) {
            throw new ErrorDeNegocio('codigo_repetido',
                "Ese código ya es de {$otro->nombre}. ¿Querés registrar un ingreso?", 409, 'codigo_barras');
        }
    }
}
