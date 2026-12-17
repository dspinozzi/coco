<?php

namespace App\Servicios;

use App\Enums\CodigoRol;
use App\Enums\EstadoMembresia;
use App\Enums\EstadoMenu;
use App\Enums\TipoAviso;
use App\Excepciones\ErrorDeNegocio;
use App\Jobs\EnviarPush;
use App\Models\Comedor;
use App\Models\Consumo;
use App\Models\Membresia;
use App\Models\MenuProgramado;
use App\Models\Notificacion;
use App\Models\Producto;
use App\Models\Usuario;
use App\Soporte\Cantidad;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Avisos del comedor (CU-05 a CU-08 automáticos, CU-24 manual) y las
 * preferencias de cada persona (CU-25, RN-10).
 *
 * Regla general: un aviso NUNCA debe hacer fallar la operación que lo
 * originó. Por eso los avisos se generan después de que la transacción
 * principal se grabó (ver ServicioStock::registrar y ServicioCocina), y si
 * algo falla acá se registra en el log y la operación sigue (CU-05 E1).
 */
class ServicioAvisos
{
    public function __construct(private ServicioPush $push) {}

    /** Días hacia adelante en los que se buscan menús que usan un producto con stock bajo (CU-05 paso 4). */
    public const DIAS_PROXIMOS_MENUS = 7;

    // ------------------------------------------------------------------
    // CU-05 Alerta de stock bajo
    // ------------------------------------------------------------------

    /**
     * Revisa el stock de un producto después de un movimiento y abre,
     * actualiza o cierra su alerta. Como máximo una alerta abierta por
     * producto (RN-09, la garantiza también la base con una clave única).
     *
     * "Bajo" usa la misma regla que el semáforo de stock (Producto::indicador):
     * así el aviso y el color de la pantalla nunca se contradicen.
     */
    public function revisarStock(int $productoId): void
    {
        $producto = Producto::with(['unidad', 'comedor'])->find($productoId);
        if (! $producto) {
            return;
        }
        $abierta = Notificacion::where('producto_id', $producto->id)
            ->whereIn('tipo', [TipoAviso::StockBajo, TipoAviso::SinStock])
            ->abiertas()->first();

        $estado = $producto->activo ? $producto->indicador() : 'normal';
        if ($estado === 'normal') {
            // FA2: el stock volvió sobre el mínimo (o el producto se dio de baja).
            $abierta?->forceFill(['cerrada_at' => now()])->save();

            return;
        }

        $tipo = $estado === 'sin_stock' ? TipoAviso::SinStock : TipoAviso::StockBajo;
        $titulo = $tipo === TipoAviso::SinStock ? "Sin stock: {$producto->nombre}" : "Stock bajo: {$producto->nombre}";
        $mensaje = $this->mensajeStock($producto, $tipo);

        if ($abierta) {
            // FA1: se actualiza la misma alerta y vuelve a quedar sin leer.
            if ($abierta->mensaje === $mensaje && $abierta->tipo === $tipo) {
                return;
            }
            $abierta->forceFill(['tipo' => $tipo, 'titulo' => $titulo, 'mensaje' => $mensaje, 'actualizada_at' => now()])->save();
            $this->repartir($abierta, $this->destinatarios($producto->comedor, $tipo));

            return;
        }

        $aviso = Notificacion::create([
            'comedor_id' => $producto->comedor_id,
            'tipo' => $tipo,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'producto_id' => $producto->id,
        ]);
        $this->repartir($aviso, $this->destinatarios($producto->comedor, $tipo));
    }

