<?php

namespace App\Http\Controllers\Web;

use App\Autorizacion\Permiso;
use App\Enums\EstadoMenu;
use App\Excepciones\ErrorDeNegocio;
use App\Http\Controllers\Controller;
use App\Models\Comedor;
use App\Models\MenuProgramado;
use App\Servicios\ServicioCocina;
use App\Soporte\Cantidad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * La cocina en la web (W-11 Menú de hoy y confirmación; CU-03 y CU-04).
 * La pantalla principal de la cocina es la app, pero la web permite lo
 * mismo (por ejemplo, para confirmar desde la PC un menú que quedó pendiente).
 * Usa el mismo ServicioCocina que la API.
 */
class CocinaController extends Controller
{
    public function __construct(private ServicioCocina $cocina) {}

    /** CU-03: menús de una fecha (por defecto hoy), con flechas a ayer y mañana (FA3). */
    public function hoy(Request $request, Comedor $comedor): View
    {
        Gate::authorize(Permiso::VerMenus->value, $comedor);
        $fecha = $request->validate(['fecha' => ['nullable', 'date_format:Y-m-d']])['fecha'] ?? null;
        $fecha = $fecha ? Carbon::parse($fecha)->startOfDay() : today();

        $menus = $this->cocina->menusDelDia($comedor, $fecha);
        $puede = Gate::allows(Permiso::ConfirmarMenus->value, $comedor);
        $puedeViejos = Gate::allows(Permiso::ConfirmarMenusViejos->value, $comedor);

        return view('cocina.hoy', [
            'comedor' => $comedor,
            'fecha' => $fecha,
            'menus' => $menus->map(fn (MenuProgramado $m) => [
                'menu' => $m,
                'ingredientes' => $m->estado === EstadoMenu::Programado
                    ? $this->cocina->ingredientesEscalados($m->receta, $m->porciones_estimadas) : [],
                'motivo' => $this->cocina->motivoParaNoConfirmar($m, $puede, $puedeViejos),
            ]),
            'puedeCocinar' => $puede && $fecha->isToday(),
            'recetas' => $comedor->recetas()->activas()->orderBy('nombre')->get(),
            'turnosLibres' => $comedor->turnos()->where('activo', true)->orderBy('orden')->get()
                ->reject(fn ($t) => $menus->contains('turno_id', $t->id)),
        ]);
    }

