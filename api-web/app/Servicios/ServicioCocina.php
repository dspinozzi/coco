<?php

namespace App\Servicios;

use App\Enums\EstadoMenu;
use App\Enums\TipoMovimiento;
use App\Excepciones\ErrorDeNegocio;
use App\Models\Comedor;
use App\Models\Consumo;
use App\Models\MenuProgramado;
use App\Models\Producto;
use App\Models\Receta;
use App\Models\Usuario;
use App\Soporte\Cantidad;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Lo que pasa en la cocina (Etapa 5, entrega 2):
 *  - CU-03 Menú del día: qué hay que cocinar, con cantidades escaladas y stock.
 *  - CU-04 Confirmar: registrar lo que se cocinó y descontar el stock.
 *  - CU-04 FA2 Cambiar la receta del día, FA3 cocinar sin programar y
 *    FA4 "no se cocina hoy".
 *
 * La regla más importante es RN-07: confirmar es TODO O NADA. El consumo,
 * sus líneas, los movimientos de stock, los saldos y el estado del menú se
 * graban en una sola transacción. Si algo falla, no queda nada a medias.
 * Y cada confirmación trae una "clave de idempotencia" (un UUID que genera
 * la app): si la conexión se corta y la app reintenta con la misma clave,
 * el servidor devuelve lo que ya había grabado sin descontar dos veces.
 */
class ServicioCocina
{
    /** Hasta cuántos días atrás confirman Cocina y Planificación (S-9). */
    public const DIAS_PARA_CONFIRMAR = 7;

    public function __construct(
        private ServicioStock $stock,
        private ServicioAvisos $avisos,
        private ServicioRecetas $recetas,
    ) {}

    // ------------------------------------------------------------------
    // CU-03 Menú del día
    // ------------------------------------------------------------------

    /** Menús no cancelados de una fecha, en el orden de los turnos. */
    public function menusDelDia(Comedor $comedor, Carbon $fecha): Collection
    {
        return $comedor->menus()->vigentes()
            ->whereDate('fecha', $fecha->toDateString())
            ->with(['turno', 'receta.ingredientes.producto.unidad', 'receta.ingredientes.producto.comedor',
                'recetaOriginal', 'consumo.detalles.producto.unidad', 'consumo.detalles.reemplaza', 'consumo.usuario'])
            ->get()
            ->sortBy(fn (MenuProgramado $m) => $m->turno->orden)
            ->values();
    }

    /**
     * Ingredientes de la receta escalados a unas porciones (RN-04), con el
     * stock de hoy y el semáforo: verde alcanza; amarillo alcanza pero queda
     * bajo el mínimo; rojo no alcanza.
     *
     * @return array<int, array{producto: Producto, teorica: int, stock: int, semaforo: string}>
     *                                                                                           (indexado por producto_id, cantidades en milésimas)
     */
    public function ingredientesEscalados(Receta $receta, int $porciones): array
    {
        $receta->loadMissing('ingredientes.producto.unidad');
        $resultado = [];

        foreach ($receta->ingredientes as $ingrediente) {
            $producto = $ingrediente->producto;
            $teorica = Cantidad::escalar(Cantidad::aMilesimas($ingrediente->cantidad), $porciones,
                $receta->porciones_base, $producto->unidad->entera);
            $stock = Cantidad::aMilesimas($producto->stock_actual);

            $resultado[$producto->id] = [
                'producto' => $producto,
                'teorica' => $teorica,
                'stock' => $stock,
                'semaforo' => $this->semaforo($stock, $teorica, Cantidad::aMilesimas($producto->stock_minimo)),
            ];
        }

        return $resultado;
    }

    /**
     * ¿Esta persona puede confirmar (o marcar "no se cocinó") este menú hoy?
     * Devuelve null si puede, o el motivo si no puede. Lo usan las pantallas
     * para mostrar u ocultar los botones y el servicio para validar.
     */
    public function motivoParaNoConfirmar(MenuProgramado $menu, bool $puedeConfirmar, bool $puedeConfirmarViejos): ?string
    {
        return match (true) {
            ! $puedeConfirmar => 'No tenés permiso para confirmar menús.',
            $menu->estado !== EstadoMenu::Programado => 'Este menú ya está '.mb_strtolower($menu->estado->nombre()).'.',
            $menu->fecha->gt(today()) => 'Todavía no es el día de este menú.',
            $menu->fecha->lt(today()->subDays(self::DIAS_PARA_CONFIRMAR)) && ! $puedeConfirmarViejos => 'Pasaron más de '.self::DIAS_PARA_CONFIRMAR.' días: solo el Administrador puede confirmarlo.',
            default => null,
        };
    }