    /** "Quedan 1 kg de Arroz (mínimo 5 kg). Se necesita para: Arroz con pollo (miércoles 23/12)." */
    private function mensajeStock(Producto $producto, TipoAviso $tipo): string
    {
        $unidad = $producto->unidad->codigo;
        $mensaje = $tipo === TipoAviso::SinStock
            ? "No queda {$producto->nombre}."
            : 'Quedan '.Cantidad::paraMostrar(Cantidad::aMilesimas($producto->stock_actual))." {$unidad} de {$producto->nombre}"
                .' (mínimo '.Cantidad::paraMostrar(Cantidad::aMilesimas($producto->stock_minimo))." {$unidad}).";

        // Paso 4: los próximos menús que lo usan, para que se sepa la urgencia.
        $menus = MenuProgramado::vigentes()
            ->where('comedor_id', $producto->comedor_id)
            ->where('estado', EstadoMenu::Programado)
            ->whereBetween('fecha', [today()->toDateString(), today()->addDays(self::DIAS_PROXIMOS_MENUS)->toDateString()])
            ->whereHas('receta.ingredientes', fn ($q) => $q->where('producto_id', $producto->id))
            ->with('receta')->orderBy('fecha')->limit(5)->get();
        if ($menus->isNotEmpty()) {
            $mensaje .= ' Se necesita para: '.$menus->map(fn (MenuProgramado $m) => "{$m->receta->nombre} (".self::dia($m->fecha).')')->join(', ').'.';
        }

        return $mensaje;
    }

    // ------------------------------------------------------------------
    // CU-06 Cambio de menú (y cierre de CU-08)
    // ------------------------------------------------------------------

    /**
     * Avisa al equipo que lo cocinado no coincide con lo programado (RN-08):
     * cambio de receta, "no se cocinó" o cocinado sin programación. No le
     * llega a quien hizo el cambio.
     */
    public function avisarCambioDeMenu(MenuProgramado $menu, Usuario $autor): void
    {
        $menu->loadMissing(['turno', 'receta', 'recetaOriginal', 'comedor', 'consumo']);
        $cuando = $menu->turno->nombre.' del '.self::dia($menu->fecha);
        $quien = $autor->nombreCompleto();

        [$tipo, $titulo, $mensaje] = match (true) {
            $menu->estado === EstadoMenu::NoRealizado => [
                TipoAviso::MenuNoRealizado,
                "No se cocinó: {$cuando}",
                "{$quien} marcó que el {$cuando} ({$menu->receta->nombre}) no se cocinó. Motivo: {$menu->motivo_no_realizado}",
            ],
            (bool) $menu->no_planificado => [
                TipoAviso::MenuCambiado,
                "Se cocinó sin programar: {$cuando}",
                "{$quien} cocinó {$menu->receta->nombre} en el {$cuando}, que no estaba programado"
                    .($menu->consumo ? " ({$menu->consumo->porciones_reales} porciones)." : '.'),
            ],
            default => [
                TipoAviso::MenuCambiado,
                "Cambio de menú: {$cuando}",
                "{$quien} cambió el {$cuando}: {$menu->receta->nombre} en lugar de "
                    .($menu->recetaOriginal?->nombre ?? 'lo programado').". Motivo: {$menu->motivo_cambio}",
            ],
        };

        $aviso = Notificacion::create([
            'comedor_id' => $menu->comedor_id,
            'tipo' => $tipo,
            'titulo' => $titulo,
            'mensaje' => mb_substr($mensaje, 0, 1000),
            'menu_programado_id' => $menu->id,
            'creada_por' => $autor->id,
        ]);
        $this->repartir($aviso, $this->destinatarios($menu->comedor, $tipo)->reject(fn ($id) => $id === $autor->id));
    }