    /**
     * CU-04 pasos 1 a 6 en una sola pantalla que se envía a sí misma:
     *  - "Recalcular": con las porciones nuevas, actualiza las teóricas y las
     *    reales que la persona no tocó (paso 3);
     *  - "Seguir": muestra el resumen de lo que se va a descontar (paso 6);
     *  - "Confirmar": graba (paso 8).
     * La clave de idempotencia nace al abrir la pantalla y viaja oculta: si
     * se envía dos veces (doble clic, recargar), se descuenta una sola vez.
     *
     * Cambios al cocinar (RN-20, 17/12): en cada ingrediente, "Usé otro"
     * (otros[ingrediente][producto_id|cantidad]); abajo, productos agregados
     * (agregados[n][producto_id|cantidad]); y en el resumen, la casilla
     * "Guardar como receta nueva". Todo se arma sin JavaScript: la pantalla
     * se vuelve a dibujar con lo elegido y una fila vacía más para agregar.
     */
    public function confirmar(Request $request, Comedor $comedor, MenuProgramado $menu): View|RedirectResponse
    {
        Gate::authorize(Permiso::ConfirmarMenus->value, $comedor);
        $puedeViejos = Gate::allows(Permiso::ConfirmarMenusViejos->value, $comedor);

        if ($request->isMethod('get') && ($motivo = $this->cocina->motivoParaNoConfirmar($menu, true, $puedeViejos))) {
            return redirect()->route('comedores.cocina.hoy', [$comedor, 'fecha' => $menu->fecha->toDateString()])
                ->withErrors(['general' => $motivo]);
        }

        $datos = $request->isMethod('get') ? [] : $request->validate([
            'clave_idempotencia' => ['required', 'uuid'],
            'porciones_reales' => ['required', 'integer', 'min:1', 'max:5000'],
            'reales' => ['array'],
            'reales.*' => ['nullable', 'string', 'max:20'],
            'teoricas_previas' => ['array'],
            'otros' => ['array'],
            'otros.*.producto_id' => ['nullable', 'integer'],
            'otros.*.cantidad' => ['nullable', 'string', 'max:20'],
            'agregados' => ['array', 'max:30'],
            'agregados.*.producto_id' => ['nullable', 'integer'],
            'agregados.*.cantidad' => ['nullable', 'string', 'max:20'],
            'guardar_receta' => ['sometimes', 'boolean'],
            'nombre_receta' => ['nullable', 'string', 'max:120'],
            'confirmar_sin_stock' => ['sometimes', 'boolean'],
            'accion' => ['required', Rule::in(['recalcular', 'resumen', 'confirmar'])],
        ]);

        $porciones = (int) ($datos['porciones_reales'] ?? $menu->porciones_estimadas);
        $lineas = $this->cocina->ingredientesEscalados($menu->receta, $porciones);

        // Paso 3: las líneas que la persona no tocó siguen a la teórica nueva.
        $reales = [];
        $tocadas = [];
        $errores = [];
        foreach ($lineas as $id => $linea) {
            $escrito = $datos['reales'][$id] ?? null;
            $previa = $datos['teoricas_previas'][$id] ?? null;
            if ($escrito === null || $escrito === '' || ($previa !== null && $this->igual($escrito, $previa))) {
                $reales[$id] = $linea['teorica'];

                continue;
            }
            $tocadas[$id] = true;
            try {
                $reales[$id] = Cantidad::aMilesimas($escrito);
            } catch (\InvalidArgumentException) {
                $reales[$id] = $linea['teorica'];
                $errores["reales.$id"] = 'Escribí un número.';

                continue;
            }
            if ($reales[$id] > $linea['teorica']) {
                $errores["reales.$id"] = 'No puede ser más que la receta. Para usar más, aumentá las porciones.';
            }
        }

        // Los productos que se pueden usar "en lugar de" o agregar: los
        // activos del comedor que la receta no tiene.
        $candidatos = $comedor->productos()->activos()->with('unidad')
            ->whereNotIn('id', array_keys($lineas))->orderBy('nombre')->get()->keyBy('id');

        // "Usé otro": si se elige otro producto y la cantidad del ingrediente
        // no se tocó, se entiende que se reemplazó todo (queda en 0).
        $extras = [];
        $otros = [];
        foreach ($lineas as $id => $linea) {
            $otros[$id] = $this->leerExtra($datos['otros'][$id] ?? [], $candidatos, $extras, "otros.$id", $errores);
            if ($otros[$id]['producto_id'] !== null && ! isset($errores["otros.$id"])) {
                $extras[$otros[$id]['producto_id']] = ['real' => $otros[$id]['real'], 'reemplaza' => $id];
                if (! isset($tocadas[$id])) {
                    $reales[$id] = 0;
                }
            }
        }

        // Agregados: se ignoran las filas vacías y se suma una vacía al final.
        $agregados = [];
        foreach (array_values($datos['agregados'] ?? []) as $n => $fila) {
            $agregado = $this->leerExtra($fila, $candidatos, $extras, "agregados.$n", $errores);
            if ($agregado['producto_id'] === null && $agregado['cantidad'] === '') {
                continue;
            }
            $agregados[] = $agregado;
            if (! isset($errores["agregados.$n"]) && $agregado['producto_id'] !== null) {
                $extras[$agregado['producto_id']] = ['real' => $agregado['real'], 'reemplaza' => null];
            }
        }
        // Los errores de agregados se reindexan junto con las filas que quedaron.
        $agregados[] = ['producto_id' => null, 'cantidad' => '', 'real' => 0];

        $accion = $datos['accion'] ?? 'editar';
        if ($errores !== [] && $accion !== 'recalcular') {
            $accion = 'editar';
        }

        $guardar = (bool) ($datos['guardar_receta'] ?? false);
        $nombreReceta = trim($datos['nombre_receta'] ?? '') ?: $this->nombreSugerido($menu->receta->nombre, $lineas, $extras, $candidatos);

        if ($accion === 'confirmar') {
            $pedidoLineas = collect($reales)->map(fn ($r, $id) => ['producto_id' => $id, 'cantidad_real' => Cantidad::aTexto($r)])->values()->all();
            foreach ($extras as $id => $extra) {
                $pedidoLineas[] = ['producto_id' => $id, 'cantidad_real' => Cantidad::aTexto($extra['real']), 'reemplaza_producto_id' => $extra['reemplaza']];
            }
            try {
                [$consumo, $nuevo] = $this->cocina->confirmar($menu, $request->user(), [
                    'clave_idempotencia' => $datos['clave_idempotencia'],
                    'porciones_reales' => $porciones,
                    'confirmar_sin_stock' => (bool) ($datos['confirmar_sin_stock'] ?? false),
                    'guardar_como_receta' => $guardar ? $nombreReceta : null,
                    'lineas' => $pedidoLineas,
                ], $puedeViejos);
            } catch (ErrorDeNegocio $e) {
                // Se vuelve al resumen con todo lo escrito (por ejemplo, si
                // el nombre de la receta nueva ya existe).
                $errores[$e->campo === 'nombre' ? 'nombre_receta' : 'general'] = $e->getMessage();
                $accion = 'resumen';
            }

            if ($accion === 'confirmar') {
                $mensaje = $nuevo ? 'Menú cocinado. Se descontó el stock.' : 'Ese menú ya estaba cocinado y con el stock descontado.';
                if ($nuevo && $consumo->relationLoaded('recetaNueva') && $consumo->recetaNueva) {
                    $mensaje .= " Se guardó la receta \"{$consumo->recetaNueva->nombre}\".";
                }

                $volver = redirect()->route('comedores.cocina.hoy', [$comedor, 'fecha' => $menu->fecha->toDateString()])
                    ->with('estado', $mensaje);
                // CU-06 FA1: si se cocinó otra receta, se ofrece dejar una nota al equipo.
                if ($nuevo && $menu->receta_original_id !== null) {
                    $menu->load(['turno', 'receta', 'recetaOriginal']);
                    $volver->with('nota_equipo', "{$menu->turno->nombre} del {$menu->fecha->format('d/m')}: se cocinó {$menu->receta->nombre} en lugar de {$menu->recetaOriginal->nombre}.");
                }

                return $volver;
            }
        }

        return view('cocina.confirmar', [
            'comedor' => $comedor,
            'menu' => $menu->load(['turno', 'receta']),
            'clave' => $datos['clave_idempotencia'] ?? (string) Str::uuid(),
            'porciones' => $porciones,
            'lineas' => $lineas,
            'reales' => $reales,
            'candidatos' => $candidatos,
            'otros' => $otros,
            'agregados' => $agregados,
            'extras' => $extras,
            'guardar' => $guardar,
            'nombreReceta' => $nombreReceta,
            'resumen' => $accion === 'resumen',
            'errores' => $errores,
        ]);
    }