    // ------------------------------------------------------------------
    // CU-04 Confirmar
    // ------------------------------------------------------------------

    /**
     * Confirma el menú y descuenta el stock.
     *
     * Además de los ingredientes de la receta, las líneas pueden traer
     * productos que la receta no pedía (RN-20, 17/12): un reemplazo ("Usé
     * otro", con reemplaza_producto_id) o un agregado. Con
     * "guardar_como_receta" lo cocinado queda además como receta nueva.
     *
     * @param  array{clave_idempotencia: string, porciones_reales: int, motivo?: ?string, confirmar_sin_stock?: bool, guardar_como_receta?: ?string, lineas: array<array{producto_id: int, cantidad_real: string, reemplaza_producto_id?: ?int}>}  $datos
     * @return array{0: Consumo, 1: bool} el consumo y si es nuevo (false = era un reintento)
     */
    public function confirmar(MenuProgramado $menu, Usuario $usuario, array $datos, bool $puedeConfirmarViejos): array
    {
        // RN-07: si esta clave ya se grabó, es un reintento (se cortó la conexión).
        $previo = $this->consumoPorClave($datos['clave_idempotencia']);
        if ($previo) {
            return [$this->deEsteMenu($previo, $menu), false];
        }

        try {
            $consumo = $this->grabarConfirmacion($menu, $usuario, $datos, $puedeConfirmarViejos);

            // Avisos, ya fuera de la transacción: se cierra "sin confirmar"
            // (CU-08 paso 5) y, si se cocinó sin programar, se avisa (CU-06).
            ServicioAvisos::sinFallar(function () use ($consumo, $usuario) {
                $menu = $consumo->menu()->firstOrFail();
                $this->avisos->cerrarSinConfirmar($menu);
                if ($menu->no_planificado) {
                    $this->avisos->avisarCambioDeMenu($menu, $usuario);
                }
                // Se usó otro producto o se agregó algo: el stock esperado cambió.
                if ($consumo->detalles->contains(fn ($d) => $d->esExtra())) {
                    $this->avisos->avisarCambioDeIngredientes($menu, $consumo, $usuario);
                }
            });

            return [$consumo, true];
        } catch (QueryException $e) {
            // Dos pedidos con la misma clave al mismo tiempo: el segundo choca
            // con la clave única y se responde con lo que grabó el primero.
            $previo = $this->consumoPorClave($datos['clave_idempotencia']);
            if ($previo) {
                return [$this->deEsteMenu($previo, $menu), false];
            }
            throw $e;
        }
    }