    /**
     * CU-06 (17/12): al confirmar se usó otro producto en lugar de un
     * ingrediente, o se agregó uno que la receta no tenía. Se avisa a los
     * mismos roles que un cambio de menú, porque cambia el stock que el
     * planificador y el encargado de stock esperaban.
     * Ej.: "Marta cocinó el Almuerzo del martes 16/03 (Pollo con arroz) con
     * Carne en lugar de Pollo y agregó Cebolla."
     */
    public function avisarCambioDeIngredientes(MenuProgramado $menu, Consumo $consumo, Usuario $autor): void
    {
        $menu->loadMissing(['turno', 'receta', 'comedor']);
        $consumo->loadMissing(['detalles.producto', 'detalles.reemplaza']);
        $extras = $consumo->detalles->filter(fn ($d) => $d->esExtra());
        if ($extras->isEmpty()) {
            return;
        }

        $cuando = $menu->turno->nombre.' del '.self::dia($menu->fecha);
        $reemplazos = $extras->filter(fn ($d) => $d->reemplaza_producto_id !== null)
            ->map(fn ($d) => "{$d->producto->nombre} en lugar de {$d->reemplaza->nombre}")->values()->all();
        $agregados = $extras->filter(fn ($d) => $d->reemplaza_producto_id === null)
            ->map(fn ($d) => $d->producto->nombre)->values()->all();

        $partes = [];
        if ($reemplazos) {
            $partes[] = 'con '.$this->enumerar($reemplazos);
        }
        if ($agregados) {
            $partes[] = 'agregó '.$this->enumerar($agregados);
        }

        $aviso = Notificacion::create([
            'comedor_id' => $menu->comedor_id,
            'tipo' => TipoAviso::MenuCambiado,
            'titulo' => "Cambio de ingredientes: {$cuando}",
            'mensaje' => mb_substr("{$autor->nombreCompleto()} cocinó el {$cuando} ({$menu->receta->nombre}) "
                .implode(' y ', $partes).'.', 0, 1000),
            'menu_programado_id' => $menu->id,
            'creada_por' => $autor->id,
        ]);
        $this->repartir($aviso, $this->destinatarios($menu->comedor, TipoAviso::MenuCambiado)->reject(fn ($id) => $id === $autor->id));
    }

    /** "A, B y C". */
    private function enumerar(array $cosas): string
    {
        $ultima = array_pop($cosas);

        return $cosas ? implode(', ', $cosas).' y '.$ultima : $ultima;
    }

    /** CU-08 paso 5: al confirmarse o marcarse No realizado, el aviso "sin confirmar" se cierra para todos. */
    public function cerrarSinConfirmar(MenuProgramado $menu): void
    {
        Notificacion::where('menu_programado_id', $menu->id)
            ->where('tipo', TipoAviso::MenuSinConfirmar)->abiertas()
            ->update(['cerrada_at' => now()]);
    }

    // ------------------------------------------------------------------
    // CU-07 y CU-08: tarea diaria (comando coco:avisos-diarios)
    // ------------------------------------------------------------------

    /** Corre los dos avisos diarios de un comedor. Devuelve cuántos avisos creó o actualizó. */
    public function avisosDiarios(Comedor $comedor): int
    {
        return $this->avisarPorVencer($comedor) + $this->avisarSinConfirmar($comedor);
    }

    /**
     * CU-07: un único aviso por comedor y por día con los productos que
     * vencen dentro de los próximos N días y, aparte, los ya vencidos.
     */
    public function avisarPorVencer(Comedor $comedor): int
    {
        if (! $comedor->alerta_vencimiento) {
            return 0; // FA1: apagado para todo el comedor
        }
        $yaHoy = Notificacion::where('comedor_id', $comedor->id)->where('tipo', TipoAviso::PorVencer)
            ->where('created_at', '>=', today())->exists();
        if ($yaHoy) {
            return 0; // como máximo uno por día
        }

        $productos = $comedor->productos()->activos()->with('unidad')
            ->where('stock_actual', '>', 0)->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<=', today()->addDays($comedor->dias_aviso_vencimiento))
            ->orderBy('fecha_vencimiento')->get();
        if ($productos->isEmpty()) {
            return 0; // FA3: nada por vencer
        }

        $texto = fn (Producto $p) => "{$p->nombre} {$p->stockParaMostrar()} (".
            ($p->fecha_vencimiento->lt(today()) ? 'venció' : 'vence').' el '.$p->fecha_vencimiento->format('d/m').')';
        [$vencidos, $porVencer] = $productos->partition(fn (Producto $p) => $p->fecha_vencimiento->lt(today()));
        $partes = [];
        if ($porVencer->isNotEmpty()) {
            $partes[] = 'Por vencer: '.$porVencer->map($texto)->join(', ').'.';
        }
        if ($vencidos->isNotEmpty()) {
            $partes[] = 'Vencidos (registrá la merma): '.$vencidos->map($texto)->join(', ').'.';
        }

        $aviso = Notificacion::create([
            'comedor_id' => $comedor->id,
            'tipo' => TipoAviso::PorVencer,
            'titulo' => 'Productos por vencer',
            'mensaje' => mb_substr(implode(' ', $partes), 0, 1000),
        ]);
        $this->repartir($aviso, $this->destinatarios($comedor, TipoAviso::PorVencer));

        return 1;
    }

