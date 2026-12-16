<?php

namespace App\Servicios;

use App\Enums\EstadoMenu;
use App\Excepciones\ErrorDeNegocio;
use App\Models\Comedor;
use App\Models\MenuProgramado;
use App\Models\Programacion;
use App\Models\Receta;
use App\Models\Turno;
use App\Models\Usuario;
use App\Soporte\Cantidad;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reglas de negocio de la programación de menús (CU-02) y del borrado de
 * menús (CU-02 FA3 y FA5).
 *
 * Idea central: la persona completa UN formulario (receta, turno, porciones,
 * fecha desde, fecha hasta y días de la semana tildados) y el sistema genera
 * un menú por cada fecha del rango que cae en un día tildado (RN-12). Cada
 * menú nace en estado "programado" (RN-05). Programar NO reserva ni descuenta
 * stock: el stock solo baja al confirmar (CU-04, entrega 2).
 */
class ServicioProgramacion
{
    /** Códigos de los días en el orden ISO (1 = lunes ... 7 = domingo). */
    public const DIAS = ['lun', 'mar', 'mie', 'jue', 'vie', 'sab', 'dom'];

    /** Días que hay para "Deshacer" un borrado masivo (CU-02 FA5 paso 6). */
    public const DIAS_PARA_DESHACER = 7;

    // ------------------------------------------------------------------
    // Programar (CU-02 flujo principal)
    // ------------------------------------------------------------------

    /**
     * Fechas que genera la regla: cada día entre desde y hasta (inclusive)
     * cuyo día de la semana está tildado.
     *
     * @param  array<string>  $dias  códigos de self::DIAS
     * @return array<Carbon>
     */
    public function fechas(Carbon $desde, Carbon $hasta, array $dias): array
    {
        $fechas = [];
        foreach (CarbonPeriod::create($desde, $hasta) as $dia) {
            if (in_array(self::DIAS[$dia->dayOfWeekIso - 1], $dias, true)) {
                $fechas[] = Carbon::parse($dia->toDateString());
            }
        }

        return $fechas;
    }

    /**
     * CU-02 pasos 4 y 5: vista previa SIN guardar nada. Devuelve las fechas,
     * los choques con menús que ya existen (FA1) y la mercadería necesaria
     * comparada con el stock actual (semáforo).
     */
    public function simular(Comedor $comedor, array $datos): array
    {
        [$receta, $turno, $fechas] = $this->validar($comedor, $datos);

        return [
            'receta' => $receta->nombre,
            'turno' => $turno->nombre,
            'fechas' => array_map(fn (Carbon $f) => $f->toDateString(), $fechas),
            'choques' => $this->choques($turno, $fechas)->map(fn (MenuProgramado $m) => [
                'fecha' => $m->fecha->toDateString(),
                'receta_actual' => $m->receta->nombre,
                'estado' => $m->estado->value,
                // Solo un menú todavía "programado" se puede reemplazar: los
                // confirmados y los no realizados ya pasaron (RN-05).
                'se_puede_reemplazar' => $m->estado === EstadoMenu::Programado,
            ])->values()->all(),
            'necesidades' => $this->necesidades($receta, (int) $datos['porciones_estimadas'], count($fechas)),
        ];
    }