    private function grabarConfirmacion(MenuProgramado $menu, Usuario $usuario, array $datos, bool $puedeConfirmarViejos): Consumo
    {
        return DB::transaction(function () use ($menu, $usuario, $datos, $puedeConfirmarViejos) {
            // 8.1 Bloquear el menú y verificar que siga en Programado (E2).
            $menu = MenuProgramado::whereKey($menu->id)->lockForUpdate()->firstOrFail();
            $this->exigirConfirmable($menu, $puedeConfirmarViejos);

            $porciones = (int) $datos['porciones_reales'];
            $receta = $menu->receta()->with('ingredientes.producto.unidad')->firstOrFail();
            $teoricas = $this->ingredientesEscalados($receta, $porciones);
            [$reales, $extras] = $this->validarLineas($menu, $teoricas, $datos['lineas']);

            // Se bloquean los productos en orden de id: si dos cocinas confirman
            // a la vez, se esperan en el mismo orden y no se traban entre sí.
            $productos = Producto::whereIn('id', array_merge(array_keys($teoricas), array_keys($extras)))->orderBy('id')
                ->lockForUpdate()->with('unidad')->get()->keyBy('id');

            // E1: lo que se usó supera lo registrado. Se avisa antes de grabar
            // salvo que la persona haya elegido "Confirmar igual".
            $faltan = [];
            $usados = $reales + array_map(fn ($e) => $e['real'], $extras);
            foreach ($usados as $productoId => $real) {
                $stock = Cantidad::aMilesimas($productos[$productoId]->stock_actual);
                if ($real > $stock) {
                    $faltan[] = $productos[$productoId]->nombre.' (hay '.$productos[$productoId]->stockParaMostrar().')';
                }
            }
            if ($faltan !== [] && empty($datos['confirmar_sin_stock'])) {
                throw new ErrorDeNegocio('stock_insuficiente',
                    'No alcanza el stock registrado de: '.implode(', ', $faltan).'. Corregí la cantidad o confirmá igual.', 409);
            }

            // 8.2 El consumo y sus líneas.
            $consumo = new Consumo([
                'porciones_reales' => $porciones,
                'motivo' => $datos['motivo'] ?? null,
                'clave_idempotencia' => $datos['clave_idempotencia'],
            ]);
            $consumo->menu_programado_id = $menu->id;
            $consumo->confirmado_por = $usuario->id;
            $consumo->confirmado_at = now();
            $consumo->save();

            $observacion = "{$receta->nombre} · {$menu->turno->nombre} del {$menu->fecha->format('d/m')}";

            // Primero los ingredientes de la receta y después los reemplazos y agregados.
            $lineas = [];
            foreach ($teoricas as $productoId => $linea) {
                $lineas[] = [$productoId, $linea['teorica'], $reales[$productoId], null];
            }
            foreach ($extras as $productoId => $extra) {
                $lineas[] = [$productoId, null, $extra['real'], $extra['reemplaza']];
            }

            foreach ($lineas as [$productoId, $teorica, $real, $reemplaza]) {
                $producto = $productos[$productoId];
                $stock = Cantidad::aMilesimas($producto->stock_actual);
                $descontado = min($real, $stock);

                $detalle = $consumo->detalles()->create([
                    'producto_id' => $productoId,
                    'reemplaza_producto_id' => $reemplaza,
                    'cantidad_teorica' => $teorica === null ? null : Cantidad::aTexto($teorica),
                    'cantidad_real' => Cantidad::aTexto($real),
                    'cantidad_sin_stock' => Cantidad::aTexto($real - $descontado),
                ]);

                // 8.3 Un movimiento "consumo" por producto con algo para
                // descontar. El stock nunca queda negativo (RN-18): si se usó
                // más de lo registrado, queda en 0 y el resto es "sin stock".
                if ($descontado > 0) {
                    $nota = match (true) {
                        $reemplaza !== null => $observacion.' (en lugar de '.$productos[$reemplaza]->nombre.')',
                        $teorica === null => $observacion.' (agregado)',
                        default => $observacion,
                    };
                    $this->stock->registrar($producto, TipoMovimiento::Consumo, -$descontado, $usuario,
                        null, $nota, $detalle->id);
                }
            }

            // 8.4 El menú pasa a Confirmado.
            $menu->forceFill(['estado' => EstadoMenu::Confirmado])->save();

            // Opcional: lo que se cocinó queda como receta nueva (con lo usado
            // de verdad, para las porciones cocinadas). Va en la misma
            // transacción: si el nombre ya existe, no se confirma nada y la
            // persona elige otro nombre.
            $recetaNueva = null;
            $nombre = trim($datos['guardar_como_receta'] ?? '');
            if ($nombre !== '') {
                $ingredientes = collect($lineas)->filter(fn ($l) => $l[2] > 0)
                    ->map(fn ($l) => ['producto_id' => $l[0], 'cantidad' => Cantidad::aTexto($l[2])])->values()->all();
                $recetaNueva = $this->recetas->crear($menu->comedor, $usuario, [
                    'nombre' => $nombre,
                    'porciones_base' => $porciones,
                    'descripcion' => "Variante de {$receta->nombre}, cocinada el {$menu->fecha->format('d/m/Y')}.",
                    'ingredientes' => $ingredientes,
                ]);
            }

            $consumo->load(['detalles.producto.unidad', 'detalles.reemplaza', 'usuario']);
            $consumo->setRelation('recetaNueva', $recetaNueva);

            return $consumo;
        });
    }

