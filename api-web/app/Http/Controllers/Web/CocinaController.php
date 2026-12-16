<?php

namespace App\Http\Controllers\Web;

use App\Autorizacion\Permiso;
use App\Enums\EstadoMenu;
use App\Http\Controllers\Controller;
use App\Models\Comedor;
use App\Models\MenuProgramado;
use App\Servicios\ServicioCocina;
use App\Soporte\Cantidad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
            'confirmar_sin_stock' => ['sometimes', 'boolean'],
            'accion' => ['required', Rule::in(['recalcular', 'resumen', 'confirmar'])],
        ]);

        $porciones = (int) ($datos['porciones_reales'] ?? $menu->porciones_estimadas);
        $lineas = $this->cocina->ingredientesEscalados($menu->receta, $porciones);

        // Paso 3: las líneas que la persona no tocó siguen a la teórica nueva.
        $reales = [];
        $errores = [];
        foreach ($lineas as $id => $linea) {
            $escrito = $datos['reales'][$id] ?? null;
            $previa = $datos['teoricas_previas'][$id] ?? null;
            if ($escrito === null || $escrito === '' || ($previa !== null && $this->igual($escrito, $previa))) {
                $reales[$id] = $linea['teorica'];

                continue;
            }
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

        $accion = $datos['accion'] ?? 'editar';
        if ($errores !== [] && $accion !== 'recalcular') {
            $accion = 'editar';
        }

        if ($accion === 'confirmar') {
            [, $nuevo] = $this->cocina->confirmar($menu, $request->user(), [
                'clave_idempotencia' => $datos['clave_idempotencia'],
                'porciones_reales' => $porciones,
                'confirmar_sin_stock' => (bool) ($datos['confirmar_sin_stock'] ?? false),
                'lineas' => collect($reales)->map(fn ($r, $id) => ['producto_id' => $id, 'cantidad_real' => Cantidad::aTexto($r)])->values()->all(),
            ], $puedeViejos);

            return redirect()->route('comedores.cocina.hoy', [$comedor, 'fecha' => $menu->fecha->toDateString()])
                ->with('estado', $nuevo ? 'Menú confirmado. Se descontó el stock.' : 'Ese menú ya estaba confirmado.');
        }

        return view('cocina.confirmar', [
            'comedor' => $comedor,
            'menu' => $menu->load(['turno', 'receta']),
            'clave' => $datos['clave_idempotencia'] ?? (string) Str::uuid(),
            'porciones' => $porciones,
            'lineas' => $lineas,
            'reales' => $reales,
            'resumen' => $accion === 'resumen',
            'errores' => $errores,
        ]);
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

        return redirect()->route('comedores.cocina.hoy', [$comedor, 'fecha' => $menu->fecha->toDateString()])
            ->with('estado', 'Se registró que el menú no se cocinó. El stock no cambió.');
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