    /**
     * CU-08: un aviso por cada menú de un día pasado que sigue en Programado.
     * Si ya existe, se renueva una vez por día (vuelve a quedar sin leer).
     * Desde el día 8 solo puede resolverlo el Administrador, así que el
     * aviso queda solo para él (FA2).
     */
    public function avisarSinConfirmar(Comedor $comedor): int
    {
        if (! $comedor->alerta_menu_sin_confirmar) {
            return 0;
        }
        $menus = $comedor->menus()->vigentes()->where('estado', EstadoMenu::Programado)
            ->whereDate('fecha', '<', today())->with(['turno', 'receta'])->get();

        $cantidad = 0;
        foreach ($menus as $menu) {
            $viejo = $menu->fecha->lt(today()->subDays(ServicioCocina::DIAS_PARA_CONFIRMAR));
            $destinatarios = $this->destinatarios($comedor, TipoAviso::MenuSinConfirmar,
                $viejo ? [CodigoRol::Admin] : null);
            $mensaje = "El menú {$menu->receta->nombre} ({$menu->turno->nombre}, ".self::dia($menu->fecha).') no se confirmó. ¿Se cocinó?'
                .($viejo ? ' Pasaron más de '.ServicioCocina::DIAS_PARA_CONFIRMAR.' días: solo el Administrador puede resolverlo.' : '');

            $aviso = Notificacion::where('menu_programado_id', $menu->id)
                ->where('tipo', TipoAviso::MenuSinConfirmar)->abiertas()->first();
            if ($aviso) {
                if ($aviso->fechaHora()->gte(today())) {
                    continue; // ya se avisó hoy
                }
                $aviso->forceFill(['mensaje' => $mensaje, 'actualizada_at' => now()])->save();
                if ($viejo) {
                    // Se saca a quienes ya no pueden resolverlo.
                    DB::table('notificacion_destinatarios')->where('notificacion_id', $aviso->id)
                        ->whereNotIn('usuario_id', $destinatarios->all())->delete();
                }
            } else {
                $aviso = Notificacion::create([
                    'comedor_id' => $comedor->id,
                    'tipo' => TipoAviso::MenuSinConfirmar,
                    'titulo' => 'Menú sin confirmar: '.self::dia($menu->fecha),
                    'mensaje' => $mensaje,
                    'menu_programado_id' => $menu->id,
                ]);
            }
            $this->repartir($aviso, $destinatarios);
            $cantidad++;
        }

        return $cantidad;
    }

    // ------------------------------------------------------------------
    // CU-24 Aviso manual
    // ------------------------------------------------------------------