    /**
     * CU-02 paso 7: guarda la regla y crea los menús, todo en una transacción.
     *
     * @param  string|null  $siHayChoque  'reemplazar' o 'saltear' (FA1). Si hay
     *                                    choques y viene null, responde 409 para
     *                                    que la pantalla pregunte qué hacer.
     * @return array{id: int, dias_generados: int, reemplazados: int, salteados: int}
     */
    public function programar(Comedor $comedor, Usuario $usuario, array $datos, ?string $siHayChoque = null): array
    {
        [$receta, $turno, $fechas] = $this->validar($comedor, $datos);

        return DB::transaction(function () use ($comedor, $usuario, $datos, $siHayChoque, $receta, $turno, $fechas) {
            // lockForUpdate: si otra persona programa el mismo turno al mismo
            // tiempo, espera a que esta transacción termine.
            $choques = $this->choques($turno, $fechas, bloquear: true)
                ->keyBy(fn (MenuProgramado $m) => $m->fecha->toDateString());

            if ($choques->isNotEmpty() && $siHayChoque === null) {
                $lista = $choques->map(fn ($m) => $m->fecha->format('d/m').' '.$m->receta->nombre)->implode(', ');
                throw new ErrorDeNegocio('hay_choques',
                    "Ya hay menú en {$choques->count()} de esas fechas: {$lista}. Elegí reemplazarlos o saltearlos.", 409);
            }

            $programacion = new Programacion([
                'fecha_desde' => $datos['fecha_desde'],
                'fecha_hasta' => $datos['fecha_hasta'],
                'dias_semana' => implode(',', $this->ordenarDias($datos['dias_semana'])),
                'porciones_estimadas' => $datos['porciones_estimadas'],
            ]);
            $programacion->comedor_id = $comedor->id;
            $programacion->receta_id = $receta->id;
            $programacion->turno_id = $turno->id;
            $programacion->creado_por = $usuario->id;
            $programacion->save();

            $generados = $reemplazados = $salteados = 0;

            foreach ($fechas as $fecha) {
                $existente = $choques->get($fecha->toDateString());

                if ($existente) {
                    // Los confirmados y no realizados SIEMPRE se saltean.
                    if ($siHayChoque !== 'reemplazar' || $existente->estado !== EstadoMenu::Programado) {
                        $salteados++;

                        continue;
                    }
                    // Reemplazar = el viejo pasa a cancelado (borrado lógico).
                    $this->marcarCancelado($existente, $usuario, null);
                    $reemplazados++;
                }

                $menu = new MenuProgramado([
                    'turno_id' => $turno->id,
                    'fecha' => $fecha->toDateString(),
                    'receta_id' => $receta->id,
                    'porciones_estimadas' => $datos['porciones_estimadas'],
                ]);
                $menu->comedor_id = $comedor->id;
                $menu->programacion_id = $programacion->id;
                $menu->estado = EstadoMenu::Programado;
                $menu->save();
                $generados++;
            }

            if ($generados === 0) {
                // Se deshace todo (incluida la programación vacía).
                throw new ErrorDeNegocio('nada_para_programar',
                    'Todas esas fechas ya tienen un menú que no se puede reemplazar: no se programó nada.', 422);
            }

            $programacion->forceFill(['dias_generados' => $generados])->save();

            return [
                'id' => $programacion->id,
                'dias_generados' => $generados,
                'reemplazados' => $reemplazados,
                'salteados' => $salteados,
            ];
        });
    }

    /**
     * CU-02 FA2 Modificar un día: cambiar receta o porciones. Solo si el menú
     * sigue "programado" y no es de un día pasado (un menú de ayer sin
     * confirmar se resuelve confirmándolo o marcándolo "no realizado").
     */
    public function modificarMenu(MenuProgramado $menu, array $datos): MenuProgramado
    {
        $this->exigirModificable($menu);

        if (isset($datos['receta_id'])) {
            $menu->receta_id = $this->recetaActiva($menu->comedor, (int) $datos['receta_id'])->id;
        }
        if (isset($datos['porciones_estimadas'])) {
            $menu->porciones_estimadas = (int) $datos['porciones_estimadas'];
        }
        $menu->save();

        return $menu;
    }

    // ------------------------------------------------------------------
    // Quitar menús (CU-02 FA3 y FA5, RN-13)
    // ------------------------------------------------------------------

    /**
     * CU-02 FA5 paso 3: qué menús se quitarían con ese alcance. Solo menús
     * de hoy en adelante y en estado "programado": los demás no se tocan.
     *
     * @param  string  $alcance  solo_este | toda_la_carga | receta_y_turno_futuros
     */
    public function menusAQuitar(MenuProgramado $menu, string $alcance): Builder
    {
        $consulta = MenuProgramado::query()
            ->where('comedor_id', $menu->comedor_id)
            ->where('estado', EstadoMenu::Programado->value)
            ->whereDate('fecha', '>=', today())
            ->orderBy('fecha');

        return match ($alcance) {
            'solo_este' => $consulta->whereKey($menu->id),
            // "Toda esta carga": los días que nacieron juntos en un mismo
            // "Guardar". Si el menú no vino de una programación, es solo él.
            'toda_la_carga' => $menu->programacion_id
                ? $consulta->where('programacion_id', $menu->programacion_id)
                : $consulta->whereKey($menu->id),
            'receta_y_turno_futuros' => $consulta->where('receta_id', $menu->receta_id)
                ->where('turno_id', $menu->turno_id),
        };
    }