    /**
     * Lee una fila de "Usé otro" o de "Agregar": producto elegido de la lista
     * y cantidad mayor que 0. Deja el error en $errores[$clave] si hace falta.
     *
     * @param  array<int, array{real: int, reemplaza: ?int}>  $extras  los ya elegidos (para no repetir)
     * @return array{producto_id: ?int, cantidad: string, real: int}
     */
    private function leerExtra(array $fila, Collection $candidatos, array $extras, string $clave, array &$errores): array
    {
        $id = (int) ($fila['producto_id'] ?? 0) ?: null;
        $texto = trim((string) ($fila['cantidad'] ?? ''));
        $resultado = ['producto_id' => $id, 'cantidad' => $texto, 'real' => 0];
        if ($id === null) {
            if ($texto !== '') {
                $errores[$clave] = 'Elegí el producto.';
            }

            return $resultado;
        }
        if (! $candidatos->has($id)) {
            $errores[$clave] = 'Elegí un producto de la lista.';

            return $resultado;
        }
        if (isset($extras[$id])) {
            $errores[$clave] = "{$candidatos[$id]->nombre} ya está elegido en otra fila.";

            return $resultado;
        }
        try {
            $resultado['real'] = Cantidad::aMilesimas($texto === '' ? '0' : $texto);
        } catch (\InvalidArgumentException) {
            $errores[$clave] = 'Escribí un número.';

            return $resultado;
        }
        if ($resultado['real'] <= 0) {
            $errores[$clave] = "Escribí cuánto se usó de {$candidatos[$id]->nombre}.";
        }

        return $resultado;
    }