    /**
     * RN-20 (actualizada el 17/12):
     *  - Ingredientes de la receta: cantidad real entre 0 y la teórica. Para
     *    usar más, se suben las porciones. Si no viene, se toma como quitado.
     *  - "Usé otro" (reemplazo): un producto que no está en la receta, con
     *    reemplaza_producto_id = el ingrediente de la receta que reemplaza.
     *    Su cantidad es libre (es otro producto: 1 kg de carne no tiene por
     *    qué ser 1 kg de pollo). El ingrediente reemplazado puede seguir con
     *    una parte (reemplazo parcial) o en 0.
     *  - Agregado: un producto que no está en la receta, sin reemplazo.
     * Reemplazos y agregados: productos activos del comedor y cantidad > 0.
     *
     * Devuelve [reales de la receta, extras], ambos por producto_id y en milésimas.
     *
     * @return array{0: array<int, int>, 1: array<int, array{real: int, reemplaza: ?int}>}
     */
    private function validarLineas(MenuProgramado $menu, array $teoricas, array $lineas): array
    {
        $reales = array_fill_keys(array_keys($teoricas), 0);
        $extras = [];

        foreach ($lineas as $linea) {
            $id = (int) $linea['producto_id'];
            $reemplaza = isset($linea['reemplaza_producto_id']) ? (int) $linea['reemplaza_producto_id'] : null;
            $real = Cantidad::aMilesimas($linea['cantidad_real']);
            if ($real < 0) {
                throw new ErrorDeNegocio('cantidad_invalida', 'Las cantidades no pueden ser negativas.', 422, 'lineas');
            }

            if (array_key_exists($id, $teoricas)) {
                if ($reemplaza !== null) {
                    throw new ErrorDeNegocio('reemplazo_invalido',
                        "{$teoricas[$id]['producto']->nombre} ya está en la receta: no puede reemplazar a otro ingrediente.", 422, 'lineas');
                }
                if ($real > $teoricas[$id]['teorica']) {
                    $nombre = $teoricas[$id]['producto']->nombre;
                    throw new ErrorDeNegocio('mas_que_la_receta',
                        "{$nombre}: no se puede usar más de lo que pide la receta. Para usar más, aumentá las porciones.", 422, 'lineas');
                }
                $reales[$id] = $real;

                continue;
            }

            // Un producto que la receta no pedía.
            $producto = Producto::where('comedor_id', $menu->comedor_id)->where('activo', true)->find($id);
            if (! $producto) {
                throw new ErrorDeNegocio('producto_invalido', 'Uno de los productos no existe o está dado de baja.', 422, 'lineas');
            }
            if ($reemplaza !== null && ! array_key_exists($reemplaza, $teoricas)) {
                throw new ErrorDeNegocio('reemplazo_invalido',
                    "{$producto->nombre} reemplaza a un producto que no está en la receta.", 422, 'lineas');
            }
            if ($real === 0) {
                throw new ErrorDeNegocio('cantidad_invalida', "Escribí cuánto se usó de {$producto->nombre}.", 422, 'lineas');
            }
            $extras[$id] = ['real' => $real, 'reemplaza' => $reemplaza];
        }

        return [$reales, $extras];
    }

    // ------------------------------------------------------------------
    // CU-04 FA2, FA3 y FA4
    // ------------------------------------------------------------------

    /**
     * FA2 Cambiar la receta del día. Se guarda la receta ORIGINAL (la que
     * estaba planificada), quién cambió y por qué. Si se cambia dos veces,
     * la original sigue siendo la del plan. Después se avisa al equipo (CU-06).
     */
    public function cambiarReceta(MenuProgramado $menu, Usuario $usuario, int $recetaId, string $motivo): MenuProgramado
    {
        $menu = DB::transaction(function () use ($menu, $usuario, $recetaId, $motivo) {
            $menu = MenuProgramado::whereKey($menu->id)->lockForUpdate()->firstOrFail();
            if ($menu->estado !== EstadoMenu::Programado || $menu->fecha->gt(today())) {
                throw new ErrorDeNegocio('estado_invalido', 'Solo se puede cambiar un menú de hoy (o pasado) que no se confirmó.', 409);
            }

            $receta = Receta::where('comedor_id', $menu->comedor_id)->where('activo', true)->find($recetaId);
            if (! $receta) {
                throw new ErrorDeNegocio('receta_invalida', 'La receta no existe o está desactivada.', 422, 'receta_id');
            }
            if ($receta->id === $menu->receta_id) {
                throw new ErrorDeNegocio('misma_receta', 'Esa ya es la receta del menú.', 422, 'receta_id');
            }

            $menu->forceFill([
                'receta_original_id' => $menu->receta_original_id ?? $menu->receta_id,
                'receta_id' => $receta->id,
                'motivo_cambio' => $motivo,
                'cambiado_por' => $usuario->id,
            ])->save();

            return $menu;
        });

        ServicioAvisos::sinFallar(fn () => $this->avisos->avisarCambioDeMenu($menu, $usuario));

        return $menu;
    }