    /** Vista previa para la pantalla: cantidad, primera y última fecha, fechas. */
    public function vistaPrevia(MenuProgramado $menu, string $alcance): array
    {
        $fechas = $this->menusAQuitar($menu, $alcance)->pluck('fecha')
            ->map(fn ($f) => Carbon::parse($f)->toDateString());

        return [
            'cantidad' => $fechas->count(),
            'desde' => $fechas->first(),
            'hasta' => $fechas->last(),
            'fechas' => $fechas->values()->all(),
            'receta' => $menu->receta->nombre,
            'turno' => $menu->turno->nombre,
        ];
    }

    /**
     * CU-02 FA5 pasos 4 y 5: quita los menús con un mismo lote. La persona
     * tiene que escribir la cantidad que vio en la vista previa: si mientras
     * tanto cambió algo (otra persona programó o confirmó), no coincide y no
     * se quita nada.
     *
     * @return array{lote: string, cantidad: int}
     */
    public function cancelar(MenuProgramado $menu, Usuario $usuario, string $alcance, int $cantidadConfirmada): array
    {
        return DB::transaction(function () use ($menu, $usuario, $alcance, $cantidadConfirmada) {
            $menus = $this->menusAQuitar($menu, $alcance)->lockForUpdate()->get();

            if ($menus->isEmpty()) {
                throw new ErrorDeNegocio('nada_para_quitar',
                    'No hay menús futuros sin confirmar para quitar.', 409);
            }
            if ($menus->count() !== $cantidadConfirmada) {
                throw new ErrorDeNegocio('cantidad_no_coincide',
                    "Escribí {$menus->count()} para confirmar que querés quitar esos menús.", 422, 'cantidad_confirmada');
            }

            $lote = (string) Str::uuid();
            foreach ($menus as $m) {
                $this->marcarCancelado($m, $usuario, $lote);
            }

            return ['lote' => $lote, 'cantidad' => $menus->count()];
        });
    }

    /**
     * CU-02 FA5 paso 6 "Deshacer": vuelve a "programado" los menús del lote,
     * salvo los de días que mientras tanto se volvieron a programar (no
     * puede haber dos menús vigentes en el mismo turno y día, RN-11) o que
     * ya pasaron.
     *
     * @return array{restaurados: int, no_restaurados: array<string>}
     */
    public function deshacer(Comedor $comedor, string $lote): array
    {
        return DB::transaction(function () use ($comedor, $lote) {
            $menus = MenuProgramado::where('comedor_id', $comedor->id)
                ->where('cancelacion_lote', $lote)
                ->where('estado', EstadoMenu::Cancelado->value)
                ->orderBy('fecha')->lockForUpdate()->get();

            if ($menus->isEmpty()) {
                throw new ErrorDeNegocio('lote_inexistente', 'No hay nada para deshacer.', 404);
            }
            if ($menus->first()->cancelado_at->lt(now()->subDays(self::DIAS_PARA_DESHACER))) {
                throw new ErrorDeNegocio('deshacer_vencido',
                    'Pasaron más de '.self::DIAS_PARA_DESHACER.' días: ya no se puede deshacer.', 422);
            }

            $restaurados = 0;
            $noRestaurados = [];

            foreach ($menus as $menu) {
                $ocupado = MenuProgramado::vigentes()
                    ->where('turno_id', $menu->turno_id)
                    ->whereDate('fecha', $menu->fecha)
                    ->exists();

                if ($ocupado || $menu->fecha->lt(today())) {
                    $noRestaurados[] = $menu->fecha->toDateString();

                    continue;
                }

                $menu->forceFill([
                    'estado' => EstadoMenu::Programado,
                    'cancelado_por' => null,
                    'cancelado_at' => null,
                    'cancelacion_lote' => null,
                ])->save();
                $restaurados++;
            }

            return ['restaurados' => $restaurados, 'no_restaurados' => $noRestaurados];
        });
    }

    // ------------------------------------------------------------------
    // Ayudas internas
    // ------------------------------------------------------------------