    /**
     * Nombre propuesto para "Guardar como receta nueva": si se reemplazó un
     * ingrediente que aparece en el nombre, se cambia por el nuevo ("Arroz
     * con pollo" → "Arroz con carne"); si no, "(variante)".
     */
    private function nombreSugerido(string $nombre, array $lineas, array $extras, Collection $candidatos): string
    {
        foreach ($extras as $id => $extra) {
            if ($extra['reemplaza'] === null) {
                continue;
            }
            $viejo = $lineas[$extra['reemplaza']]['producto']->nombre;
            $nuevo = mb_strtolower($candidatos[$id]->nombre);
            $cambiado = preg_replace('/\b'.preg_quote(mb_strtolower($viejo), '/').'\b/iu', $nuevo, $nombre, 1, $veces);
            if ($veces > 0) {
                return $cambiado;
            }
        }

        return "{$nombre} (variante)";
    }

    /** CU-04 FA2: elegir otra receta y escribir el motivo. */
    public function formularioCambio(Comedor $comedor, MenuProgramado $menu): View
    {
        Gate::authorize(Permiso::ConfirmarMenus->value, $comedor);

        // Para cada receta, si alcanza el stock para las porciones previstas.
        $recetas = $comedor->recetas()->activas()->with('ingredientes.producto.unidad')->orderBy('nombre')->get()
            ->reject(fn ($r) => $r->id === $menu->receta_id)
            ->map(function ($r) use ($menu) {
                $lineas = $this->cocina->ingredientesEscalados($r, $menu->porciones_estimadas);

                return ['receta' => $r, 'alcanza' => collect($lineas)->every(fn ($l) => $l['semaforo'] !== 'rojo')];
            });

        return view('cocina.cambiar', ['comedor' => $comedor, 'menu' => $menu->load(['turno', 'receta']), 'recetas' => $recetas]);
    }

    public function cambiar(Request $request, Comedor $comedor, MenuProgramado $menu): RedirectResponse
    {
        Gate::authorize(Permiso::ConfirmarMenus->value, $comedor);
        $datos = $request->validate([
            'receta_id' => ['required', 'integer'],
            'motivo' => ['required', 'string', 'max:255'],
        ]);
        $this->cocina->cambiarReceta($menu, $request->user(), (int) $datos['receta_id'], $datos['motivo']);

        return redirect()->route('comedores.cocina.confirmar', [$comedor, $menu])
            ->with('estado', 'Se cambió la receta. Revisá las cantidades y confirmá.');
    }

    /** CU-04 FA4: "No se cocina hoy". */
    public function noRealizado(Request $request, Comedor $comedor, MenuProgramado $menu): RedirectResponse
    {
        Gate::authorize(Permiso::ConfirmarMenus->value, $comedor);
        $motivo = $request->validate(['motivo' => ['required', 'string', 'max:255']])['motivo'];
        $this->cocina->marcarNoRealizado($menu, $request->user(), $motivo, Gate::allows(Permiso::ConfirmarMenusViejos->value, $comedor));

        $menu->load(['turno', 'receta']);

        return redirect()->route('comedores.cocina.hoy', [$comedor, 'fecha' => $menu->fecha->toDateString()])
            ->with('estado', 'Se registró que el menú no se cocinó. El stock no cambió.')
            // CU-06 FA1: nota al equipo con el texto precargado.
            ->with('nota_equipo', "{$menu->turno->nombre} del {$menu->fecha->format('d/m')}: no se cocinó {$menu->receta->nombre}. Motivo: {$motivo}");
    }

    /** CU-04 FA3: cocinar sin menú programado. */
    public function cocinarSinProgramar(Request $request, Comedor $comedor): RedirectResponse
    {
        Gate::authorize(Permiso::ConfirmarMenus->value, $comedor);
        $datos = $request->validate([
            'receta_id' => ['required', 'integer'],
            'turno_id' => ['required', 'integer'],
            'porciones' => ['required', 'integer', 'min:1', 'max:5000'],
        ]);
        $menu = $this->cocina->cocinarSinProgramar($comedor, (int) $datos['receta_id'], (int) $datos['turno_id'], (int) $datos['porciones']);

        return redirect()->route('comedores.cocina.confirmar', [$comedor, $menu]);
    }

    private function igual(string $escrito, string $previa): bool
    {
        try {
            return Cantidad::aMilesimas($escrito) === Cantidad::aMilesimas($previa);
        } catch (\InvalidArgumentException) {
            return false;
        }
    }
}