    /**
     * Reparte un aviso escrito por una persona a todo el comedor, a algunos
     * roles o a personas puntuales, salvo a quien lo envía. No se puede
     * apagar (RN-10).
     *
     * @param  array<string>  $roles  códigos de rol
     * @param  array<int>  $usuarios  ids de personas del comedor
     * @return array{0: Notificacion, 1: int} el aviso y a cuántas personas llegó
     */
    public function enviarManual(Comedor $comedor, Usuario $autor, string $titulo, string $mensaje, array $roles = [], array $usuarios = []): array
    {
        $miembros = $comedor->membresiasActivas()->with('roles')->get();
        if ($roles || $usuarios) {
            $miembros = $miembros->filter(fn (Membresia $m) => in_array($m->usuario_id, $usuarios)
                || array_intersect($m->codigosDeRol(), $roles));
        }
        $ids = $miembros->pluck('usuario_id')->reject(fn ($id) => $id === $autor->id)->unique()->values();
        if ($ids->isEmpty()) {
            throw new ErrorDeNegocio('sin_destinatarios', 'No hay nadie más con esos roles o personas en el comedor.', 422, 'roles');
        }

        $aviso = Notificacion::create([
            'comedor_id' => $comedor->id,
            'tipo' => TipoAviso::Manual,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'creada_por' => $autor->id,
        ]);
        $this->repartir($aviso, $ids);

        return [$aviso, $ids->count()];
    }

    // ------------------------------------------------------------------
    // CU-23 Bandeja
    // ------------------------------------------------------------------

    /** Consulta de la bandeja de una persona en un comedor: primero los no leídos, después los más nuevos. */
    public function bandeja(Comedor $comedor, Usuario $usuario, bool $soloNoLeidos = false)
    {
        return Notificacion::query()
            ->join('notificacion_destinatarios as d', 'd.notificacion_id', '=', 'notificaciones.id')
            ->where('d.usuario_id', $usuario->id)
            ->where('notificaciones.comedor_id', $comedor->id)
            ->when($soloNoLeidos, fn ($q) => $q->whereNull('d.leida_at'))
            ->select('notificaciones.*', 'd.leida_at')
            ->with(['autor', 'menu'])
            ->orderByRaw('CASE WHEN d.leida_at IS NULL THEN 0 ELSE 1 END')
            ->orderByRaw('COALESCE(notificaciones.actualizada_at, notificaciones.created_at) DESC')
            ->orderByDesc('notificaciones.id');
    }

    /** Número de la campana. */
    public function noLeidos(Comedor $comedor, Usuario $usuario): int
    {
        return DB::table('notificacion_destinatarios as d')
            ->join('notificaciones as n', 'n.id', '=', 'd.notificacion_id')
            ->where('d.usuario_id', $usuario->id)->where('n.comedor_id', $comedor->id)
            ->whereNull('d.leida_at')->count();
    }

    /** Marca un aviso (o todos, con $aviso null) como leído para esa persona. */
    public function marcarLeido(Comedor $comedor, Usuario $usuario, ?Notificacion $aviso = null): void
    {
        DB::table('notificacion_destinatarios')
            ->where('usuario_id', $usuario->id)->whereNull('leida_at')
            ->whereIn('notificacion_id', Notificacion::where('comedor_id', $comedor->id)
                ->when($aviso, fn ($q) => $q->whereKey($aviso->id))->select('id'))
            ->update(['leida_at' => now()]);
    }

    // ------------------------------------------------------------------
    // CU-25 Preferencias (RN-10)
    // ------------------------------------------------------------------

    /**
     * Los avisos automáticos que le corresponden a la persona por sus roles,
     * con su estado (sin fila = activado) y si el Administrador lo apagó
     * para todo el comedor (FA3).
     *
     * @return array<array{tipo: string, nombre: string, activo: bool, bloqueado_por_comedor: bool}>
     */
    public function preferencias(Membresia $membresia): array
    {
        $membresia->loadMissing(['roles', 'comedor']);
        $guardadas = DB::table('preferencias_notificacion')->where('membresia_id', $membresia->id)->pluck('activa', 'tipo');

        $lista = [];
        foreach (TipoAviso::configurables() as $tipo) {
            if (! $membresia->tieneAlgunRol($tipo->roles())) {
                continue;
            }
            $lista[] = [
                'tipo' => $tipo->value,
                'nombre' => $tipo->nombre(),
                'activo' => (bool) ($guardadas[$tipo->value] ?? true),
                'bloqueado_por_comedor' => $this->apagadoEnElComedor($membresia->comedor, $tipo),
            ];
        }

        return $lista;
    }