    /**
     * Valida la entrada del formulario (RN-12 y E1, E2, E3) y devuelve la
     * receta, el turno y las fechas a generar.
     *
     * @return array{0: Receta, 1: Turno, 2: array<Carbon>}
     */
    private function validar(Comedor $comedor, array $datos): array
    {
        $receta = $this->recetaActiva($comedor, (int) $datos['receta_id']);

        $turno = $comedor->turnos()->whereKey($datos['turno_id'])->first();
        if (! $turno || ! $turno->activo) {
            throw new ErrorDeNegocio('turno_invalido', 'El turno no existe o está desactivado.', 422, 'turno_id');
        }

        $desde = Carbon::parse($datos['fecha_desde'])->startOfDay();
        $hasta = Carbon::parse($datos['fecha_hasta'])->startOfDay();

        if ($desde->lt(today())) {
            throw new ErrorDeNegocio('fecha_pasada', 'No se puede programar en días pasados.', 422, 'fecha_desde');
        }
        if ($hasta->lt($desde)) {
            throw new ErrorDeNegocio('rango_invalido', 'La fecha "hasta" no puede ser anterior a "desde".', 422, 'fecha_hasta');
        }
        if ($hasta->year > today()->year) {
            throw new ErrorDeNegocio('fuera_del_anio',
                'Solo se puede programar hasta el 31/12 de este año.', 422, 'fecha_hasta');
        }

        $dias = $datos['dias_semana'] ?? [];
        $fechas = $this->fechas($desde, $hasta, $dias);
        if ($fechas === []) {
            throw new ErrorDeNegocio('sin_fechas',
                'En ese rango no hay ningún día de los que tildaste.', 422, 'dias_semana');
        }

        return [$receta, $turno, $fechas];
    }

    private function recetaActiva(Comedor $comedor, int $id): Receta
    {
        $receta = $comedor->recetas()->whereKey($id)->first();
        if (! $receta || ! $receta->activo) {
            throw new ErrorDeNegocio('receta_invalida', 'La receta no existe o está desactivada.', 422, 'receta_id');
        }

        return $receta;
    }

    /** Menús vigentes que ya ocupan ese turno en alguna de las fechas. */
    private function choques(Turno $turno, array $fechas, bool $bloquear = false): Collection
    {
        $consulta = MenuProgramado::vigentes()
            ->with('receta')
            ->where('turno_id', $turno->id)
            ->whereIn('fecha', array_map(fn (Carbon $f) => $f->toDateString(), $fechas))
            ->orderBy('fecha');

        return ($bloquear ? $consulta->lockForUpdate() : $consulta)->get();
    }

    /**
     * Mercadería necesaria para todas las fechas (RN-04) contra el stock de
     * hoy. Es solo orientativa: entre hoy y el día del menú el stock cambia.
     * Semáforo: verde alcanza; amarillo alcanza pero queda bajo el mínimo;
     * rojo no alcanza (CU-02 paso 5).
     */
    private function necesidades(Receta $receta, int $porciones, int $dias): array
    {
        $receta->loadMissing('ingredientes.producto.unidad');

        return $receta->ingredientes->map(function ($ingrediente) use ($receta, $porciones, $dias) {
            $producto = $ingrediente->producto;
            $porDia = Cantidad::escalar(Cantidad::aMilesimas($ingrediente->cantidad), $porciones,
                $receta->porciones_base, $producto->unidad->entera);
            $necesario = $porDia * $dias;
            $stock = Cantidad::aMilesimas($producto->stock_actual);

            return [
                'producto_id' => $producto->id,
                'producto' => $producto->nombre,
                'unidad' => $producto->unidad->codigo,
                'necesario' => Cantidad::aTexto($necesario),
                'stock_actual' => Cantidad::aTexto($stock),
                'semaforo' => match (true) {
                    $stock < $necesario => 'rojo',
                    $stock - $necesario < Cantidad::aMilesimas($producto->stock_minimo) => 'amarillo',
                    default => 'verde',
                },
            ];
        })->values()->all();
    }

    private function exigirModificable(MenuProgramado $menu): void
    {
        if ($menu->estado !== EstadoMenu::Programado || $menu->fecha->lt(today())) {
            throw new ErrorDeNegocio('estado_invalido',
                'Solo se puede cambiar un menú programado de hoy en adelante.', 409);
        }
    }

    private function marcarCancelado(MenuProgramado $menu, Usuario $usuario, ?string $lote): void
    {
        $menu->forceFill([
            'estado' => EstadoMenu::Cancelado,
            'cancelado_por' => $usuario->id,
            'cancelado_at' => now(),
            'cancelacion_lote' => $lote,
        ])->save();
    }

    /** Ordena los días tildados de lunes a domingo, sin repetir. */
    private function ordenarDias(array $dias): array
    {
        return array_values(array_intersect(self::DIAS, $dias));
    }
}
