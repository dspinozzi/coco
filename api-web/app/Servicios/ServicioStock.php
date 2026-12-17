<?php

namespace App\Servicios;

use App\Enums\TipoMovimiento;
use App\Excepciones\ErrorDeNegocio;
use App\Models\Comedor;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\ProductoCodigo;
use App\Models\RecetaIngrediente;
use App\Models\Usuario;
use App\Soporte\Cantidad;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
     *
     * El producto es genérico. Si viene un código de barras (por ejemplo,
     * después de escanear), se guarda como su primer código, con la marca.
     * Sin código, la marca va al movimiento inicial (si hay stock).
     */
    public function crearProducto(Comedor $comedor, Usuario $usuario, array $datos): Producto
    {
        $codigo = $datos['codigo_barras'] ?? null;
        $this->exigirCodigoLibre($comedor, $codigo);
        $inicial = Cantidad::aMilesimas($datos['stock_inicial'] ?? '0');

        return DB::transaction(function () use ($comedor, $usuario, $datos, $inicial, $codigo) {
            // Arr::only: solo las columnas del producto (stock_inicial se
            // convierte en movimiento; código y marca van a sus tablas).
            $producto = new Producto(Arr::only($datos, ['categoria_id', 'unidad_medida_id', 'nombre', 'stock_minimo', 'origen']));
            // La fecha se guarda recién con el movimiento inicial (RN-19: sin stock no hay vencimiento).
            $producto->fecha_vencimiento = null;
            $producto->comedor()->associate($comedor);
            $producto->save();

            if ($codigo) {
                $this->guardarCodigo($producto, $codigo, $datos['marca'] ?? null, $datos['descripcion'] ?? null, $datos['origen'] ?? 'manual');
            }

            if ($inicial > 0) {
                $this->registrar($producto, TipoMovimiento::Inicial, $inicial, $usuario,
                    $datos['fecha_vencimiento'] ?? null, null, marca: $datos['marca'] ?? null);
            }

            return $producto->refresh();
        });
    }

    /**
     * CU-19 paso nuevo "¿Qué producto es?": un código que el comedor no
     * conocía se asocia a un producto que ya existe (otra marca del mismo
     * arroz). Desde ahí, escanear ese código abre directamente ese producto.
     */
    public function asociarCodigo(Producto $producto, string $codigo, ?string $marca, ?string $descripcion, string $origen = 'manual'): ProductoCodigo
    {
        if (! $producto->activo) {
            throw new ErrorDeNegocio('producto_inactivo', 'El producto está dado de baja.', 422);
        }
        $this->exigirCodigoLibre($producto->comedor, $codigo);

        return $this->guardarCodigo($producto, $codigo, $marca, $descripcion, $origen);
    }

    /** Quita un código del producto (por ejemplo, si se asoció por error). El stock no cambia. */
    public function quitarCodigo(ProductoCodigo $codigo): void
    {
        $codigo->delete();
    }

    private function guardarCodigo(Producto $producto, string $codigo, ?string $marca, ?string $descripcion, string $origen): ProductoCodigo
    {
        return ProductoCodigo::create([
            'comedor_id' => $producto->comedor_id,
            'producto_id' => $producto->id,
            'codigo_barras' => $codigo,
            'marca' => $marca !== null && trim($marca) !== '' ? trim($marca) : null,
            'descripcion' => $descripcion !== null && trim($descripcion) !== '' ? mb_substr(trim($descripcion), 0, 150) : null,
            'origen' => $origen,
        ]);
    }

    /**
     * Unir productos (pedido de David, 17/12): para los duplicados que ya se
     * cargaron, por ejemplo "Arroz" y "Arroz Gallo". Todo pasa del producto
     * $origen al $destino y el origen queda dado de baja:
     *  - el stock: un ajuste que lo deja en 0 en el origen y otro que lo suma
     *    en el destino (así los dos historiales cuentan qué pasó);
     *  - el vencimiento más próximo de los dos;
     *  - los códigos de barras (marcas);
     *  - las recetas: donde estaba el origen pasa a estar el destino; si la
     *    receta ya tenía los dos, se suman las cantidades.
     * El historial viejo del origen se conserva (queda en el producto dado de baja).
     *
     * Solo con la misma unidad: sumar kilos con unidades no tendría sentido.
     */
    public function unirProductos(Producto $origen, Producto $destino, Usuario $usuario): Producto
    {
        if ($origen->id === $destino->id) {
            throw new ErrorDeNegocio('mismo_producto', 'Elegí otro producto para unir.', 422, 'producto_id');
        }
        if (! $origen->activo || ! $destino->activo) {
            throw new ErrorDeNegocio('producto_inactivo', 'Los dos productos tienen que estar activos.', 422, 'producto_id');
        }
        if ((int) $origen->unidad_medida_id !== (int) $destino->unidad_medida_id) {
            throw new ErrorDeNegocio('unidades_distintas',
                "No se pueden unir: {$origen->nombre} está en {$origen->unidad->nombre} y {$destino->nombre} en {$destino->unidad->nombre}.",
                422, 'producto_id');
        }

        DB::transaction(function () use ($origen, $destino, $usuario) {
            // Se bloquean los dos en orden de id para que dos uniones cruzadas no se traben.
            $bloqueados = Producto::whereKey([$origen->id, $destino->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $origen = $bloqueados[$origen->id];
            $destino = $bloqueados[$destino->id];

            $saldo = Cantidad::aMilesimas($origen->stock_actual);
            if ($saldo > 0) {
                $vence = $origen->fecha_vencimiento;
                $this->registrar($origen, TipoMovimiento::Ajuste, -$saldo, $usuario, null, "Unido con {$destino->nombre}");
                $this->registrar($destino, TipoMovimiento::Ajuste, $saldo, $usuario, $vence, "Viene de {$origen->nombre} (productos unidos)");
            }

            ProductoCodigo::where('producto_id', $origen->id)->update(['producto_id' => $destino->id]);

            // Recetas: si ya tenían el destino se suman las cantidades; si no, se cambia el producto.
            foreach (RecetaIngrediente::where('producto_id', $origen->id)->get() as $ingrediente) {
                $existente = RecetaIngrediente::where('receta_id', $ingrediente->receta_id)
                    ->where('producto_id', $destino->id)->first();
                if ($existente) {
                    $existente->update(['cantidad' => Cantidad::aTexto(
                        Cantidad::aMilesimas($existente->cantidad) + Cantidad::aMilesimas($ingrediente->cantidad))]);
                    $ingrediente->delete();
                } else {
                    $ingrediente->update(['producto_id' => $destino->id]);
                }
            }

            $origen->forceFill(['activo' => false])->save();
        });

        ServicioAvisos::sinFallar(fn () => app(ServicioAvisos::class)->revisarStock($origen->id));

        return $destino->refresh();
    }

    /**
     * Productos del comedor que se parecen a un nombre (el que sugiere Open
     * Food Facts o el catálogo para un código nuevo). Sirve para preguntar
     * "¿Qué producto es?" antes de crear uno nuevo.
     *
     * Se toman las palabras de 3 letras o más del nombre sugerido ("Arroz
     * largo fino Gallo Oro" → arroz, largo, fino, gallo, oro) y se buscan
     * productos cuyo nombre tenga alguna como comienzo de palabra. Primero van
     * los que coinciden en más palabras; a igualdad, los que coinciden en la
     * primera (suele ser lo importante: "Arroz").
     *
     * @return Collection<int, Producto>
     */
    public function parecidos(Comedor $comedor, ?string $nombre, int $limite = 5): Collection
    {
        $palabras = collect(preg_split('/[^\pL\pN]+/u', mb_strtolower($nombre ?? '')))
            ->filter(fn ($p) => mb_strlen($p) >= 3)->unique()->values();
        if ($palabras->isEmpty()) {
            return new Collection;
        }

        $candidatos = $comedor->productos()->getQuery()->activos()->with(['unidad', 'codigos'])
            ->where(function (Builder $q) use ($palabras) {
                foreach ($palabras as $palabra) {
                    $seguro = addcslashes($palabra, '\\%_');
                    $q->orWhere('nombre', 'like', $seguro.'%')->orWhere('nombre', 'like', '% '.$seguro.'%');
                }
            })->limit(50)->get();

        $puntaje = function (Producto $p) use ($palabras) {
            $delNombre = collect(preg_split('/[^\pL\pN]+/u', Str::ascii(mb_strtolower($p->nombre))));
            $puntos = 0;
            foreach ($palabras as $i => $palabra) {
                $palabra = Str::ascii($palabra);
                if ($delNombre->contains(fn ($w) => str_starts_with($w, $palabra))) {
                    $puntos += $i === 0 ? 3 : 2; // la primera palabra pesa un poco más
                }
            }

            return $puntos;
        };

        return $candidatos->sortBy([fn ($a, $b) => $puntaje($b) <=> $puntaje($a), fn ($a, $b) => strcmp($a->nombre, $b->nombre)])
            ->take($limite)->values();
    }

    /**
     * CU-18 FA1 Modificar. El stock no se toca acá (solo con movimientos) y
     * la unidad solo se cambia si el producto todavía no tiene movimientos:
     * si no, el historial mezclaría kilos con gramos.
     */
    public function actualizarProducto(Producto $producto, array $datos): Producto
    {
        // Los códigos se manejan aparte (asociarCodigo / quitarCodigo).
        $datos = Arr::only($datos, ['categoria_id', 'unidad_medida_id', 'nombre', 'stock_minimo']);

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
     * @param  array{cantidad?: string, cantidad_contada?: string, fecha_vencimiento?: ?string, marca?: ?string, observacion?: ?string}  $datos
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

            // La marca solo tiene sentido en un ingreso (qué se compró o donó).
            $marca = in_array($tipo, [TipoMovimiento::Compra, TipoMovimiento::Donacion]) ? ($datos['marca'] ?? null) : null;

            return $this->registrar($producto, $tipo, $diferencia, $usuario,
                $datos['fecha_vencimiento'] ?? null, $datos['observacion'] ?? null, marca: $marca);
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
        ?string $marca = null,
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
            'marca' => $marca !== null && trim($marca) !== '' ? trim($marca) : null,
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
            ->with(['categoria', 'unidad', 'comedor', 'codigos'])
            ->when(trim($filtros['buscar'] ?? ''), fn (Builder $q, string $texto) => $this->buscarPorComienzo($q, $texto))
            ->when($filtros['categoria'] ?? null, fn (Builder $q, $id) => $q->where('categoria_id', $id))
            ->when(($filtros['filtro'] ?? null) === 'stock_bajo', fn (Builder $q) => $q->stockBajo())
            ->when(($filtros['filtro'] ?? null) === 'por_vencer', fn (Builder $q) => $q->porVencer($comedor->dias_aviso_vencimiento))
            ->orderBy('nombre');
    }

    /**
     * Búsqueda "mientras se escribe" (pedido de David, 16/12): trae los
     * productos cuyo NOMBRE empieza con lo escrito, o alguna de sus MARCAS
     * (las de sus códigos). También cuenta el comienzo de cualquier palabra,
     * para que "tom" encuentre "Puré de tomate". Con números busca por el
     * comienzo de un código de barras.
     *
     * Primero aparecen los que empiezan con el texto en el nombre, después los
     * que coinciden por otra palabra o por la marca (cada grupo, por nombre).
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
            ->orWhereHas('codigos', fn (Builder $c) => $c
                ->where('marca', 'like', $empieza)
                ->orWhere('marca', 'like', $palabra)
                ->orWhere('codigo_barras', 'like', $empieza))
        );

        // Se ordena antes que el orderBy('nombre') general de consulta().
        $consulta->orderByRaw('CASE WHEN nombre LIKE ? THEN 0 ELSE 1 END', [$empieza]);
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
        $fila = ProductoCodigo::query()
            ->join('productos', 'productos.id', '=', 'producto_codigos.producto_id')
            ->where('producto_codigos.codigo_barras', $codigo)
            ->where('producto_codigos.comedor_id', '!=', $comedor->id)
            ->select('productos.nombre', 'producto_codigos.marca', 'productos.categoria_id', 'productos.unidad_medida_id')
            ->selectRaw('COUNT(*) AS veces, MAX(producto_codigos.updated_at) AS ultima')
            ->groupBy('productos.nombre', 'producto_codigos.marca', 'productos.categoria_id', 'productos.unidad_medida_id')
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

    /** E1 de CU-18: un código de barras es de un solo producto dentro del comedor. */
    private function exigirCodigoLibre(Comedor $comedor, ?string $codigo): void
    {
        if ($codigo === null || $codigo === '') {
            return;
        }

        $otro = ProductoCodigo::where('comedor_id', $comedor->id)->where('codigo_barras', $codigo)
            ->with('producto')->first();

        if ($otro) {
            throw new ErrorDeNegocio('codigo_repetido',
                "Ese código ya es de {$otro->producto->nombre}. ¿Querés registrar un ingreso?", 409, 'codigo_barras');
        }
    }
}