    /**
     * Guarda solo las diferencias con "todo activado": si la persona vuelve
     * a prender un aviso, se borra la fila.
     *
     * @param  array<string, bool>  $valores  tipo => activo
     */
    public function guardarPreferencias(Membresia $membresia, array $valores): void
    {
        $permitidos = array_column($this->preferencias($membresia), 'tipo');
        foreach ($valores as $tipo => $activo) {
            if (! in_array($tipo, $permitidos, true)) {
                continue; // un tipo que no le corresponde por su rol se ignora
            }
            $clave = ['membresia_id' => $membresia->id, 'tipo' => $tipo];
            if ($activo) {
                DB::table('preferencias_notificacion')->where($clave)->delete();
            } else {
                DB::table('preferencias_notificacion')->updateOrInsert($clave, ['activa' => false]);
            }
        }
    }

    private function apagadoEnElComedor(Comedor $comedor, TipoAviso $tipo): bool
    {
        return match ($tipo) {
            TipoAviso::PorVencer => ! $comedor->alerta_vencimiento,
            TipoAviso::MenuSinConfirmar => ! $comedor->alerta_menu_sin_confirmar,
            default => false,
        };
    }

    // ------------------------------------------------------------------
    // Reparto
    // ------------------------------------------------------------------

    /**
     * Ids de las personas activas del comedor que tienen alguno de los
     * roles del tipo de aviso y no lo apagaron en sus preferencias.
     *
     * @param  array<CodigoRol>|null  $roles  para restringir (CU-08 FA2: solo ADMIN)
     */
    public function destinatarios(Comedor $comedor, TipoAviso $tipo, ?array $roles = null): Collection
    {
        $apagados = DB::table('preferencias_notificacion')->where('tipo', $tipo->value)->where('activa', false)->pluck('membresia_id');

        return $comedor->membresias()->where('estado', EstadoMembresia::Activo)
            ->whereNotIn('id', $apagados)
            ->whereHas('roles', fn ($q) => $q->whereIn('codigo', array_map(fn (CodigoRol $r) => $r->value, $roles ?? $tipo->roles())))
            ->pluck('usuario_id')->unique()->values();
    }

    /**
     * Entrega el aviso: agrega a quien todavía no lo tenía y deja como "sin
     * leer" a quien ya lo tenía (CU-05 FA1: una alerta actualizada se vuelve a mostrar).
     */
    private function repartir(Notificacion $aviso, Collection $usuarios): void
    {
        foreach ($usuarios as $id) {
            DB::table('notificacion_destinatarios')->updateOrInsert(
                ['notificacion_id' => $aviso->id, 'usuario_id' => $id],
                ['leida_at' => null],
            );
        }

        $this->tocarTimbre($aviso, $usuarios);
    }

    /**
     * CU-32: además de la bandeja, un push a cada celular de cada
     * destinatario. Las preferencias ya se respetaron al elegir a quién se
     * reparte, así que acá no se vuelven a mirar.
     *
     * "afterCommit": si el aviso se crea dentro de una transacción (por
     * ejemplo, al confirmar un menú) el push sale recién cuando se guardó
     * todo. Si la transacción se deshace, no sale ningún push de algo que
     * no pasó.
     */
    private function tocarTimbre(Notificacion $aviso, Collection $usuarios): void
    {
        if ($usuarios->isEmpty() || ! ServicioPush::estaConfigurado()) {
            return;
        }

        foreach ($this->push->dispositivosDe($usuarios) as $dispositivo) {
            EnviarPush::dispatch($aviso->id, $dispositivo->id)->afterCommit();
        }
    }

    /**
     * Ejecuta un aviso sin dejar que un error corte la operación principal
     * (CU-05 E1): el error queda en storage/logs/laravel.log.
     */
    public static function sinFallar(callable $aviso): void
    {
        try {
            $aviso();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** "miércoles 23/12" */
    public static function dia(Carbon $fecha): string
    {
        return $fecha->locale('es')->isoFormat('dddd DD/MM');
    }
}