    /** FA4 "No se cocina hoy": el menú queda No realizado y el stock no cambia. */
    public function marcarNoRealizado(MenuProgramado $menu, Usuario $usuario, string $motivo, bool $puedeConfirmarViejos): MenuProgramado
    {
        $menu = DB::transaction(function () use ($menu, $usuario, $motivo, $puedeConfirmarViejos) {
            $menu = MenuProgramado::whereKey($menu->id)->lockForUpdate()->firstOrFail();
            $this->exigirConfirmable($menu, $puedeConfirmarViejos);

            $menu->forceFill([
                'estado' => EstadoMenu::NoRealizado,
                'no_realizado_por' => $usuario->id,
                'no_realizado_at' => now(),
                'motivo_no_realizado' => $motivo,
            ])->save();

            return $menu;
        });

        // CU-06 (no se cocinó) y cierre del aviso de CU-08 (FA1).
        ServicioAvisos::sinFallar(function () use ($menu, $usuario) {
            $this->avisos->cerrarSinConfirmar($menu);
            $this->avisos->avisarCambioDeMenu($menu, $usuario);
        });

        return $menu;
    }

    /**
     * FA3 Cocinar sin menú programado: crea un menú para HOY marcado "no
     * planificado", en un turno que hoy no tenga menú (RN-11).
     */
    public function cocinarSinProgramar(Comedor $comedor, int $recetaId, int $turnoId, int $porciones): MenuProgramado
    {
        $receta = $comedor->recetas()->where('activo', true)->find($recetaId);
        if (! $receta) {
            throw new ErrorDeNegocio('receta_invalida', 'La receta no existe o está desactivada.', 422, 'receta_id');
        }
        $turno = $comedor->turnos()->where('activo', true)->find($turnoId);
        if (! $turno) {
            throw new ErrorDeNegocio('turno_invalido', 'El turno no existe o está desactivado.', 422, 'turno_id');
        }

        return DB::transaction(function () use ($comedor, $receta, $turno, $porciones) {
            $ocupado = MenuProgramado::vigentes()->where('turno_id', $turno->id)
                ->whereDate('fecha', today())->lockForUpdate()->exists();
            if ($ocupado) {
                throw new ErrorDeNegocio('turno_ocupado', "El {$turno->nombre} de hoy ya tiene menú.", 409, 'turno_id');
            }

            $menu = new MenuProgramado([
                'turno_id' => $turno->id,
                'fecha' => today(),
                'receta_id' => $receta->id,
                'porciones_estimadas' => $porciones,
            ]);
            $menu->comedor_id = $comedor->id;
            $menu->no_planificado = true;
            $menu->estado = EstadoMenu::Programado;
            $menu->save();

            return $menu;
        });
    }

    // ------------------------------------------------------------------
    // Ayudas internas
    // ------------------------------------------------------------------

    private function exigirConfirmable(MenuProgramado $menu, bool $puedeConfirmarViejos): void
    {
        if ($menu->estado === EstadoMenu::Confirmado) {
            // E2: alguien se adelantó. Se dice quién y a qué hora.
            $consumo = $menu->consumo()->with('usuario')->first();
            $quien = $consumo ? " por {$consumo->usuario->nombre} a las {$consumo->confirmado_at->format('H:i')}" : '';
            throw new ErrorDeNegocio('ya_confirmado', "Este menú ya fue confirmado{$quien}.", 409);
        }

        $motivo = $this->motivoParaNoConfirmar($menu, true, $puedeConfirmarViejos);
        if ($motivo !== null) {
            throw new ErrorDeNegocio('estado_invalido', $motivo, 409);
        }
    }

    private function consumoPorClave(string $clave): ?Consumo
    {
        return Consumo::where('clave_idempotencia', $clave)->with(['detalles.producto.unidad', 'detalles.reemplaza', 'usuario'])->first();
    }

    /** Una clave usada para OTRO menú es un error de la app, no un reintento. */
    private function deEsteMenu(Consumo $consumo, MenuProgramado $menu): Consumo
    {
        if ($consumo->menu_programado_id !== $menu->id) {
            throw new ErrorDeNegocio('clave_repetida', 'Esa clave de confirmación ya se usó para otro menú.', 409);
        }

        return $consumo;
    }

    private function semaforo(int $stock, int $necesario, int $minimo): string
    {
        return match (true) {
            $stock < $necesario => 'rojo',
            $stock - $necesario < $minimo => 'amarillo',
            default => 'verde',
        };
    }
}
